<?php

namespace Tests\Feature\Http\Controllers\Member;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Temp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeranjangControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_the_cart(): void
    {
        $response = $this->get(route('member.keranjang.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_member_cart(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)->get(route('member.keranjang.index'));

        $response->assertRedirect('/admin/dashboard');
    }

    public function test_member_can_add_a_book_to_the_persistent_cart(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();

        $response = $this->actingAs($member)->post(route('member.keranjang.store', $book));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('success', 'Buku berhasil ditambahkan ke keranjang.');
        $this->assertDatabaseHas('temp', [
            'id_buku' => $book->id,
            'id_user' => $member->id,
        ]);
    }

    public function test_member_cannot_add_the_same_book_twice(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)->post(route('member.keranjang.store', $book));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('error', 'Buku sudah ada di keranjang.');
        $this->assertDatabaseCount('temp', 1);
    }

    public function test_member_cannot_add_a_book_that_is_out_of_stock(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook(stock: 0);

        $response = $this->actingAs($member)->post(route('member.keranjang.store', $book));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('error', 'Buku sedang tidak tersedia.');
        $this->assertDatabaseCount('temp', 0);
    }

    public function test_cart_is_limited_to_three_books(): void
    {
        $member = $this->createUser(2);
        $books = collect(range(1, 4))->map(
            fn (int $number): Buku => $this->createBook(title: 'Buku '.$number),
        );

        foreach ($books->take(3) as $book) {
            $this->actingAs($member)
                ->post(route('member.keranjang.store', $book))
                ->assertSessionHas('success');
        }

        $response = $this->actingAs($member)->post(route('member.keranjang.store', $books[3]));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('error', 'Total buku di keranjang, booking, dan sedang dipinjam tidak boleh lebih dari tiga.');
        $this->assertDatabaseCount('temp', 3);
    }

    public function test_member_can_add_books_up_to_the_combined_booking_limit(): void
    {
        $member = $this->createUser(2);
        $firstBookedBook = $this->createBook(title: 'Buku Booking Satu');
        $secondBookedBook = $this->createBook(title: 'Buku Booking Dua');
        $firstCartBook = $this->createBook(title: 'Buku Keranjang Satu');
        $secondCartBook = $this->createBook(title: 'Buku Keranjang Dua');
        $booking = $this->createBooking($member, $firstBookedBook);
        $booking->booking_detail()->create([
            'buku_id' => $secondBookedBook->id,
            'jumlah' => 1,
        ]);

        $this->actingAs($member)
            ->post(route('member.keranjang.store', $firstCartBook))
            ->assertSessionHas('success', 'Buku berhasil ditambahkan ke keranjang.');

        $response = $this->actingAs($member)
            ->post(route('member.keranjang.store', $secondCartBook));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('error', 'Total buku di keranjang, booking, dan sedang dipinjam tidak boleh lebih dari tiga.');
        $this->assertDatabaseCount('temp', 1);
    }

    public function test_member_cannot_add_a_book_already_in_a_pending_booking(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        $this->createBooking($member, $book);

        $response = $this->actingAs($member)->post(route('member.keranjang.store', $book));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('error', 'Buku sudah dibooking atau sedang dipinjam.');
        $this->assertDatabaseCount('temp', 0);
    }

    public function test_member_can_view_and_remove_their_persistent_cart_items(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $this->actingAs($member)
            ->get(route('member.keranjang.index'))
            ->assertOk()
            ->assertSee($book->judul_buku)
            ->assertSee('Lama Pinjam')
            ->assertSee('Pilih lama pinjam')
            ->assertSee('max="30"', false)
            ->assertSee(route('member.keranjang.checkout'))
            ->assertSee(route('member.keranjang.destroy', $book));

        $response = $this->delete(route('member.keranjang.destroy', $book));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Buku berhasil dihapus dari keranjang.');
        $this->assertDatabaseCount('temp', 0);
    }

    public function test_checkout_creates_a_booking_with_a_24_hour_deadline_and_updates_stock(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $member = $this->createUser(2);
        $book = $this->createBook();
        Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)->post(
            route('member.keranjang.checkout'),
            $this->cartDurationPayload($member),
        );

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('member.booking.show', $booking));
        $response->assertSessionHas('success', 'Booking berhasil disimpan.');
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'id_booking' => 'B261026001',
            'user_id' => $member->id,
            'status' => 'pending',
            'tgl_booking' => '2026-10-26 12:00:00',
            'batas_ambil' => '2026-10-27 12:00:00',
        ]);
        $this->assertDatabaseHas('booking_details', [
            'booking_id' => $booking->id,
            'buku_id' => $book->id,
            'jumlah' => 1,
            'lama_pinjam' => 7,
        ]);
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 2,
            'dibooking' => 1,
        ]);
        $this->assertDatabaseCount('temp', 0);
    }

    public function test_checkout_can_create_a_booking_when_combined_books_do_not_exceed_three(): void
    {
        $member = $this->createUser(2);
        $bookedBook = $this->createBook(title: 'Buku Booking');
        $firstCartBook = $this->createBook(title: 'Buku Keranjang Satu');
        $secondCartBook = $this->createBook(title: 'Buku Keranjang Dua');
        $this->createBooking($member, $bookedBook);
        Temp::create(['id_user' => $member->id, 'id_buku' => $firstCartBook->id]);
        Temp::create(['id_user' => $member->id, 'id_buku' => $secondCartBook->id]);

        $response = $this->actingAs($member)->post(
            route('member.keranjang.checkout'),
            $this->cartDurationPayload($member),
        );

        $response->assertRedirect(route('member.booking.show', Booking::query()->orderByDesc('id')->firstOrFail()));
        $response->assertSessionHas('success', 'Booking berhasil disimpan.');
        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseCount('temp', 0);
    }

    public function test_member_can_choose_a_different_loan_duration_for_each_book(): void
    {
        $member = $this->createUser(2);
        $firstBook = $this->createBook(title: 'Buku Satu');
        $secondBook = $this->createBook(title: 'Buku Dua');
        $firstCartItem = Temp::create(['id_user' => $member->id, 'id_buku' => $firstBook->id]);
        $secondCartItem = Temp::create(['id_user' => $member->id, 'id_buku' => $secondBook->id]);

        $response = $this->actingAs($member)->post(route('member.keranjang.checkout'), [
            'lama' => [
                $firstCartItem->id => '14',
                $secondCartItem->id => 'custom',
            ],
            'lama_khusus' => [
                $secondCartItem->id => 21,
            ],
        ]);

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('member.booking.show', $booking));
        $this->assertDatabaseHas('booking_details', [
            'booking_id' => $booking->id,
            'buku_id' => $firstBook->id,
            'lama_pinjam' => 14,
        ]);
        $this->assertDatabaseHas('booking_details', [
            'booking_id' => $booking->id,
            'buku_id' => $secondBook->id,
            'lama_pinjam' => 21,
        ]);
    }

    public function test_checkout_requires_a_duration_for_each_cart_item(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), []);

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors('lama');
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('temp', 1);
    }

    public function test_custom_duration_must_be_between_one_and_thirty_days(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        $cartItem = Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), [
                'lama' => [$cartItem->id => 'custom'],
                'lama_khusus' => [$cartItem->id => 31],
            ]);

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors('lama_khusus.'.$cartItem->id);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_custom_duration_requires_a_day_count(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook();
        $cartItem = Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), [
                'lama' => [$cartItem->id => 'custom'],
            ]);

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors([
            'lama_khusus.'.$cartItem->id => 'Isi lama pinjam khusus antara 1 sampai 30 hari.',
        ]);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_checkout_rejects_a_cart_that_would_exceed_the_combined_booking_limit(): void
    {
        $member = $this->createUser(2);
        $bookedBook = $this->createBook(title: 'Buku Booking');
        $this->createBooking($member, $bookedBook);

        foreach (range(1, 3) as $number) {
            $book = $this->createBook(title: 'Buku Keranjang '.$number);
            Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);
        }

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), $this->cartDurationPayload($member));

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors([
            'keranjang' => 'Total buku di keranjang, booking, dan sedang dipinjam tidak boleh lebih dari tiga.',
        ]);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('temp', 3);
    }

    public function test_checkout_rejects_an_empty_cart_without_creating_a_booking(): void
    {
        $member = $this->createUser(2);

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), $this->cartDurationPayload($member));

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors('keranjang');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_checkout_does_not_book_a_cart_item_that_is_out_of_stock(): void
    {
        $member = $this->createUser(2);
        $book = $this->createBook(stock: 0);
        Temp::create(['id_user' => $member->id, 'id_buku' => $book->id]);

        $response = $this->actingAs($member)
            ->from(route('member.keranjang.index'))
            ->post(route('member.keranjang.checkout'), $this->cartDurationPayload($member));

        $response->assertRedirect(route('member.keranjang.index'));
        $response->assertSessionHasErrors('keranjang');
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('temp', [
            'id_buku' => $book->id,
            'id_user' => $member->id,
        ]);
    }

    public function test_member_can_only_view_their_own_booking_receipts(): void
    {
        $member = $this->createUser(2);
        $otherMember = $this->createUser(2, 'other@example.test');
        $ownBook = $this->createBook(title: 'Buku Anggota');
        $otherBook = $this->createBook(title: 'Buku Anggota Lain');
        $ownBooking = $this->createBooking($member, $ownBook);
        $otherBooking = $this->createBooking($otherMember, $otherBook);

        $response = $this->actingAs($member)->get(route('member.booking.show', $ownBooking));

        $response->assertOk();
        $response->assertSee($ownBooking->id_booking);
        $response->assertSee('Data Booking');
        $response->assertSee('Tanggal Booking');
        $response->assertSee('Batas Ambil');
        $response->assertSee('ID Booking');
        $response->assertSee('Tahun Terbit');
        $response->assertSee('Kategori');
        $this->assertSame(2, substr_count($response->getContent(), $ownBooking->id_booking));
        $response->assertSee('Cetak');
        $response->assertSee('Unduh PDF');
        $response->assertSee('window.print()', false);
        $response->assertSee($ownBook->judul_buku);
        $response->assertSee('7 hari');
        $response->assertSee(route('member.booking.pdf', $ownBooking));

        $pdfResponse = $this->actingAs($member)->get(route('member.booking.pdf', $ownBooking));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', $pdfResponse->headers->get('Content-Disposition'));
        $this->assertSame('%PDF', substr($pdfResponse->getContent(), 0, 4));

        $this->actingAs($member)
            ->get(route('member.booking.show', $otherBooking))
            ->assertNotFound();

        $this->actingAs($member)
            ->get(route('member.booking.pdf', $otherBooking))
            ->assertNotFound();

    }

    public function test_expired_booking_is_deleted_and_reserved_stock_is_released(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $member = $this->createUser(2);
        $book = $this->createBook();
        $booking = $this->createBooking($member, $book);
        $book->update(['stok' => 2, 'dibooking' => 1]);
        $booking->update(['batas_ambil' => now()->addDay()]);
        $this->travelTo('2026-10-27 12:00:01');

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        $this->assertDatabaseMissing('booking_details', ['booking_id' => $booking->id]);
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 3,
            'dibooking' => 0,
        ]);
    }

    private function createBook(int $stock = 3, string $title = 'Buku Uji'): Buku
    {
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);

        return Buku::create([
            'judul_buku' => $title,
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2020,
            'isbn' => '9780000000000',
            'stok' => $stock,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ]);
    }

    private function createUser(int $roleId, string $email = 'member@example.test'): User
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

    /**
     * @return array{lama: array<int, string>}
     */
    private function cartDurationPayload(User $member): array
    {
        return [
            'lama' => $member->keranjang()
                ->pluck('id')
                ->mapWithKeys(fn (int $id): array => [$id => '7'])
                ->all(),
        ];
    }
}
