<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PinjamControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_cannot_access_admin_booking_management(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($member)->get(route('admin.transaksi.booking.index'));

        $response->assertRedirect('/');
    }

    public function test_empty_booking_list_does_not_render_a_mismatched_table_row(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');

        $response = $this->actingAs($admin)->get(route('admin.transaksi.booking.index'));

        $response->assertOk()
            ->assertSee('<th>No</th>', false)
            ->assertDontSee('<td colspan="7"', false);
    }

    public function test_admin_can_view_member_selected_durations_and_per_book_fines(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $detail = $booking->booking_detail()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.transaksi.booking.index'))
            ->assertOk()
            ->assertSee('Data Pemesanan')
            ->assertSee($booking->id_booking)
            ->assertSee($member->nama);

        $this->actingAs($admin)
            ->get(route('admin.transaksi.booking.show', $booking))
            ->assertOk()
            ->assertSee($book->judul_buku)
            ->assertSee('7 hari')
            ->assertSee('name="denda['.$detail->id.']"', false)
            ->assertDontSee('name="lama['.$detail->id.']"', false)
            ->assertSee(route('admin.transaksi.peminjaman.store', $booking));
    }

    public function test_admin_can_process_a_booking_into_a_loan_and_update_inventory_counters(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $firstBook = $this->createBook('Buku Pertama');
        $secondBook = $this->createBook('Buku Kedua');
        $booking = $this->createBooking($member, $firstBook);
        $secondDetail = $booking->booking_detail()->create([
            'buku_id' => $secondBook->id,
            'jumlah' => 1,
            'lama_pinjam' => 14,
        ]);
        $firstDetail = $booking->booking_detail()->where('buku_id', $firstBook->id)->firstOrFail();

        $response = $this->actingAs($admin)->post(
            route('admin.transaksi.peminjaman.store', $booking),
            [
                'denda' => [
                    $firstDetail->id => '1500.00',
                    $secondDetail->id => '2500.00',
                ],
            ],
        );

        $loan = Pinjam::query()->firstOrFail();
        $response->assertRedirect(route('admin.transaksi.booking.index'));
        $response->assertSessionHas('success', 'Data pinjaman berhasil disimpan dan booking telah dihapus.');
        $this->assertDatabaseHas('pinjam', [
            'no_pinjam' => 'P261026001',
            'tgl_pinjam' => '2026-10-26 12:00:00',
            'id_booking' => $booking->id_booking,
            'id_user' => $member->id,
            'total_denda' => '0.00',
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $this->assertDatabaseHas('pinjam_detail', [
            'no_pinjam' => $loan->no_pinjam,
            'id_buku' => $firstBook->id,
            'tgl_kembali' => '2026-11-02 12:00:00',
            'tgl_pengembalian' => null,
            'status' => 'Pinjam',
            'denda' => '1500.00',
            'lama_pinjam' => 7,
            'id_petugas_kembali' => null,
        ]);
        $this->assertDatabaseHas('pinjam_detail', [
            'no_pinjam' => $loan->no_pinjam,
            'id_buku' => $secondBook->id,
            'tgl_kembali' => '2026-11-09 12:00:00',
            'status' => 'Pinjam',
            'denda' => '2500.00',
            'lama_pinjam' => 14,
        ]);
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        $this->assertDatabaseMissing('booking_details', ['booking_id' => $booking->id]);
        $this->assertDatabaseHas('buku', [
            'id' => $firstBook->id,
            'stok' => 2,
            'dibooking' => 0,
            'dipinjam' => 1,
        ]);
        $this->assertDatabaseHas('buku', [
            'id' => $secondBook->id,
            'stok' => 2,
            'dibooking' => 0,
            'dipinjam' => 1,
        ]);
    }

    public function test_admin_processes_the_custom_loan_duration_selected_by_the_member(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $detail = $booking->booking_detail()->firstOrFail();
        $detail->update(['lama_pinjam' => 21]);

        $response = $this->actingAs($admin)->post(
            route('admin.transaksi.peminjaman.store', $booking),
            [
                'denda' => [$detail->id => 1500],
            ],
        );

        $response->assertRedirect(route('admin.transaksi.booking.index'));
        $this->assertDatabaseHas('pinjam_detail', [
            'id_buku' => $book->id,
            'tgl_kembali' => '2026-11-16 12:00:00',
            'lama_pinjam' => 21,
        ]);
    }

    public function test_admin_cannot_override_the_duration_selected_by_the_member(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $detail = $booking->booking_detail()->firstOrFail();

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.booking.show', $booking))
            ->post(route('admin.transaksi.peminjaman.store', $booking), [
                'denda' => [$detail->id => 1500],
                'lama' => [$detail->id => '14'],
                'lama_khusus' => [$detail->id => 14],
            ]);

        $response->assertRedirect(route('admin.transaksi.booking.show', $booking));
        $response->assertSessionHasErrors(['lama', 'lama_khusus']);
        $this->assertDatabaseCount('pinjam', 0);
    }

    public function test_invalid_per_book_penalty_does_not_process_the_booking(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $detail = $booking->booking_detail()->firstOrFail();

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.booking.show', $booking))
            ->post(route('admin.transaksi.peminjaman.store', $booking), [
                'denda' => [$detail->id => -1],
            ]);

        $response->assertRedirect(route('admin.transaksi.booking.show', $booking));
        $response->assertSessionHasErrors('denda.'.$detail->id);
        $this->assertModelExists($booking);
        $this->assertDatabaseCount('pinjam', 0);
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 2,
            'dibooking' => 1,
            'dipinjam' => 0,
        ]);
    }

    public function test_booking_cannot_be_processed_when_fine_inputs_do_not_match_its_details(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $firstBook = $this->createBook('Buku Pertama');
        $secondBook = $this->createBook('Buku Kedua');
        $booking = $this->createBooking($member, $firstBook);
        $secondDetail = $booking->booking_detail()->create([
            'buku_id' => $secondBook->id,
            'jumlah' => 1,
        ]);
        $firstDetail = $booking->booking_detail()->where('buku_id', $firstBook->id)->firstOrFail();

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.booking.show', $booking))
            ->post(route('admin.transaksi.peminjaman.store', $booking), [
                'denda' => [$firstDetail->id => 1000],
            ]);

        $response->assertRedirect(route('admin.transaksi.booking.show', $booking));
        $response->assertSessionHasErrors('denda');
        $this->assertModelExists($booking);
        $this->assertDatabaseCount('pinjam', 0);
    }

    public function test_expired_booking_cannot_be_processed_into_a_loan(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $detail = $booking->booking_detail()->firstOrFail();
        $booking->update(['batas_ambil' => now()->subSecond()]);

        $response = $this->actingAs($admin)->post(
            route('admin.transaksi.peminjaman.store', $booking),
            [
                'denda' => [$detail->id => 0],
            ],
        );

        $response->assertRedirect(route('admin.transaksi.booking.show', $booking));
        $response->assertSessionHas('error', 'Booking sudah melewati batas waktu pengambilan.');
        $this->assertModelExists($booking);
        $this->assertDatabaseCount('pinjam', 0);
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

    private function createBook(string $title = 'Buku Uji'): Buku
    {
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);

        return Buku::create([
            'judul_buku' => $title,
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2020,
            'isbn' => '9780000000000',
            'stok' => 2,
            'dipinjam' => 0,
            'dibooking' => 1,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }

    private function createBooking(User $member, Buku $book): Booking
    {
        $bookingDate = now();
        $booking = Booking::create([
            'id_booking' => 'B'.now()->format('ymd').str_pad((string) $member->id, 3, '0', STR_PAD_LEFT),
            'user_id' => $member->id,
            'status' => 'pending',
            'tgl_booking' => $bookingDate,
            'batas_ambil' => $bookingDate->copy()->addDay(),
        ]);

        $booking->booking_detail()->create([
            'buku_id' => $book->id,
            'jumlah' => 1,
        ]);

        return $booking;
    }
}
