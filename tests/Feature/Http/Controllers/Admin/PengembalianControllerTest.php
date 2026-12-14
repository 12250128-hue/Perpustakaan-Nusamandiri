<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengembalianControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_record_a_return_and_restore_book_inventory(): void
    {
        $this->travelTo('2026-11-02 12:00:00');
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $detail = $this->createLoanDetail($member, $book);

        $response = $this->actingAs($admin)
            ->post(route('admin.transaksi.pengembalian.store', $detail));

        $response->assertRedirect(route('admin.transaksi.pengembalian.index'));
        $response->assertSessionHas('success', 'Pengembalian buku berhasil dicatat.');
        $this->assertDatabaseHas('pinjam_detail', [
            'id' => $detail->id,
            'tgl_pengembalian' => '2026-11-02 12:00:00',
            'status' => 'Kembali',
            'id_petugas_kembali' => (string) $admin->id,
        ]);
        $this->assertDatabaseHas('pinjam', [
            'no_pinjam' => $detail->no_pinjam,
            'total_denda' => '1500.00',
        ]);
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 2,
            'dipinjam' => 0,
        ]);

        $this->actingAs($member)
            ->get(route('member.pinjam.index'))
            ->assertDontSee($book->judul_buku);
        $this->get(route('member.pinjam.riwayat'))
            ->assertSee($book->judul_buku);
    }

    public function test_admin_can_view_books_waiting_to_be_returned(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $detail = $this->createLoanDetail($member, $book);

        $response = $this->actingAs($admin)
            ->get(route('admin.transaksi.pengembalian.index'));

        $response->assertOk();
        $response->assertSee($member->nama);
        $response->assertSee($book->judul_buku);
        $response->assertSee('01/11/2026 12:00');
        $response->assertSee(route('admin.transaksi.pengembalian.store', $detail));
    }

    public function test_admin_can_see_a_member_return_request_in_the_pending_list(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $detail = $this->createLoanDetail($member, $this->createBook());
        $detail->update(['return_requested_at' => '2026-10-30 09:00:00']);

        $response = $this->actingAs($admin)
            ->get(route('admin.transaksi.pengembalian.index'));

        $response->assertOk();
        $response->assertSee('Diajukan 30/10/2026 09:00');
    }

    public function test_admin_cannot_record_the_same_return_twice(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $detail = $this->createLoanDetail($member, $book);
        $detail->update([
            'status' => 'Kembali',
            'tgl_pengembalian' => now(),
            'id_petugas_kembali' => (string) $admin->id,
        ]);
        $book->update([
            'stok' => 2,
            'dipinjam' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.pengembalian.index'))
            ->post(route('admin.transaksi.pengembalian.store', $detail));

        $response->assertRedirect(route('admin.transaksi.pengembalian.index'));
        $response->assertSessionHas('error', 'Buku ini sudah tercatat dikembalikan.');
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 2,
            'dipinjam' => 0,
        ]);
    }

    public function test_member_cannot_access_return_management(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $this->actingAs($member)
            ->get(route('admin.transaksi.pengembalian.index'))
            ->assertRedirect('/');
    }

    public function test_admin_can_filter_returns_by_member_scan_without_matching_other_members_books(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $jokoih = User::create([
            'nama' => 'Jokoih',
            'alamat' => 'Jakarta',
            'email' => 'jokoih@example.test',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'is_active' => true,
        ]);
        $prawowo = User::create([
            'nama' => 'Prawowo',
            'alamat' => 'Jakarta',
            'email' => 'prawowo@example.test',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'is_active' => true,
        ]);

        $category = Kategori::create(['nama_kategori' => 'Teknologi']);
        $jokoihBook = Buku::create([
            'judul_buku' => 'Buku Jokoih',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis A',
            'penerbit' => 'Penerbit A',
            'tahun_terbit' => 2024,
            'isbn' => '9780000000001',
            'stok' => 1,
            'dipinjam' => 1,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
        $prawowoBook = Buku::create([
            'judul_buku' => 'Laravel Dasar',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis B',
            'penerbit' => 'Penerbit B',
            'tahun_terbit' => 2024,
            'isbn' => '978602'.$jokoih->id.'000002',
            'stok' => 1,
            'dipinjam' => 1,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);

        $jokoihLoan = Pinjam::create([
            'no_pinjam' => 'P261123005',
            'tgl_pinjam' => '2026-11-23 16:08:00',
            'id_booking' => null,
            'id_user' => $jokoih->id,
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $jokoihLoan->pinjam_detail()->create([
            'id_buku' => $jokoihBook->id,
            'tgl_kembali' => '2026-11-30 16:08:00',
            'tgl_pengembalian' => null,
            'status' => 'Pinjam',
            'denda' => 1000,
            'lama_pinjam' => 7,
        ]);

        $prawowoLoan = Pinjam::create([
            'no_pinjam' => 'P261116004',
            'tgl_pinjam' => '2026-11-16 13:06:00',
            'id_booking' => null,
            'id_user' => $prawowo->id,
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $prawowoLoan->pinjam_detail()->create([
            'id_buku' => $prawowoBook->id,
            'tgl_kembali' => '2026-11-23 13:06:00',
            'tgl_pengembalian' => null,
            'status' => 'Pinjam',
            'denda' => 3000,
            'lama_pinjam' => 7,
        ]);

        // Scan QR kartu anggota (member_id + q=Jokoih)
        $response = $this->actingAs($admin)->get(route('admin.transaksi.pengembalian.index', [
            'member_id' => $jokoih->id,
            'q' => $jokoih->nama,
        ]));

        $response->assertOk();
        $response->assertSee('P261123005');
        $response->assertSee('Jokoih');
        $response->assertDontSee('Prawowo');
        $response->assertDontSee('Laravel Dasar');

        // Scan Barcode 1D kartu anggota (ANG-0000X)
        $memberCode = 'ANG-'.str_pad((string) $jokoih->id, 5, '0', STR_PAD_LEFT);
        $barcodeResponse = $this->actingAs($admin)->get(route('admin.transaksi.pengembalian.index', [
            'q' => $memberCode,
        ]));

        $barcodeResponse->assertOk();
        $barcodeResponse->assertSee('P261123005');
        $barcodeResponse->assertDontSee('Prawowo');
    }

    private function createUser(int $roleId, string $email): User
    {
        return User::create([
            'nama' => $roleId === 1 ? 'Administrator' : 'Anggota',
            'alamat' => 'Jakarta',
            'email' => $email,
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'is_active' => true,
        ]);
    }

    private function createBook(): Buku
    {
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);

        return Buku::create([
            'judul_buku' => 'Buku Uji',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2020,
            'isbn' => '9780000000000',
            'stok' => 1,
            'dipinjam' => 1,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }

    private function createLoanDetail(User $member, Buku $book): PinjamDetail
    {
        $loan = Pinjam::create([
            'no_pinjam' => 'P261026001',
            'tgl_pinjam' => '2026-10-26 12:00:00',
            'id_booking' => 'B261026001',
            'id_user' => $member->id,
            'total_denda' => 0,
            'id_petugas_pinjam' => '1',
        ]);

        return $loan->pinjam_detail()->create([
            'id_buku' => $book->id,
            'tgl_kembali' => '2026-11-01 12:00:00',
            'tgl_pengembalian' => null,
            'status' => 'Pinjam',
            'denda' => 1500,
            'lama_pinjam' => 6,
        ]);
    }
}
