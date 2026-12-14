<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KatalogDummySeeder extends Seeder
{
    /**
     * Seed diverse library categories and dummy catalog books idempotently.
     */
    public function run(): void
    {
        $categoryNames = [
            'Sastra & Fiksi',
            'Teknologi & Web',
            'Bisnis & Ekonomi',
            'Pengembangan Diri',
            'Sejarah & Sosial',
            'Sains & Riset',
            'Akuntansi',
            'Laravel',
            'Demokrasi',
            'PDF',
        ];

        $categories = [];
        foreach ($categoryNames as $name) {
            $category = Kategori::query()->firstOrCreate(['nama_kategori' => $name]);
            $categories[$name] = $category->id;
        }

        $books = [
            [
                'judul_buku' => 'Laskar Pelangi',
                'kategori' => 'Sastra & Fiksi',
                'pengarang' => 'Andrea Hirata',
                'penerbit' => 'Bentang Pustaka',
                'tahun_terbit' => '2021',
                'isbn' => '978-602-291-120-1',
                'stok' => 14,
                'image' => 'cover-buku/dummy-laskar-pelangi.jpg',
            ],
            [
                'judul_buku' => 'Bumi Manusia',
                'kategori' => 'Sastra & Fiksi',
                'pengarang' => 'Pramoedya Ananta Toer',
                'penerbit' => 'Lentera Dipantara',
                'tahun_terbit' => '2020',
                'isbn' => '978-602-291-120-2',
                'stok' => 11,
                'image' => 'cover-buku/dummy-bumi-manusia.jpg',
            ],
            [
                'judul_buku' => 'Pulang',
                'kategori' => 'Sastra & Fiksi',
                'pengarang' => 'Leila S. Chudori',
                'penerbit' => 'Kepustakaan Populer Gramedia',
                'tahun_terbit' => '2022',
                'isbn' => '978-602-291-120-3',
                'stok' => 9,
                'image' => 'cover-buku/dummy-pulang.jpg',
            ],
            [
                'judul_buku' => 'Hujan',
                'kategori' => 'Sastra & Fiksi',
                'pengarang' => 'Tere Liye',
                'penerbit' => 'Gramedia Pustaka Utama',
                'tahun_terbit' => '2023',
                'isbn' => '978-602-291-120-4',
                'stok' => 16,
                'image' => 'cover-buku/dummy-hujan.jpg',
            ],
            [
                'judul_buku' => 'Filosofi Kopi',
                'kategori' => 'Sastra & Fiksi',
                'pengarang' => 'Dewi Lestari',
                'penerbit' => 'Bentang Pustaka',
                'tahun_terbit' => '2021',
                'isbn' => '978-602-291-120-5',
                'stok' => 10,
                'image' => 'cover-buku/dummy-filosofi-kopi.jpg',
            ],
            [
                'judul_buku' => 'Clean Code Architecture',
                'kategori' => 'Teknologi & Web',
                'pengarang' => 'Robert C. Martin',
                'penerbit' => 'Pearson Education',
                'tahun_terbit' => '2022',
                'isbn' => '978-602-291-220-1',
                'stok' => 12,
                'image' => 'cover-buku/dummy-clean-code.jpg',
            ],
            [
                'judul_buku' => 'Full-Stack Laravel Modern',
                'kategori' => 'Teknologi & Web',
                'pengarang' => 'Taylor Otwell & Tim',
                'penerbit' => 'Informatika Nusantara',
                'tahun_terbit' => '2025',
                'isbn' => '978-602-291-220-2',
                'stok' => 15,
                'image' => 'cover-buku/dummy-fullstack-laravel.jpg',
            ],
            [
                'judul_buku' => 'Algoritma & Struktur Data Python',
                'kategori' => 'Teknologi & Web',
                'pengarang' => 'Budi Rahardjo',
                'penerbit' => 'Informatika Bandung',
                'tahun_terbit' => '2024',
                'isbn' => '978-602-291-220-3',
                'stok' => 13,
                'image' => 'cover-buku/dummy-algoritma-python.jpg',
            ],
            [
                'judul_buku' => 'Prinsip Desain UI/UX Modern',
                'kategori' => 'Teknologi & Web',
                'pengarang' => 'Eko Kurniawan Khannedy',
                'penerbit' => 'Andi Publisher',
                'tahun_terbit' => '2024',
                'isbn' => '978-602-291-220-4',
                'stok' => 10,
                'image' => 'cover-buku/dummy-uiux-design.jpg',
            ],
            [
                'judul_buku' => 'Psychology of Money',
                'kategori' => 'Bisnis & Ekonomi',
                'pengarang' => 'Morgan Housel',
                'penerbit' => 'Baca Media',
                'tahun_terbit' => '2023',
                'isbn' => '978-602-291-320-1',
                'stok' => 18,
                'image' => 'cover-buku/dummy-psychology-money.jpg',
            ],
            [
                'judul_buku' => 'The Lean Startup',
                'kategori' => 'Bisnis & Ekonomi',
                'pengarang' => 'Eric Ries',
                'penerbit' => 'Bentang Pustaka',
                'tahun_terbit' => '2021',
                'isbn' => '978-602-291-320-2',
                'stok' => 9,
                'image' => 'cover-buku/dummy-lean-startup.jpg',
            ],
            [
                'judul_buku' => 'Manajemen Keuangan Bisnis',
                'kategori' => 'Akuntansi',
                'pengarang' => 'Dr. Kasmir',
                'penerbit' => 'Rajawali Pers',
                'tahun_terbit' => '2022',
                'isbn' => '978-602-291-320-3',
                'stok' => 12,
                'image' => 'cover-buku/dummy-manajemen-keuangan.jpg',
            ],
            [
                'judul_buku' => 'Filosofi Teras',
                'kategori' => 'Pengembangan Diri',
                'pengarang' => 'Henry Manampiring',
                'penerbit' => 'Penerbit Buku Kompas',
                'tahun_terbit' => '2024',
                'isbn' => '978-602-291-420-1',
                'stok' => 17,
                'image' => 'cover-buku/dummy-filosofi-teras.jpg',
            ],
            [
                'judul_buku' => 'Atomic Habits',
                'kategori' => 'Pengembangan Diri',
                'pengarang' => 'James Clear',
                'penerbit' => 'Gramedia Pustaka Utama',
                'tahun_terbit' => '2025',
                'isbn' => '978-602-291-420-2',
                'stok' => 20,
                'image' => 'cover-buku/dummy-atomic-habits.jpg',
            ],
            [
                'judul_buku' => 'Sapiens: Riwayat Singkat Umat Manusia',
                'kategori' => 'Sejarah & Sosial',
                'pengarang' => 'Yuval Noah Harari',
                'penerbit' => 'Kepustakaan Populer Gramedia',
                'tahun_terbit' => '2023',
                'isbn' => '978-602-291-520-1',
                'stok' => 11,
                'image' => 'cover-buku/dummy-sapiens.jpg',
            ],
            [
                'judul_buku' => 'Nusantara: Sejarah Indonesia',
                'kategori' => 'Sejarah & Sosial',
                'pengarang' => 'Bernard H.M. Vlekke',
                'penerbit' => 'Kepustakaan Populer Gramedia',
                'tahun_terbit' => '2020',
                'isbn' => '978-602-291-520-2',
                'stok' => 8,
                'image' => 'cover-buku/dummy-sejarah-nusantara.jpg',
            ],
            [
                'judul_buku' => 'Kosmos & Penjelajahan Alam Semesta',
                'kategori' => 'Sains & Riset',
                'pengarang' => 'Carl Sagan',
                'penerbit' => 'Kepustakaan Populer Gramedia',
                'tahun_terbit' => '2021',
                'isbn' => '978-602-291-620-1',
                'stok' => 10,
                'image' => 'cover-buku/dummy-kosmos.jpg',
            ],
            [
                'judul_buku' => 'Metodologi Penelitian Kuantitatif',
                'kategori' => 'Sains & Riset',
                'pengarang' => 'Prof. Dr. Sugiyono',
                'penerbit' => 'Alfabeta Bandung',
                'tahun_terbit' => '2023',
                'isbn' => '978-602-291-620-2',
                'stok' => 14,
                'image' => 'cover-buku/dummy-metode-riset.jpg',
            ],
        ];

        foreach ($books as $bookData) {
            Buku::query()->firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'judul_buku' => $bookData['judul_buku'],
                    'id_kategori' => $categories[$bookData['kategori']],
                    'pengarang' => $bookData['pengarang'],
                    'penerbit' => $bookData['penerbit'],
                    'tahun_terbit' => $bookData['tahun_terbit'],
                    'stok' => $bookData['stok'],
                    'dipinjam' => 0,
                    'dibooking' => 0,
                    'image' => $bookData['image'],
                ]
            );
        }
    }
}
