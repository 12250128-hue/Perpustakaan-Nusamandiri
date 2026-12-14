<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\ChatMessage;
use App\Models\Kategori;
use App\Models\PinjamDetail;
use App\Models\ReservasiBuku;
use App\Models\Ulasan;
use App\Models\Wishlist;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer', 'min:1'],
            'tahun' => ['nullable', 'integer', 'digits:4'],
            'status_stok' => ['nullable', 'in:semua,tersedia'],
        ]);

        $search = trim($filters['q'] ?? '');
        $statusStok = $filters['status_stok'] ?? 'semua';

        $buku = Buku::query()
            ->with(['kategori', 'ulasan'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('judul_buku', 'like', "%{$search}%")
                        ->orWhere('pengarang', 'like', "%{$search}%")
                        ->orWhere('penerbit', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhereHas('kategori', fn (Builder $categoryQuery) => $categoryQuery
                            ->where('nama_kategori', 'like', "%{$search}%"));
                });
            })
            ->when(
                isset($filters['kategori']),
                fn (Builder $query) => $query->where('id_kategori', $filters['kategori'])
            )
            ->when(
                isset($filters['tahun']),
                fn (Builder $query) => $query->where('tahun_terbit', $filters['tahun'])
            )
            ->when(
                $statusStok === 'tersedia',
                fn (Builder $query) => $query->where('stok', '>', 0)
            )
            ->orderBy('judul_buku')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::query()
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        $tahunList = Buku::query()
            ->whereNotNull('tahun_terbit')
            ->distinct()
            ->orderByDesc('tahun_terbit')
            ->pluck('tahun_terbit');

        $userWishlistIds = $request->user()
            ? Wishlist::query()->where('user_id', $request->user()->id)->pluck('buku_id')->all()
            : [];

        $chatMessages = $request->user()?->role_id === 2
            ? ChatMessage::query()
                ->whereBelongsTo($request->user(), 'member')
                ->with('sender')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->reverse()
                ->values()
            : collect();

        return view('Member.index', compact('buku', 'chatMessages', 'kategoris', 'tahunList', 'userWishlistIds'));
    }

    public function detailBuku(Request $request, Buku $buku): View
    {
        $buku->load(['kategori', 'ulasan.user']);

        $user = $request->user();
        $canReview = false;
        $userReview = null;
        $isWishlisted = false;
        $userReservation = null;

        if ($user) {
            $canReview = PinjamDetail::query()
                ->where('id_buku', $buku->id)
                ->where('status', 'Kembali')
                ->whereHas('pinjam', fn ($query) => $query->where('id_user', $user->id))
                ->exists();

            $userReview = Ulasan::query()
                ->where('user_id', $user->id)
                ->where('buku_id', $buku->id)
                ->first();

            $isWishlisted = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('buku_id', $buku->id)
                ->exists();

            $userReservation = ReservasiBuku::query()
                ->where('user_id', $user->id)
                ->where('buku_id', $buku->id)
                ->whereIn('status', ['menunggu', 'siap_diambil'])
                ->first();
        }

        return view('Member.detail-buku', compact('buku', 'canReview', 'userReview', 'isWishlisted', 'userReservation'));
    }

    public function bacaEbook(Buku $buku): View
    {
        abort_unless((bool) $buku->file_ebook, 404);
        $buku->load('kategori');

        return view('Member.baca-ebook', compact('buku'));
    }

    public function tampilProfil(Request $request, QrCodeService $qrCodeService): View
    {
        $user = $request->user();
        $memberCode = 'ANG-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT);
        $qrBase64 = $qrCodeService->generateQrPngBase64($user->id.'|'.$user->nama, 180);
        $barcode1dBase64 = $qrCodeService->generateBarcode1dBase64($memberCode, 2, 36);

        return view('Member.profil', compact('memberCode', 'qrBase64', 'barcode1dBase64'));
    }

    public function kartuQr(Request $request, QrCodeService $qrCodeService): Response
    {
        $user = $request->user();
        $memberCode = 'ANG-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT);
        $barcode1dBase64 = $qrCodeService->generateBarcode1dBase64($memberCode);
        $qrBase64 = $qrCodeService->generateQrPngBase64($user->id.'|'.$user->nama, 90);

        $pdf = Pdf::loadView('admin.user.kartu', compact('user', 'barcode1dBase64', 'qrBase64', 'memberCode'))
            ->setPaper([0, 0, 243, 153]);

        return $pdf->stream("kartu-anggota-{$user->id}.pdf");
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:128'],
            'alamat' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:1024'],
        ], [
            'nama.required' => 'Nama lengkap harus diisi.',
            'alamat.required' => 'Alamat harus diisi.',
            'image.image' => 'Gambar harus berupa file image.',
            'image.max' => 'Maksimal ukuran file 1 MB.',
        ]);

        $user = $request->user();
        $oldImage = $user->image;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('profil-pic', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('Gambar profil gagal disimpan.');
            }

            $validated['image'] = $imagePath;
        }

        $user->update($validated);

        if (isset($validated['image']) && $oldImage && $oldImage !== 'profil-pic/default.jpg') {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('member.profil')->with('success', 'Profilmu berhasil diupdate.');
    }

    public function tampilGantiPassword(): View
    {
        return view('Member.ganti_password');
    }

    public function updateGantiPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password_saat_ini' => ['required', 'string', 'min:8'],
            'password_baru' => ['required', 'string', 'min:8'],
            'konfirmasi_password' => ['required', 'string', 'min:8', 'same:password_baru'],
        ], [
            'password_saat_ini.required' => 'Password saat ini harus diisi.',
            'password_saat_ini.min' => 'Minimal 8 karakter.',
            'password_baru.required' => 'Password baru harus diisi.',
            'password_baru.min' => 'Minimal 8 karakter.',
            'konfirmasi_password.required' => 'Konfirmasi password harus diisi.',
            'konfirmasi_password.min' => 'Minimal 8 karakter.',
            'konfirmasi_password.same' => 'Password dan konfirmasi password tidak cocok.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['password_saat_ini'], $user->password)) {
            return back()->withErrors([
                'password_saat_ini' => 'Password saat ini salah.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password_baru']),
        ]);

        return redirect()
            ->route('member.ganti-password')
            ->with('success', 'Password berhasil diupdate.');
    }
}
