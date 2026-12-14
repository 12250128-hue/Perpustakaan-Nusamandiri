<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Wishlist;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PengunjungDummySeeder extends Seeder
{
    /**
     * Seed members, guestbook visits across quarters, loans, wishlists, and book reviews.
     */
    public function run(): void
    {
        $now = CarbonImmutable::now();
        $year = $now->year;

        $memberIds = $this->seedMembers($now);
        $this->seedGuestbookVisits($memberIds, $year, $now);
        $this->seedBorrowingsReviewsAndWishlists($memberIds, $year, $now);
    }

    /**
     * @return array<int, int>
     */
    private function seedMembers(CarbonImmutable $now): array
    {
        $passwordHash = Hash::make('password');

        $profiles = [
            ['nama' => 'Nadia Kusuma', 'email' => 'nadia.kusuma@setaranusa.id', 'alamat' => 'Jl. Merdeka No. 14, Jakarta Selatan', 'months_ago' => 11],
            ['nama' => 'Bima Pratama', 'email' => 'bima.pratama@setaranusa.id', 'alamat' => 'Jl. Melati No. 8, Depok', 'months_ago' => 10],
            ['nama' => 'Siti Rahmawati', 'email' => 'siti.rahma@setaranusa.id', 'alamat' => 'Jl. Cendana No. 21, Bekasi', 'months_ago' => 9],
            ['nama' => 'Rizky Ramadhan', 'email' => 'rizky.ramadhan@setaranusa.id', 'alamat' => 'Jl. Anggrek No. 5, Tangerang', 'months_ago' => 7],
            ['nama' => 'Aulia Putri', 'email' => 'aulia.putri@setaranusa.id', 'alamat' => 'Jl. Kemang Timur No. 19, Jakarta', 'months_ago' => 6],
            ['nama' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@setaranusa.id', 'alamat' => 'Jl. Margonda Raya No. 42, Depok', 'months_ago' => 4],
            ['nama' => 'Dewi Sartika W.', 'email' => 'dewi.sartika@setaranusa.id', 'alamat' => 'Jl. Diponegoro No. 12, Bogor', 'months_ago' => 3],
            ['nama' => 'Hendra Wijaya', 'email' => 'hendra.wijaya@setaranusa.id', 'alamat' => 'Jl. Sudirman No. 88, Jakarta Pusat', 'months_ago' => 2],
        ];

        $ids = [];
        foreach ($profiles as $profile) {
            $createdAt = $now->subMonths($profile['months_ago'])->startOfMonth()->addDays(3)->setTime(9, 15);
            if ($createdAt->greaterThan($now)) {
                $createdAt = $now->subDays(2);
            }

            $user = User::query()->firstOrCreate(
                ['email' => $profile['email']],
                [
                    'nama' => $profile['nama'],
                    'alamat' => $profile['alamat'],
                    'image' => 'profil-pic/default.jpg',
                    'password' => $passwordHash,
                    'role_id' => 2,
                    'is_active' => 1,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );

            $ids[] = $user->id;
        }

        return $ids;
    }

    /**
     * Distribute visits across Q1-Q4 with organic upward growth and mid-week peaks.
     *
     * @param  array<int, int>  $memberIds
     */
    private function seedGuestbookVisits(array $memberIds, int $year, CarbonImmutable $now): void
    {
        $guestNames = [
            ['nama' => 'Ahmad Fauzan', 'institusi' => 'Universitas Negeri'],
            ['nama' => 'Rina Marlina', 'institusi' => 'SMA Negeri 1'],
            ['nama' => 'Dimas Saputra', 'institusi' => 'SMK Informatika'],
            ['nama' => 'Putri Lestari', 'institusi' => 'Komunitas Literasi Nusantara'],
            ['nama' => 'Galih Permana', 'institusi' => 'Politeknik Negeri'],
            ['nama' => 'Indah Cahyani', 'institusi' => 'UMUM'],
            ['nama' => 'Bagus Santoso', 'institusi' => 'Universitas Setara Nusa'],
            ['nama' => 'Yuni Kartika', 'institusi' => 'SMA Negeri 4'],
            ['nama' => 'Arif Hidayat', 'institusi' => 'Komunitas Riset Muda'],
            ['nama' => 'Novi Anggraini', 'institusi' => 'UMUM'],
        ];

        $purposes = [
            'Membaca / Meminjam Buku',
            'Tugas Akhir / Skripsi / Penelitian',
            'Belajar Kelompok & Referensi',
            'Mengakses Koleksi Digital',
            'Kunjungan & Studi Banding',
        ];

        // Weekday pool biased toward Rabu (3) and Kamis (4) for natural campus/public library rhythm
        $weekdayPattern = [3, 4, 3, 2, 1, 4, 3, 5, 2, 4, 3, 1, 6, 4, 2, 5, 3, 7];

        $quarterSpecs = [
            1 => ['start' => 1, 'end' => 3, 'members' => 13, 'guests' => 9],
            2 => ['start' => 4, 'end' => 6, 'members' => 19, 'guests' => 13],
            3 => ['start' => 7, 'end' => 9, 'members' => 27, 'guests' => 17],
            4 => ['start' => 10, 'end' => min(12, $now->month), 'members' => 30, 'guests' => 20],
        ];

        $sequence = 1;
        foreach ($quarterSpecs as $quarter => $spec) {
            $totalInQuarter = $spec['members'] + $spec['guests'];
            $qStart = CarbonImmutable::create($year, $spec['start'], 1, 9, 0, 0);
            $qEnd = CarbonImmutable::create($year, $spec['end'], 1, 16, 0, 0)->endOfMonth();
            if ($qEnd->greaterThan($now->subMinutes(30))) {
                $qEnd = $now->subMinutes(30);
            }

            if ($qStart->greaterThan($qEnd)) {
                continue;
            }

            $spanDays = max(1, (int) $qStart->diffInDays($qEnd));

            for ($i = 0; $i < $totalInQuarter; $i++) {
                $isMember = $i < $spec['members'];
                $kodeTamu = sprintf('TM-SEED-%d-Q%d-%03d', $year, $quarter, $i + 1);

                $baseDayOffset = (int) floor(($i / max(1, $totalInQuarter)) * $spanDays);
                $candidate = $qStart->addDays($baseDayOffset);

                // Shift to target weekday from natural library distribution
                $targetIsoDay = $weekdayPattern[$sequence % count($weekdayPattern)];
                $delta = $targetIsoDay - $candidate->dayOfWeekIso;
                $visitTime = $candidate->addDays($delta)->setTime(8 + ($sequence % 9), ($sequence * 7) % 55);

                if ($visitTime->lessThan($qStart)) {
                    $visitTime = $visitTime->addWeek();
                }
                if ($visitTime->greaterThan($qEnd)) {
                    $visitTime = $qEnd->subHours(2 + ($sequence % 6));
                }

                if ($isMember && $memberIds !== []) {
                    $memberId = $memberIds[$sequence % count($memberIds)];
                    $guestName = null;
                    $institusi = 'Anggota Setara Nusa';
                } else {
                    $memberId = null;
                    $guest = $guestNames[$sequence % count($guestNames)];
                    $guestName = $guest['nama'];
                    $institusi = $guest['institusi'];
                }

                BukuTamu::query()->firstOrCreate(
                    ['kode_tamu' => $kodeTamu],
                    [
                        'user_id' => $memberId,
                        'nama_tamu' => $guestName,
                        'institusi' => $institusi,
                        'keperluan' => $purposes[$sequence % count($purposes)],
                        'status_verifikasi' => 'selesai',
                        'verified_at' => $visitTime->addMinutes(2),
                        'checkout_at' => $visitTime->addMinutes(45 + ($sequence % 90)),
                        'created_at' => $visitTime,
                        'updated_at' => $visitTime,
                    ]
                );

                $sequence++;
            }
        }
    }

    /**
     * Seed natural borrowing transactions across categories, wishlists, and reviews.
     *
     * @param  array<int, int>  $memberIds
     */
    private function seedBorrowingsReviewsAndWishlists(array $memberIds, int $year, CarbonImmutable $now): void
    {
        if ($memberIds === []) {
            return;
        }

        $adminId = (string) (User::query()->where('role_id', 1)->value('id') ?? 1);

        // Weighted list so Sastra & Fiksi, Teknologi & Web, and Pengembangan Diri stand out naturally
        $loanBlueprint = [
            ['isbn' => '978-602-291-120-1', 'months_ago' => 9, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-2', 'months_ago' => 8, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-4', 'months_ago' => 7, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-1', 'months_ago' => 6, 'late_days' => 2, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-3', 'months_ago' => 5, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-5', 'months_ago' => 3, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-120-4', 'months_ago' => 1, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-2', 'months_ago' => 8, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-1', 'months_ago' => 7, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-3', 'months_ago' => 5, 'late_days' => 3, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-4', 'months_ago' => 4, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-2', 'months_ago' => 2, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-220-1', 'months_ago' => 0, 'late_days' => 0, 'paid' => false, 'active' => true],
            ['isbn' => '978-602-291-420-2', 'months_ago' => 7, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-420-1', 'months_ago' => 6, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-420-2', 'months_ago' => 4, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-420-1', 'months_ago' => 1, 'late_days' => 0, 'paid' => true, 'active' => true],
            ['isbn' => '978-602-291-320-1', 'months_ago' => 6, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-320-2', 'months_ago' => 3, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-320-1', 'months_ago' => 1, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-520-1', 'months_ago' => 5, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-520-2', 'months_ago' => 2, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-620-1', 'months_ago' => 4, 'late_days' => 0, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-620-2', 'months_ago' => 2, 'late_days' => 1, 'paid' => true, 'active' => false],
            ['isbn' => '978-602-291-320-3', 'months_ago' => 3, 'late_days' => 0, 'paid' => true, 'active' => false],
        ];

        $booksByIsbn = Buku::query()->get()->keyBy('isbn');

        foreach ($loanBlueprint as $index => $spec) {
            /** @var Buku|null $book */
            $book = $booksByIsbn->get($spec['isbn']);
            if ($book === null) {
                continue;
            }

            $noPinjam = sprintf('PS%02dSEED%03d', $year % 100, $index + 1);
            $userId = $memberIds[$index % count($memberIds)];
            $tglPinjam = $spec['months_ago'] > 0
                ? $now->subMonths($spec['months_ago'])->day(min(24, 5 + ($index % 19)))->setTime(10, 15)
                : $now->subDays(3)->setTime(10, 15);

            if ($tglPinjam->greaterThan($now->subDay())) {
                $tglPinjam = $now->subDays(3)->setTime(10, 15);
            }

            $lamaPinjam = 7;
            $tglKembali = $tglPinjam->addDays($lamaPinjam);
            $lateFine = $spec['late_days'] * 1000;

            $pinjam = Pinjam::query()->firstOrCreate(
                ['no_pinjam' => $noPinjam],
                [
                    'tgl_pinjam' => $tglPinjam,
                    'id_booking' => null,
                    'id_user' => $userId,
                    'tipe_peminjam' => 'member',
                    'total_denda' => $spec['active'] ? 0 : $lateFine,
                    'id_petugas_pinjam' => $adminId,
                    'created_at' => $tglPinjam,
                    'updated_at' => $tglPinjam,
                ]
            );

            $detailExists = PinjamDetail::query()
                ->where('no_pinjam', $pinjam->no_pinjam)
                ->where('id_buku', $book->id)
                ->exists();

            if (! $detailExists) {
                $tglPengembalian = $spec['active']
                    ? null
                    : $tglKembali->subDays($spec['late_days'] > 0 ? 0 : 1)->addDays($spec['late_days']);

                PinjamDetail::query()->create([
                    'no_pinjam' => $pinjam->no_pinjam,
                    'id_buku' => $book->id,
                    'tgl_kembali' => $tglKembali,
                    'tgl_pengembalian' => $tglPengembalian,
                    'status' => $spec['active'] ? 'Pinjam' : 'Kembali',
                    'denda' => 1000,
                    'denda_kerusakan' => 0,
                    'denda_status' => ($spec['active'] || $lateFine > 0 && ! $spec['paid']) ? 'belum' : 'lunas',
                    'kondisi_buku' => 'baik',
                    'lama_pinjam' => $lamaPinjam,
                    'id_petugas_kembali' => $spec['active'] ? null : $adminId,
                    'created_at' => $tglPinjam,
                    'updated_at' => $tglPengembalian ?? $tglPinjam,
                ]);

                if ($spec['active'] && $book->stok > 0) {
                    $book->decrement('stok');
                    $book->increment('dipinjam');
                }
            }
        }

        // Seed realistic wishlists & reviews on curated books
        $reviewTexts = [
            'Bahasa ringan, alur cerita kuat, dan sangat menginspirasi untuk pembaca muda.',
            'Referensi wajib yang mudah diikuti dari konsep dasar hingga studi kasus nyata.',
            'Cetakan buku rapi, kondisi koleksi di perpustakaan Setara Nusa sangat terawat.',
            'Membuka wawasan baru dan sangat membantu untuk tugas akhir maupun riset mandiri.',
            'Sangat direkomendasikan! Banyak pelajaran praktis yang langsung bisa diterapkan.',
        ];

        $bookList = $booksByIsbn->values();
        foreach ($bookList as $idx => $book) {
            $memberA = $memberIds[$idx % count($memberIds)];
            $memberB = $memberIds[($idx + 2) % count($memberIds)];

            Wishlist::query()->firstOrCreate([
                'user_id' => $memberA,
                'buku_id' => $book->id,
            ]);

            if ($idx % 2 === 0) {
                Wishlist::query()->firstOrCreate([
                    'user_id' => $memberB,
                    'buku_id' => $book->id,
                ]);
            }

            Ulasan::query()->firstOrCreate(
                ['user_id' => $memberA, 'buku_id' => $book->id],
                [
                    'rating' => $idx % 3 === 0 ? 4 : 5,
                    'komentar' => $reviewTexts[$idx % count($reviewTexts)],
                    'created_at' => $now->subDays(12 + ($idx * 4)),
                    'updated_at' => $now->subDays(12 + ($idx * 4)),
                ]
            );
        }
    }
}
