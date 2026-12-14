<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Pengaturan;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class WalkInController extends Controller
{
    public function create(Request $request): View
    {
        $members = User::query()
            ->where('role_id', 2)
            ->where('is_active', 1)
            ->orderBy('nama')
            ->get();

        $guestVisits = BukuTamu::query()
            ->whereNull('user_id')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $selectedGuestVisit = $request->filled('buku_tamu_id')
            ? BukuTamu::query()->whereNull('user_id')->find($request->integer('buku_tamu_id'))
            : null;

        $books = Buku::query()
            ->with('kategori')
            ->where('stok', '>', 0)
            ->orderBy('judul_buku')
            ->get();

        $dendaDefault = (int) Pengaturan::getNilai('denda_per_hari', 1000);
        $durasiDefault = (int) Pengaturan::getNilai('durasi_pinjam_default', 7);
        $maksBuku = (int) Pengaturan::getNilai('maks_buku_pinjam', 3);

        return view('admin.transaksi.walkin', compact(
            'members',
            'guestVisits',
            'selectedGuestVisit',
            'books',
            'dendaDefault',
            'durasiDefault',
            'maksBuku'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $maksBuku = (int) Pengaturan::getNilai('maks_buku_pinjam', 3);
        $validated = $this->validateLoanRequest($request, $maksBuku);
        $isGuest = $validated['tipe_peminjam'] === 'tamu';

        $member = null;
        if (! $isGuest) {
            $member = User::query()->findOrFail($validated['user_id']);
            if ($delinquencyMessage = $member->hasOverdueOrUnpaidFine()) {
                throw ValidationException::withMessages([
                    'user_id' => $delinquencyMessage,
                ]);
            }

            $currentLoanCount = $member->totalSedangPinjam();

            if ($currentLoanCount + count($validated['buku_ids']) > $maksBuku) {
                throw ValidationException::withMessages([
                    'buku_ids' => "Anggota ini sudah meminjam {$currentLoanCount} buku. Maksimal peminjaman bersamaan adalah {$maksBuku} buku.",
                ]);
            }
        }

        $loan = DB::transaction(function () use ($request, $member, $isGuest, $validated): Pinjam {
            $books = Buku::query()
                ->whereKey($validated['buku_ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($validated['buku_ids'] as $bukuId) {
                $book = $books->get($bukuId);
                if (! $book || $book->availableStock() < 1) {
                    throw new RuntimeException("Buku \"{$book?->judul_buku}\" stok tidak mencukupi untuk dipinjam.");
                }
            }

            $bukuTamuId = null;
            if ($isGuest) {
                $bukuTamuId = $this->resolveGuestVisitLog($validated);
            }

            $loanDate = now();
            $loan = Pinjam::create([
                'no_pinjam' => (string) Str::uuid(),
                'tgl_pinjam' => $loanDate,
                'id_booking' => null,
                'id_user' => $isGuest ? null : $member->id,
                'buku_tamu_id' => $bukuTamuId,
                'tipe_peminjam' => $validated['tipe_peminjam'],
                'nama_tamu' => $isGuest ? trim($validated['nama_tamu']) : null,
                'institusi_tamu' => $isGuest ? ($validated['institusi_tamu'] ?? null) : null,
                'asal_wilayah' => $isGuest ? $validated['asal_wilayah'] : null,
                'jenis_identitas' => $isGuest ? ($validated['jenis_identitas'] ?? null) : null,
                'nomor_identitas' => $isGuest ? ($validated['nomor_identitas'] ?? null) : null,
                'id_petugas_pinjam' => (string) $request->user()->id,
                'total_denda' => 0,
            ]);

            $loan->update([
                'no_pinjam' => 'P'.$loanDate->format('ymd').str_pad((string) $loan->id, 3, '0', STR_PAD_LEFT),
            ]);

            $loanDuration = (int) $validated['lama_pinjam'];

            foreach ($validated['buku_ids'] as $bukuId) {
                $book = $books->get($bukuId);

                PinjamDetail::create([
                    'no_pinjam' => $loan->no_pinjam,
                    'id_buku' => $book->id,
                    'tgl_kembali' => $loanDate->copy()->addDays($loanDuration),
                    'tgl_pengembalian' => null,
                    'status' => 'Pinjam',
                    'denda' => $validated['denda'],
                    'denda_status' => 'belum',
                    'kondisi_buku' => 'baik',
                    'lama_pinjam' => $loanDuration,
                    'id_petugas_kembali' => null,
                ]);

                $book->update([
                    'stok' => $book->stok - 1,
                    'dipinjam' => $book->dipinjam + 1,
                ]);
            }

            return $loan;
        });

        $borrowerLabel = $isGuest
            ? "tamu {$loan->nama_tamu}"
            : "anggota {$member->nama}";

        ActivityLog::record('walkin', 'Catat Pinjam Langsung', "Mencatat peminjaman {$loan->no_pinjam} untuk {$borrowerLabel}.", $loan);

        return redirect()
            ->route('admin.transaksi.pengembalian.index')
            ->with('success', "Peminjaman langsung (No: {$loan->no_pinjam}) untuk {$borrowerLabel} berhasil dicatat.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLoanRequest(Request $request, int $maksBuku): array
    {
        $tipePeminjam = $request->input('tipe_peminjam', 'member');
        $lamaPinjam = (int) $request->input('lama_pinjam', 0);
        $asalWilayah = $request->input('asal_wilayah');
        $requiresIdentity = $tipePeminjam === 'tamu'
            && $lamaPinjam > 2
            && $asalWilayah === 'luar_wilayah';

        $request->merge(['tipe_peminjam' => $tipePeminjam]);

        return $request->validate([
            'tipe_peminjam' => ['required', 'in:member,tamu'],
            'user_id' => [
                Rule::requiredIf($tipePeminjam === 'member'),
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'buku_tamu_id' => [
                'nullable',
                'integer',
                Rule::exists('buku_tamu', 'id')->whereNull('user_id'),
            ],
            'nama_tamu' => [
                Rule::requiredIf($tipePeminjam === 'tamu'),
                'nullable',
                'string',
                'max:128',
            ],
            'institusi_tamu' => ['nullable', 'string', 'max:128'],
            'asal_wilayah' => [
                Rule::requiredIf($tipePeminjam === 'tamu'),
                'nullable',
                'in:dalam_wilayah,luar_wilayah',
            ],
            'jenis_identitas' => [
                Rule::requiredIf($requiresIdentity),
                'nullable',
                'required_with:nomor_identitas',
                'in:ktp,kartu_pelajar',
            ],
            'nomor_identitas' => [
                Rule::requiredIf($requiresIdentity),
                'nullable',
                'required_with:jenis_identitas',
                'string',
                'min:6',
                'max:64',
            ],
            'buku_ids' => ['required', 'array', 'min:1', 'max:'.$maksBuku],
            'buku_ids.*' => ['required', 'integer', 'distinct', 'exists:buku,id'],
            'lama_pinjam' => ['required', 'integer', 'min:1', 'max:30'],
            'denda' => ['required', 'numeric', 'min:0'],
        ], [
            'user_id.required' => 'Pilih anggota perpustakaan.',
            'nama_tamu.required' => 'Nama lengkap tamu wajib diisi.',
            'asal_wilayah.required' => 'Pilih asal wilayah tamu.',
            'jenis_identitas.required' => 'Jenis identitas (KTP / Kartu Pelajar) wajib dipilih untuk tamu luar wilayah dengan durasi pinjam lebih dari 2 hari.',
            'jenis_identitas.required_with' => 'Pilih jenis identitas jika nomor identitas diisi.',
            'nomor_identitas.required' => 'NIK / NIM pada KTP atau Kartu Pelajar wajib dicatat untuk tamu luar wilayah dengan durasi pinjam lebih dari 2 hari.',
            'nomor_identitas.required_with' => 'Nomor identitas (NIK / NIM) wajib diisi jika jenis identitas dipilih.',
            'nomor_identitas.min' => 'Nomor identitas (NIK / NIM) minimal 6 karakter.',
            'buku_ids.required' => 'Pilih minimal 1 buku yang akan dipinjam.',
            'buku_ids.max' => "Maksimal peminjaman adalah {$maksBuku} buku.",
            'buku_ids.*.distinct' => 'Buku yang dipilih tidak boleh duplikat.',
        ]);
    }

    /**
     * Link to an existing guest book visit or create a new log entry so guest loans are tracked.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveGuestVisitLog(array $validated): int
    {
        if (! empty($validated['buku_tamu_id'])) {
            return (int) $validated['buku_tamu_id'];
        }

        $visit = BukuTamu::create([
            'user_id' => null,
            'nama_tamu' => trim($validated['nama_tamu']),
            'institusi' => $validated['institusi_tamu'] ?? ($validated['asal_wilayah'] === 'luar_wilayah' ? 'Luar Wilayah Setara Nusa' : 'Umum'),
            'keperluan' => 'Membaca & Meminjam Buku',
        ]);

        return $visit->id;
    }
}
