<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use App\Services\AdminExportResponder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statistics = $this->buildStatistics();
        $analytics = $this->buildAnalytics();

        return view('admin.dashboard', compact('statistics', 'analytics'));
    }

    public function export(string $format): Response|BinaryFileResponse|StreamedResponse
    {
        $statistics = $this->buildStatistics();
        $analytics = $this->buildAnalytics();
        $filenameBase = 'dashboard-analitik-setara-nusa-' . $analytics['tahun'];

        if (strtolower($format) === 'pdf') {
            $pdf = Pdf::loadView('admin.exports.dashboard-pdf', compact('statistics', 'analytics'))
                ->setPaper('A4', 'portrait');

            return $pdf->download("{$filenameBase}.pdf");
        }

        $kpiRows = [
            ['Koleksi Buku', (string) $statistics['totalBooks']],
            ['Anggota Aktif', (string) $statistics['totalMembers']],
            ['Sedang Dipinjam', (string) $statistics['activeLoans']],
            ['Pengajuan Pengembalian', (string) $statistics['returnRequests']],
            ['Hari Paling Banyak Kunjungan', "{$analytics['busiestDay']['hari']} ({$analytics['busiestDay']['total']} kunjungan / {$analytics['busiestDay']['persentase']}%)"],
            ['Jenis Buku Terfavorit', $analytics['favoriteCategories'][0]['nama_kategori'] ?? '-'],
            ['Total Denda Belum Lunas (Rp)', number_format((float) $analytics['unpaidFinesTotal'], 0, ',', '.')],
            ['Jaminan Tamu Ditahan', (string) $analytics['pendingGuestIdentities']],
        ];

        $quarterRows = array_map(fn (array $q): array => [
            $q['kuartal'],
            $q['periode'],
            $q['member'],
            $q['tamu'],
            $q['total'],
            $q['pertumbuhan'] === null ? '-' : (($q['pertumbuhan'] >= 0 ? '+' : '') . $q['pertumbuhan'] . '%'),
        ], $analytics['quarterlyVisits']);

        $dayRows = array_map(fn (array $d): array => [
            $d['hari'],
            $d['total'],
            $d['persentase'] . '%',
        ], $analytics['visitsByDay']);

        $categoryRows = array_map(fn (array $c): array => [
            $c['nama_kategori'],
            $c['jumlah_buku'],
            $c['total_pinjam'],
            $c['total_wishlist'],
            $c['persentase'] . '%',
        ], $analytics['favoriteCategories']);

        $topBookRows = [];
        foreach ($analytics['topBooks'] as $index => $book) {
            $topBookRows[] = [
                $index + 1,
                $book->judul_buku,
                $book->kategori?->nama_kategori ?? 'Umum',
                $book->pinjam_details_count . 'x',
            ];
        }

        return AdminExportResponder::respond(
            $format,
            $filenameBase,
            'Laporan Dashboard & Analitik Perpustakaan',
            "Tahun {$analytics['tahun']}",
            [
                [
                    'title' => 'Ringkasan KPI',
                    'headings' => ['Indikator', 'Nilai'],
                    'rows' => $kpiRows,
                ],
                [
                    'title' => "Kunjungan Kuartal ({$analytics['tahun']})",
                    'headings' => ['Kuartal', 'Periode', 'Anggota', 'Tamu Umum', 'Total Kunjungan', 'Pertumbuhan QoQ'],
                    'rows' => $quarterRows,
                ],
                [
                    'title' => 'Kunjungan per Hari',
                    'headings' => ['Hari', 'Jumlah Kunjungan', 'Porsi'],
                    'rows' => $dayRows,
                ],
                [
                    'title' => 'Kategori Buku Terfavorit',
                    'headings' => ['Kategori', 'Koleksi', 'Dipinjam', 'Wishlist', 'Porsi'],
                    'rows' => $categoryRows,
                ],
                [
                    'title' => 'Top 5 Buku Terlaris',
                    'headings' => ['No', 'Judul Buku', 'Kategori', 'Frekuensi Dipinjam'],
                    'rows' => $topBookRows,
                ],
            ],
        );
    }

    /**
     * @return array<string, int>
     */
    private function buildStatistics(): array
    {
        return [
            'totalBooks' => Buku::query()->count(),
            'totalMembers' => User::query()->where('role_id', 2)->count(),
            'activeLoans' => PinjamDetail::query()->where('status', 'Pinjam')->count(),
            'returnRequests' => PinjamDetail::query()
                ->where('status', 'Pinjam')
                ->whereNotNull('return_requested_at')
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAnalytics(): array
    {
        $currentYear = now()->year;
        $visits = Schema::hasTable('buku_tamu')
            ? BukuTamu::query()->get(['id', 'user_id', 'created_at'])
            : collect();

        $quarterRanges = [
            1 => 'Jan - Mar',
            2 => 'Apr - Jun',
            3 => 'Jul - Sep',
            4 => 'Okt - Des',
        ];

        $quarterlyVisits = [];
        $previousTotal = null;

        foreach ($quarterRanges as $quarter => $rangeLabel) {
            $quarterItems = $visits->filter(
                fn (BukuTamu $visit): bool => $visit->created_at !== null
                    && $visit->created_at->year === $currentYear
                    && $visit->created_at->quarter === $quarter
            );

            $memberCount = $quarterItems->whereNotNull('user_id')->count();
            $guestCount = $quarterItems->whereNull('user_id')->count();
            $totalCount = $memberCount + $guestCount;

            $growthPercent = null;
            if ($previousTotal !== null) {
                if ($previousTotal === 0) {
                    $growthPercent = $totalCount > 0 ? 100.0 : 0.0;
                } else {
                    $growthPercent = round((($totalCount - $previousTotal) / $previousTotal) * 100, 1);
                }
            }

            $quarterlyVisits[] = [
                'kuartal' => "Q{$quarter}",
                'periode' => $rangeLabel,
                'member' => $memberCount,
                'tamu' => $guestCount,
                'total' => $totalCount,
                'pertumbuhan' => $growthPercent,
            ];

            $previousTotal = $totalCount;
        }

        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        $dayCounts = array_fill(1, 7, 0);
        foreach ($visits as $visit) {
            if ($visit->created_at !== null) {
                $dayIndex = $visit->created_at->dayOfWeekIso;
                $dayCounts[$dayIndex]++;
            }
        }

        $totalVisitsCount = array_sum($dayCounts);
        $visitsByDay = [];
        $busiestDay = ['hari' => '-', 'total' => 0, 'persentase' => 0.0];

        foreach ($dayNames as $dayIndex => $dayName) {
            $count = $dayCounts[$dayIndex];
            $percentage = $totalVisitsCount > 0 ? round(($count / $totalVisitsCount) * 100, 1) : 0.0;

            $visitsByDay[] = [
                'hari' => $dayName,
                'total' => $count,
                'persentase' => $percentage,
            ];

            if ($count > $busiestDay['total']) {
                $busiestDay = [
                    'hari' => $dayName,
                    'total' => $count,
                    'persentase' => $percentage,
                ];
            }
        }

        $categories = Kategori::query()
            ->with(['buku' => fn ($query) => $query->withCount(['pinjamDetails', 'wishlist'])])
            ->get();

        $totalBorrowsAllCategories = 0;
        $categoryRows = [];

        foreach ($categories as $category) {
            $borrowCount = $category->buku->sum('pinjam_details_count');
            $wishlistCount = $category->buku->sum('wishlist_count');
            $totalBorrowsAllCategories += $borrowCount;

            $categoryRows[] = [
                'nama_kategori' => $category->nama_kategori,
                'jumlah_buku' => $category->buku->count(),
                'total_pinjam' => $borrowCount,
                'total_wishlist' => $wishlistCount,
            ];
        }

        usort($categoryRows, function (array $a, array $b): int {
            if ($b['total_pinjam'] !== $a['total_pinjam']) {
                return $b['total_pinjam'] <=> $a['total_pinjam'];
            }

            return $b['total_wishlist'] <=> $a['total_wishlist'];
        });

        $favoriteCategories = array_map(function (array $row) use ($totalBorrowsAllCategories): array {
            $row['persentase'] = $totalBorrowsAllCategories > 0
                ? round(($row['total_pinjam'] / $totalBorrowsAllCategories) * 100, 1)
                : 0.0;

            return $row;
        }, $categoryRows);

        $topBooks = Buku::query()
            ->with('kategori')
            ->withCount('pinjamDetails')
            ->orderByDesc('pinjam_details_count')
            ->limit(5)
            ->get();

        $unpaidFinesTotal = PinjamDetail::query()
            ->where('status', 'Kembali')
            ->where('denda_status', 'belum')
            ->get()
            ->sum(fn (PinjamDetail $detail): float => (float) ($detail->totalDenda() ?? 0));

        $pendingGuestIdentities = Schema::hasColumn('pinjam', 'identitas_dikembalikan_at')
            ? Pinjam::query()
                ->where('tipe_peminjam', 'tamu')
                ->whereNotNull('nomor_identitas')
                ->whereNull('identitas_dikembalikan_at')
                ->count()
            : 0;

        return [
            'tahun' => $currentYear,
            'totalVisits' => $totalVisitsCount,
            'quarterlyVisits' => $quarterlyVisits,
            'visitsByDay' => $visitsByDay,
            'busiestDay' => $busiestDay,
            'favoriteCategories' => $favoriteCategories,
            'topBooks' => $topBooks,
            'unpaidFinesTotal' => $unpaidFinesTotal,
            'pendingGuestIdentities' => $pendingGuestIdentities,
        ];
    }

    public function tampilProfil()
    {
        return view('admin.profil');
    }

    public function updateProfil(Request $request)
    {
        $messages = [
            'nama.required' => 'Nama lengkap harus diisi.',
            'alamat.required' => 'Alamat harus diisi.',
            'image.image' => 'Gambar harus berupa file image.',
            'image.max' => 'Maksimal ukuran file 1 MB.',
        ];

        $validatedData = $request->validate([
            'nama' => 'required|string|max:128',
            'alamat' => 'required',
            'image' => 'nullable|image|mimes:jpeg,jpg,png|file|max:1024',
        ], $messages);

        if ($request->hasFile('image')) {
            if ($request->oldImage && $request->oldImage != 'profil-pic/default.jpg') {
                Storage::delete($request->oldImage);
            }
            $validatedData['image'] = $request->file('image')->store('profil-pic');
        }

        User::where('id', Auth::user()->id)->update($validatedData);

        return redirect()->route('admin.profil')->with('success', 'Profilmu berhasil diupdate.');
    }

    public function tampilGantiPassword()
    {
        return view('admin.ganti_password');
    }

    public function updateGantiPassword(Request $request)
    {
        $messages = [
            'password_saat_ini.required' => 'Password saat ini harus diisi.',
            'password_saat_ini.min' => 'Minimal 8 karakter.',
            'password_baru.required' => 'Password baru harus diisi.',
            'password_baru.min' => 'Minimal 8 karakter.',
            'konfirmasi_password.required' => 'Konfirmasi password harus diisi.',
            'konfirmasi_password.min' => 'Minimal 8 karakter.',
            'konfirmasi_password.same' => 'Password dan konfirmasi password tidak cocok.',
        ];

        $validatedData = $request->validate([
            'password_saat_ini' => 'required|string|min:8',
            'password_baru' => 'required|string|min:8',
            'konfirmasi_password' => 'required|string|min:8|same:password_baru',
        ], $messages);

        $cekPassword = Hash::check($request->password_saat_ini, auth()->user()->password);

        if (! $cekPassword) {
            return redirect()->back()->with('error', 'Gagal, password saat ini salah');
        }

        User::where('id', Auth::user()->id)->update([
            'password' => Hash::make($request->password_baru),
        ]);

        return redirect()->route('admin.ganti-password')->with('success', 'Password berhasil diupdate.');
    }
}
