<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminExportAndThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_dashboard_and_all_transaction_modules_in_pdf_xlsx_and_csv(): void
    {
        $admin = $this->createUser(1, 'admin@setaranusa.test', 'Petugas Setara Nusa');
        $member = $this->createUser(2, 'member@setaranusa.test', 'Anggota Uji');
        $book = $this->createBook();
        $book2 = $this->createBook();

        Booking::create([
            'id_booking' => 'B261208001',
            'tgl_booking' => now(),
            'batas_ambil' => now()->addDay(),
            'user_id' => $member->id,
            'status' => 'pending',
        ]);

        $visit = BukuTamu::create([
            'nama_tamu' => 'Arnold Tamu',
            'institusi' => 'Luar Wilayah',
            'keperluan' => 'Meminjam Buku',
            'kode_tamu' => 'TAMU-1234ABCD',
            'status_verifikasi' => 'terverifikasi',
            'verified_at' => now(),
        ]);

        $pinjam = Pinjam::create([
            'no_pinjam' => 'P261208001',
            'tgl_pinjam' => now()->subDays(5),
            'id_user' => null,
            'buku_tamu_id' => $visit->id,
            'tipe_peminjam' => 'tamu',
            'nama_tamu' => 'Arnold Tamu',
            'institusi_tamu' => 'Luar Wilayah',
            'asal_wilayah' => 'luar_wilayah',
            'jenis_identitas' => 'ktp',
            'nomor_identitas' => '3222010203040001',
            'id_petugas_pinjam' => $admin->id,
            'total_denda' => 0,
        ]);

        PinjamDetail::create([
            'no_pinjam' => $pinjam->no_pinjam,
            'id_buku' => $book->id,
            'tgl_kembali' => now()->subDays(2),
            'lama_pinjam' => 3,
            'denda' => 2000,
            'status' => 'Pinjam',
        ]);

        PinjamDetail::create([
            'no_pinjam' => $pinjam->no_pinjam,
            'id_buku' => $book2->id,
            'tgl_kembali' => now()->subDays(4),
            'tgl_pengembalian' => now()->subDay(),
            'lama_pinjam' => 3,
            'denda' => 2000,
            'kondisi_buku' => 'baik',
            'denda_kerusakan' => 0,
            'denda_status' => 'belum',
            'id_petugas_kembali' => $admin->id,
            'status' => 'Kembali',
        ]);

        $routes = [
            ['admin.dashboard.export', 'pdf'],
            ['admin.dashboard.export', 'xlsx'],
            ['admin.dashboard.export', 'csv'],
            ['admin.transaksi.booking.export', 'pdf'],
            ['admin.transaksi.booking.export', 'xlsx'],
            ['admin.transaksi.booking.export', 'csv'],
            ['admin.transaksi.pengembalian.export', 'pdf'],
            ['admin.transaksi.pengembalian.export', 'xlsx'],
            ['admin.transaksi.pengembalian.export', 'csv'],
            ['admin.transaksi.denda.export', 'pdf'],
            ['admin.transaksi.denda.export', 'xlsx'],
            ['admin.transaksi.denda.export', 'csv'],
            ['admin.transaksi.buku-tamu.export', 'pdf'],
            ['admin.transaksi.buku-tamu.export', 'xlsx'],
            ['admin.transaksi.buku-tamu.export', 'csv'],
        ];

        foreach ($routes as [$routeName, $format]) {
            $response = $this->actingAs($admin)->get(route($routeName, ['format' => $format]));
            $response->assertOk();
            $this->assertNotEmpty($response->baseResponse->headers->get('content-disposition'));
        }

        // Pastikan Laporan CSV juga berjalan baik bersama PDF & Excel
        $this->actingAs($admin)->get(route('admin.transaksi.laporan.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transaksi.laporan.excel'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transaksi.laporan.csv'))->assertOk();
    }

    public function test_non_admin_cannot_access_export_routes(): void
    {
        $member = $this->createUser(2, 'member2@setaranusa.test', 'Member Biasa');

        $this->actingAs($member)
            ->get(route('admin.dashboard.export', 'pdf'))
            ->assertRedirect();

        $this->actingAs($member)
            ->get(route('admin.transaksi.denda.export', 'csv'))
            ->assertRedirect();
    }

    public function test_theme_and_catalog_assets_are_configured_cleanly(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data-theme-label', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('data-theme-label', false);

        $this->get(route('member.index'))
            ->assertOk()
            ->assertSee('catalog-illustrated-page', false);

        $this->assertFileExists(public_path('assets/dist/img/login-bg-setara-nusa-dark.jpg'));
        $this->assertFileExists(public_path('assets/dist/img/catalog-bg-light.jpg'));
        $this->assertFileExists(public_path('assets/dist/img/catalog-bg-dark.jpg'));
        $this->assertFileExists(public_path('assets/dist/img/catalog-bg-light-wide.jpg'));
        $this->assertFileExists(public_path('assets/dist/img/catalog-bg-dark-wide.jpg'));
        $this->assertFileExists(public_path('assets/dist/img/default-avatar.png'));
        $this->assertFileExists(storage_path('app/public/profil-pic/default.jpg'));
        $this->assertFileExists(storage_path('app/public/cover-buku/book-default-cover.jpg'));
    }

    public function test_dummy_catalog_and_visitor_seeders_populate_natural_analytics_idempotently(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(18, Buku::query()->count());
        $this->assertGreaterThanOrEqual(8, User::query()->where('role_id', 2)->count());
        $this->assertGreaterThanOrEqual(100, BukuTamu::query()->count());
        $this->assertEquals(0, BukuTamu::query()->where('created_at', '>', now())->count());

        $this->get(route('member.index'))
            ->assertOk()
            ->assertSee('class="pagination"', false);

        $admin = User::query()->where('role_id', 1)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Laskar Pelangi')
            ->assertSee('Q1')
            ->assertSee('Q4');
    }

    private function createUser(int $roleId, string $email, string $name = 'User'): User
    {
        return User::create([
            'nama' => $name,
            'alamat' => 'Jakarta',
            'email' => $email,
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'is_active' => true,
        ]);
    }

    private function createBook(): Buku
    {
        $category = Kategori::firstOrCreate(['nama_kategori' => 'Teknologi']);

        return Buku::create([
            'judul_buku' => 'Panduan Laravel Setara Nusa',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2026,
            'isbn' => '978602'.random_int(1000000, 9999999),
            'stok' => 5,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }
}
