<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WalkInControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_from_outside_area_borrowing_over_two_days_requires_identity_number(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook();

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.walkin.create'))
            ->post(route('admin.transaksi.walkin.store'), [
                'tipe_peminjam' => 'tamu',
                'nama_tamu' => 'Arnold',
                'institusi_tamu' => 'Universitas Luar',
                'asal_wilayah' => 'luar_wilayah',
                'buku_ids' => [$book->id],
                'lama_pinjam' => 3,
                'denda' => 1000,
            ]);

        $response->assertRedirect(route('admin.transaksi.walkin.create'));
        $response->assertSessionHasErrors(['jenis_identitas', 'nomor_identitas']);
        $this->assertDatabaseCount('pinjam', 0);
    }

    public function test_guest_from_outside_area_borrowing_two_days_or_less_succeeds_without_identity_number(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook();

        $response = $this->actingAs($admin)
            ->post(route('admin.transaksi.walkin.store'), [
                'tipe_peminjam' => 'tamu',
                'nama_tamu' => 'Arnold',
                'institusi_tamu' => 'Umum',
                'asal_wilayah' => 'luar_wilayah',
                'buku_ids' => [$book->id],
                'lama_pinjam' => 2,
                'denda' => 1000,
            ]);

        $response->assertRedirect(route('admin.transaksi.pengembalian.index'));
        $this->assertDatabaseHas('pinjam', [
            'tipe_peminjam' => 'tamu',
            'id_user' => null,
            'nama_tamu' => 'Arnold',
            'asal_wilayah' => 'luar_wilayah',
            'nomor_identitas' => null,
        ]);
        $this->assertDatabaseHas('buku_tamu', [
            'nama_tamu' => 'Arnold',
            'user_id' => null,
        ]);
    }

    public function test_guest_from_inside_area_borrowing_over_two_days_succeeds_without_identity_number(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook();

        $response = $this->actingAs($admin)
            ->post(route('admin.transaksi.walkin.store'), [
                'tipe_peminjam' => 'tamu',
                'nama_tamu' => 'Rina',
                'institusi_tamu' => 'Warga Setara Nusa',
                'asal_wilayah' => 'dalam_wilayah',
                'buku_ids' => [$book->id],
                'lama_pinjam' => 4,
                'denda' => 1000,
            ]);

        $response->assertRedirect(route('admin.transaksi.pengembalian.index'));
        $this->assertDatabaseHas('pinjam', [
            'tipe_peminjam' => 'tamu',
            'nama_tamu' => 'Rina',
            'asal_wilayah' => 'dalam_wilayah',
        ]);
    }

    public function test_guest_from_outside_area_borrowing_over_two_days_with_ktp_or_student_card_is_tracked_across_logs(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook();
        $visit = BukuTamu::create([
            'user_id' => null,
            'nama_tamu' => 'Arnold',
            'institusi' => 'Universitas Luar',
            'keperluan' => 'Tugas Akhir / Skripsi / Penelitian',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.transaksi.walkin.store'), [
                'tipe_peminjam' => 'tamu',
                'buku_tamu_id' => $visit->id,
                'nama_tamu' => 'Arnold',
                'institusi_tamu' => 'Universitas Luar',
                'asal_wilayah' => 'luar_wilayah',
                'jenis_identitas' => 'ktp',
                'nomor_identitas' => '3175012345670001',
                'buku_ids' => [$book->id],
                'lama_pinjam' => 5,
                'denda' => 1000,
            ]);

        $response->assertRedirect(route('admin.transaksi.pengembalian.index'));
        $this->assertDatabaseHas('pinjam', [
            'tipe_peminjam' => 'tamu',
            'buku_tamu_id' => $visit->id,
            'nama_tamu' => 'Arnold',
            'asal_wilayah' => 'luar_wilayah',
            'jenis_identitas' => 'ktp',
            'nomor_identitas' => '3175012345670001',
        ]);

        $loan = Pinjam::query()->firstOrFail();

        // Terlihat pada log Buku Tamu
        $this->actingAs($admin)
            ->get(route('admin.transaksi.buku-tamu.index', ['tanggal' => now()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee($loan->no_pinjam)
            ->assertSee('3175012345670001')
            ->assertSee($book->judul_buku);

        // Bisa dicari via NIK/NIM pada halaman Pengembalian
        $this->actingAs($admin)
            ->get(route('admin.transaksi.pengembalian.index', ['q' => '3175012345670001']))
            ->assertOk()
            ->assertSee('Arnold')
            ->assertSee('KTP (NIK): 3175012345670001')
            ->assertSee($book->judul_buku);

        // Terlihat pada halaman Laporan
        $this->actingAs($admin)
            ->get(route('admin.transaksi.laporan.index'))
            ->assertOk()
            ->assertSee('Arnold')
            ->assertSee('3175012345670001');
    }

    private function createAdmin(): User
    {
        return User::create([
            'nama' => 'Administrator',
            'alamat' => 'Jakarta',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'is_active' => true,
        ]);
    }

    private function createBook(): Buku
    {
        $category = Kategori::create(['nama_kategori' => 'Referensi']);

        return Buku::create([
            'judul_buku' => 'Metodologi Penelitian',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2024,
            'isbn' => '9786021111111',
            'stok' => 3,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }
}
