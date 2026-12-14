<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Buku;
use App\Models\BukuTamu;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\ReservasiBuku;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibraryEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_view_self_qr_and_download_card_and_read_ebook(): void
    {
        $member = $this->createUser(2, 'member@example.test', 'Budi');
        $book = $this->createBook(['file_ebook' => 'ebooks/sample.pdf']);

        $this->actingAs($member)
            ->get(route('member.profil'))
            ->assertOk()
            ->assertSee('Kartu Anggota &amp; QR Code Saya', false)
            ->assertSee('ANG-'.str_pad((string) $member->id, 5, '0', STR_PAD_LEFT));

        $this->actingAs($member)
            ->get(route('member.profil.kartu-qr'))
            ->assertOk();

        $this->actingAs($member)
            ->get(route('member.ebook', $book))
            ->assertOk()
            ->assertSee('sample.pdf');
    }

    public function test_booking_receipt_shows_qr_and_admin_can_verify_booking_qr(): void
    {
        $admin = $this->createUser(1, 'admin@example.test', 'Admin');
        $member = $this->createUser(2, 'member@example.test', 'Budi');
        $book = $this->createBook();

        $booking = Booking::create([
            'id_booking' => 'B261208001',
            'tgl_booking' => now(),
            'batas_ambil' => now()->addDay(),
            'user_id' => $member->id,
            'status' => 'pending',
        ]);
        $booking->booking_detail()->create([
            'buku_id' => $book->id,
            'jumlah' => 1,
            'lama_pinjam' => 7,
        ]);

        $this->actingAs($member)
            ->get(route('member.booking.show', $booking))
            ->assertOk()
            ->assertSee('QR Code Verifikasi Booking');

        $this->actingAs($admin)
            ->postJson(route('admin.transaksi.booking.verifikasi-qr'), ['kode' => 'BOOKING|B261208001'])
            ->assertOk()
            ->assertJson([
                'redirect' => route('admin.transaksi.booking.show', $booking),
            ]);
    }

    public function test_public_guest_can_get_qr_pass_and_admin_can_verify_and_checkout(): void
    {
        $admin = $this->createUser(1, 'admin@example.test', 'Admin');

        $storeResponse = $this->post(route('tamu.store'), [
            'nama_tamu' => 'Tamu Luar',
            'institusi' => 'Luar Wilayah',
            'keperluan' => 'Belajar Mandiri / Diskusi',
        ]);

        $visit = BukuTamu::query()->firstOrFail();
        $storeResponse->assertRedirect(route('tamu.pass', $visit->kode_tamu));
        $this->assertSame('menunggu', $visit->status_verifikasi);

        $this->get(route('tamu.pass', $visit->kode_tamu))
            ->assertOk()
            ->assertSee($visit->kode_tamu);

        $this->actingAs($admin)
            ->postJson(route('admin.transaksi.buku-tamu.verifikasi-qr'), ['kode' => 'TAMU|'.$visit->kode_tamu])
            ->assertOk()
            ->assertJsonPath('visit.status_verifikasi', 'terverifikasi');

        $this->actingAs($admin)
            ->post(route('admin.transaksi.buku-tamu.checkout', $visit))
            ->assertRedirect();

        $this->assertSame('selesai', $visit->fresh()->status_verifikasi);
    }

    public function test_unpaid_fine_blocks_new_borrowing_and_admin_can_settle_fine_and_guest_identity(): void
    {
        $admin = $this->createUser(1, 'admin@example.test', 'Admin');
        $member = $this->createUser(2, 'member@example.test', 'Budi');
        $book = $this->createBook(['stok' => 2, 'dipinjam' => 1]);
        $secondBook = $this->createBook(['judul_buku' => 'Buku Kedua', 'isbn' => '9786020000099']);

        $loan = Pinjam::create([
            'no_pinjam' => 'P261201001',
            'tgl_pinjam' => now()->subDays(10),
            'id_booking' => null,
            'id_user' => $member->id,
            'tipe_peminjam' => 'member',
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $detail = PinjamDetail::create([
            'no_pinjam' => $loan->no_pinjam,
            'id_buku' => $book->id,
            'tgl_kembali' => now()->subDays(3),
            'status' => 'Pinjam',
            'denda' => 1000,
            'denda_status' => 'belum',
            'lama_pinjam' => 7,
        ]);

        // Terlambat memblokir tambah ke keranjang
        $this->actingAs($member)
            ->post(route('member.keranjang.store', $secondBook))
            ->assertSessionHas('error');

        // Kembalikan dengan denda kerusakan & status belum lunas
        $this->actingAs($admin)
            ->post(route('admin.transaksi.pengembalian.store', $detail), [
                'kondisi_buku' => 'rusak',
                'denda_kerusakan' => 15000,
                'denda_status' => 'belum',
            ])
            ->assertRedirect(route('admin.transaksi.pengembalian.index'));

        $this->assertNotNull($member->fresh()->hasOverdueOrUnpaidFine());

        // Admin cek halaman tunggakan & tandai lunas
        $this->actingAs($admin)
            ->get(route('admin.transaksi.denda.index'))
            ->assertOk()
            ->assertSee('P261201001');

        $this->actingAs($admin)
            ->post(route('admin.transaksi.denda.lunasi', $detail))
            ->assertRedirect(route('admin.transaksi.denda.index'));

        $this->assertNull($member->fresh()->hasOverdueOrUnpaidFine());

        // Test pengembalian jaminan identitas tamu
        $guestLoan = Pinjam::create([
            'no_pinjam' => 'P261208009',
            'tgl_pinjam' => now(),
            'id_user' => null,
            'tipe_peminjam' => 'tamu',
            'nama_tamu' => 'Arnold',
            'asal_wilayah' => 'luar_wilayah',
            'jenis_identitas' => 'ktp',
            'nomor_identitas' => '3175000011112222',
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $this->actingAs($admin)
            ->post(route('admin.transaksi.denda.kembalikan-identitas', $guestLoan))
            ->assertRedirect(route('admin.transaksi.denda.index'));

        $this->assertNotNull($guestLoan->fresh()->identitas_dikembalikan_at);
    }

    public function test_reservation_queue_notifies_member_when_book_is_returned(): void
    {
        $admin = $this->createUser(1, 'admin@example.test', 'Admin');
        $borrower = $this->createUser(2, 'borrower@example.test', 'Peminjam');
        $waiter = $this->createUser(2, 'waiter@example.test', 'Pengantre');
        $book = $this->createBook(['stok' => 0, 'dipinjam' => 1]);

        $loan = Pinjam::create([
            'no_pinjam' => 'P261208010',
            'tgl_pinjam' => now()->subDays(2),
            'id_user' => $borrower->id,
            'tipe_peminjam' => 'member',
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        $detail = PinjamDetail::create([
            'no_pinjam' => $loan->no_pinjam,
            'id_buku' => $book->id,
            'tgl_kembali' => now()->addDays(5),
            'status' => 'Pinjam',
            'denda' => 1000,
            'lama_pinjam' => 7,
        ]);

        $this->actingAs($waiter)
            ->post(route('member.reservasi.store', $book))
            ->assertRedirect();

        $reservation = ReservasiBuku::query()->firstOrFail();
        $this->assertSame('menunggu', $reservation->status);

        $this->actingAs($admin)
            ->post(route('admin.transaksi.pengembalian.store', $detail))
            ->assertRedirect();

        $this->assertSame('siap_diambil', $reservation->fresh()->status);
        $this->assertNotEmpty($waiter->memberNotifications());
    }

    public function test_dashboard_analytics_activity_log_and_stock_opname_work(): void
    {
        $admin = $this->createUser(1, 'admin@example.test', 'Admin');
        $member = $this->createUser(2, 'member@example.test', 'Budi');
        $book = $this->createBook(['stok' => 4]);

        BukuTamu::create([
            'user_id' => $member->id,
            'keperluan' => 'Membaca & Meminjam Buku',
        ]);

        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboardResponse->assertOk()
            ->assertViewHas('analytics')
            ->assertSee('Matriks Tingkat Kunjungan per Kuartal')
            ->assertSee('Jenis / Kategori Buku Terfavorit')
            ->assertSee('Hari Paling Banyak Kunjungan');

        $this->actingAs($admin)
            ->post(route('admin.master.stock-opname.store'), ['catatan' => 'Opname Q4'])
            ->assertRedirect();

        $opname = StockOpname::query()->firstOrFail();
        $item = $opname->items()->firstOrFail();

        $this->actingAs($admin)
            ->putJson(route('admin.master.stock-opname.item.update', [$opname, $item]), [
                'stok_fisik' => 3,
                'catatan' => '1 buku di meja baca',
            ])
            ->assertOk()
            ->assertJson(['stok_fisik' => 3, 'selisih' => -1]);

        $this->actingAs($admin)
            ->post(route('admin.master.stock-opname.complete', $opname), ['sync_stok' => 1])
            ->assertRedirect();

        $this->assertSame('selesai', $opname->fresh()->status);
        $this->assertSame(3, (int) $book->fresh()->stok);
        $this->assertTrue(ActivityLog::query()->where('modul', 'stock_opname')->exists());

        $this->actingAs($admin)
            ->get(route('admin.aktivitas-log.index'))
            ->assertOk()
            ->assertSee('stock_opname');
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createBook(array $overrides = []): Buku
    {
        $category = Kategori::firstOrCreate(['nama_kategori' => 'Teknologi']);

        return Buku::create(array_merge([
            'judul_buku' => 'Panduan Laravel',
            'id_kategori' => $category->id,
            'pengarang' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2025,
            'isbn' => '978602'.random_int(1000000, 9999999),
            'stok' => 3,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/book-default-cover.jpg',
        ], $overrides));
    }
}
