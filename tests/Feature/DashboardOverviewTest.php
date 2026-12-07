<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_current_library_statistics(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $category = Kategori::create(['nama_kategori' => 'Fiksi']);
        $book = Buku::create([
            'judul_buku' => 'Laskar Pelangi',
            'id_kategori' => $category->id,
            'pengarang' => 'Andrea Hirata',
            'penerbit' => 'Bentang Pustaka',
            'tahun_terbit' => 2005,
            'isbn' => '9789793062792',
            'stok' => 3,
            'dipinjam' => 1,
            'dibooking' => 0,
            'image' => 'cover-buku/laskar-pelangi.jpg',
        ]);
        $loan = Pinjam::create([
            'no_pinjam' => 'P261102001',
            'tgl_pinjam' => now(),
            'id_booking' => 'B261102001',
            'id_user' => $member->id,
            'total_denda' => 0,
            'id_petugas_pinjam' => (string) $admin->id,
        ]);
        PinjamDetail::create([
            'no_pinjam' => $loan->no_pinjam,
            'id_buku' => $book->id,
            'tgl_kembali' => now()->addDays(7),
            'tgl_pengembalian' => null,
            'return_requested_at' => now(),
            'status' => 'Pinjam',
            'denda' => 1000,
            'lama_pinjam' => 7,
            'id_petugas_kembali' => null,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('statistics', [
                'totalBooks' => 1,
                'totalMembers' => 1,
                'activeLoans' => 1,
                'returnRequests' => 1,
            ])
            ->assertSee('Pengajuan Pengembalian');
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
}
