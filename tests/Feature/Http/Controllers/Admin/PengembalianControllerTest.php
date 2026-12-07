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
