<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BukuControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_book_inventory_counters_start_at_zero(): void
    {
        $admin = $this->createAdmin();
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);

        $response = $this->actingAs($admin)->post(route('admin.master.buku.store'), [
            ...$this->bookAttributes($category),
            'dipinjam' => 10,
            'dibooking' => 10,
        ]);

        $response->assertRedirect(route('admin.master.buku.index'));
        $this->assertDatabaseHas('buku', [
            'judul_buku' => 'Buku Baru',
            'stok' => 5,
            'dipinjam' => 0,
            'dibooking' => 0,
        ]);
    }

    public function test_book_update_does_not_allow_manual_inventory_counter_changes(): void
    {
        $admin = $this->createAdmin();
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);
        $book = $this->createBook($category);

        $response = $this->actingAs($admin)->put(route('admin.master.buku.update', $book), [
            ...$this->bookAttributes($category),
            'judul_buku' => 'Judul Diperbarui',
            'dipinjam' => 10,
            'dibooking' => 10,
        ]);

        $response->assertRedirect(route('admin.master.buku.index'));
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'judul_buku' => 'Judul Diperbarui',
            'dipinjam' => 1,
            'dibooking' => 2,
        ]);
    }

    public function test_book_stock_cannot_be_reduced_below_reserved_and_borrowed_copies(): void
    {
        $admin = $this->createAdmin();
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);
        $book = $this->createBook($category);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.buku.edit', $book))
            ->put(route('admin.master.buku.update', $book), [
                ...$this->bookAttributes($category),
                'stok' => 2,
            ]);

        $response->assertRedirect(route('admin.master.buku.edit', $book));
        $response->assertSessionHasErrors('stok');
        $this->assertDatabaseHas('buku', [
            'id' => $book->id,
            'stok' => 5,
            'dipinjam' => 1,
            'dibooking' => 2,
        ]);
    }

    public function test_book_with_booking_history_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $member = User::create([
            'nama' => 'Anggota',
            'alamat' => 'Jakarta',
            'email' => 'member@example.test',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'is_active' => true,
        ]);
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);
        $book = $this->createBook($category);
        $booking = Booking::create([
            'id_booking' => 'B261026002',
            'user_id' => $member->id,
            'status' => 'pending',
            'tgl_booking' => now(),
            'batas_ambil' => now()->addDay(),
        ]);
        $booking->details()->create([
            'buku_id' => $book->id,
            'jumlah' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.buku.index'))
            ->delete(route('admin.master.buku.destroy', $book));

        $response->assertRedirect(route('admin.master.buku.index'));
        $response->assertSessionHas('error', 'Buku dengan riwayat booking tidak dapat dihapus.');
        $this->assertModelExists($book);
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

    private function createBook(Kategori $category): Buku
    {
        return Buku::create([
            ...$this->bookAttributes($category),
            'dipinjam' => 1,
            'dibooking' => 2,
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function bookAttributes(Kategori $category): array
    {
        return [
            'judul_buku' => 'Buku Baru',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2020,
            'isbn' => '9780000000000',
            'stok' => 5,
        ];
    }
}
