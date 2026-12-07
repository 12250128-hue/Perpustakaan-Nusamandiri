<?php

namespace Tests\Feature\Http\Controllers\Member;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PinjamControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_admin_cannot_access_member_loan_pages(): void
    {
        $this->get(route('member.pinjam.index'))
            ->assertRedirect(route('login'));
        $this->get(route('member.pinjam.riwayat'))
            ->assertRedirect(route('login'));

        $admin = $this->createUser(1, 'admin@example.test');

        $this->actingAs($admin)
            ->get(route('member.pinjam.index'))
            ->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)
            ->get(route('member.pinjam.riwayat'))
            ->assertRedirect('/admin/dashboard');
    }

    public function test_member_can_view_only_their_active_loan_details(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $ownActiveBook = $this->createBook('Buku Aktif Saya');
        $ownHistoryBook = $this->createBook('Buku Riwayat Saya');
        $otherActiveBook = $this->createBook('Buku Anggota Lain');
        $this->createLoanDetail($member, $ownActiveBook, 'P261026001', 'Pinjam');
        $this->createLoanDetail($member, $ownHistoryBook, 'P261026002', 'Kembali');
        $this->createLoanDetail($otherMember, $otherActiveBook, 'P261026003', 'Pinjam');

        $response = $this->actingAs($member)->get(route('member.pinjam.index'));

        $response->assertOk();
        $response->assertSee($ownActiveBook->judul_buku);
        $response->assertDontSee($ownHistoryBook->judul_buku);
        $response->assertDontSee($otherActiveBook->judul_buku);
        $response->assertSee('Batas Pengembalian');
        $response->assertSee(route('member.pinjam.riwayat'));
        $response->assertSee('Ajukan Pengembalian');
    }

    public function test_member_history_shows_all_their_loan_details_and_excludes_other_members(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $ownHistoryBook = $this->createBook('Buku Sudah Kembali');
        $ownActiveBook = $this->createBook('Buku Masih Dipinjam');
        $otherHistoryBook = $this->createBook('Riwayat Anggota Lain');
        $this->createLoanDetail($member, $ownHistoryBook, 'P261026001', 'Kembali');
        $this->createLoanDetail($member, $ownActiveBook, 'P261026002', 'Pinjam');
        $this->createLoanDetail($otherMember, $otherHistoryBook, 'P261026003', 'Kembali');

        $response = $this->actingAs($member)->get(route('member.pinjam.riwayat'));

        $response->assertOk();
        $response->assertSee($ownHistoryBook->judul_buku);
        $response->assertSee($ownActiveBook->judul_buku);
        $response->assertDontSee($otherHistoryBook->judul_buku);
        $response->assertSee(route('member.pinjam.index'));
    }

    public function test_catalog_displays_loan_and_history_menu_links_with_member_book_counts(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $this->createLoanDetail($member, $this->createBook('Buku Aktif Satu'), 'P261026001', 'Pinjam');
        $this->createLoanDetail($member, $this->createBook('Buku Aktif Dua'), 'P261026002', 'Pinjam');
        $this->createLoanDetail($member, $this->createBook('Buku Kembali'), 'P261026003', 'Kembali');
        $this->createLoanDetail($otherMember, $this->createBook('Buku Anggota Lain'), 'P261026004', 'Pinjam');

        $response = $this->actingAs($member)->get(route('member.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('member.pinjam.index').'"', false);
        $response->assertSee('href="'.route('member.pinjam.riwayat').'"', false);
        $response->assertSee('Sedang Pinjam');
        $response->assertSee('Riwayat Peminjaman');
        $response->assertSee('badge badge-light">2</span>', false);
        $response->assertSee('badge badge-success">3</span>', false);
    }

    public function test_member_history_calculates_late_days_and_total_fine(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook('Buku Terlambat');
        $detail = $this->createLoanDetail($member, $book, 'P261026001', 'Kembali');
        $detail->update([
            'tgl_kembali' => '2026-10-20 12:00:00',
            'tgl_pengembalian' => '2026-10-22 12:00:00',
            'denda' => 1500,
        ]);

        $response = $this->actingAs($member)->get(route('member.pinjam.riwayat'));

        $response->assertOk();
        $response->assertSee('2 hari');
        $response->assertSee('Rp3.000');
    }

    public function test_member_can_request_an_early_return_without_marking_the_book_returned(): void
    {
        $this->travelTo('2026-10-28 12:00:00');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook('Buku Minta Kembali');
        $detail = $this->createLoanDetail($member, $book, 'P261026001', 'Pinjam');
        $detail->update(['tgl_kembali' => '2026-11-02 12:00:00']);

        $response = $this->actingAs($member)
            ->post(route('member.pinjam.return-request', $detail));

        $response->assertRedirect(route('member.pinjam.index'));
        $response->assertSessionHas(
            'success',
            'Permintaan pengembalian terkirim. Serahkan buku kepada petugas untuk konfirmasi.',
        );
        $this->assertDatabaseHas('pinjam_detail', [
            'id' => $detail->id,
            'status' => 'Pinjam',
            'return_requested_at' => '2026-10-28 12:00:00',
            'tgl_pengembalian' => null,
        ]);
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 2,
            'dipinjam' => 1,
        ]);
        $response = $this->get(route('member.pinjam.index'));
        $response->assertSee('Menunggu konfirmasi petugas');
    }

    public function test_member_cannot_request_return_of_another_members_book(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $detail = $this->createLoanDetail(
            $otherMember,
            $this->createBook('Buku Anggota Lain'),
            'P261026001',
            'Pinjam',
        );

        $this->actingAs($member)
            ->post(route('member.pinjam.return-request', $detail))
            ->assertNotFound();

        $this->assertDatabaseHas('pinjam_detail', [
            'id' => $detail->id,
            'status' => 'Pinjam',
            'return_requested_at' => null,
        ]);
    }

    public function test_member_cannot_request_return_more_than_once(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $detail = $this->createLoanDetail(
            $member,
            $this->createBook('Buku Minta Kembali'),
            'P261026001',
            'Pinjam',
        );
        $detail->update(['return_requested_at' => now()]);

        $response = $this->actingAs($member)
            ->post(route('member.pinjam.return-request', $detail));

        $response->assertRedirect(route('member.pinjam.index'));
        $response->assertSessionHas(
            'info',
            'Permintaan pengembalian buku ini sudah pernah diajukan atau buku telah dikembalikan.',
        );
        $this->assertDatabaseHas('pinjam_detail', [
            'id' => $detail->id,
            'status' => 'Pinjam',
        ]);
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

    private function createBook(string $title): Buku
    {
        $category = Kategori::create([
            'nama_kategori' => 'Fiksi',
        ]);

        return Buku::create([
            'judul_buku' => $title,
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2020,
            'isbn' => '9780000000000',
            'stok' => 2,
            'dipinjam' => 1,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }

    private function createLoanDetail(User $member, Buku $book, string $loanNumber, string $status): PinjamDetail
    {
        $loan = Pinjam::create([
            'no_pinjam' => $loanNumber,
            'tgl_pinjam' => now()->subDays(2),
            'id_booking' => 'B'.$loanNumber,
            'id_user' => $member->id,
            'total_denda' => 0,
            'id_petugas_pinjam' => '1',
        ]);

        return $loan->pinjam_detail()->create([
            'id_buku' => $book->id,
            'tgl_kembali' => now()->addDays(5),
            'tgl_pengembalian' => $status === 'Kembali' ? now() : null,
            'status' => $status,
            'denda' => 0,
            'lama_pinjam' => 7,
        ]);
    }
}
