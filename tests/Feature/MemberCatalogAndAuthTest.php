<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberCatalogAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_catalog_displays_an_empty_state(): void
    {
        $response = $this->get(route('member.index'));

        $response->assertOk();
        $response->assertSee('Belum ada buku yang tersedia di katalog.');
    }

    public function test_catalog_displays_books_and_links_to_their_detail_pages(): void
    {
        $book = $this->createBook();

        $response = $this->get(route('member.index'));

        $response->assertOk();
        $response->assertSee($book->judul_buku);
        $response->assertSee(route('member.detailBuku', $book));
        $response->assertSee('Stok: 3');
        $response->assertSee('Tambah ke keranjang');
        $response->assertSee('data-target="#loginModal"', false);
        $response->assertSee('action="'.route('registerMember').'"', false);
        $response->assertSee('action="'.route('member.loginMember').'"', false);
    }

    public function test_catalog_search_filters_books_by_title_author_publisher_isbn_or_category(): void
    {
        $book = $this->createBook();
        Buku::create([
            'judul_buku' => 'Dasar Jaringan Komputer',
            'id_kategori' => $book->id_kategori,
            'pengarang' => 'Penulis Lain',
            'penerbit' => 'Penerbit Lain',
            'tahun_terbit' => 2024,
            'isbn' => '9780000000000',
            'stok' => 2,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/jaringan.jpg',
        ]);

        $response = $this->get(route('member.index', ['q' => 'Andrea']));

        $response->assertOk();
        $response->assertSee($book->judul_buku);
        $response->assertDontSee('Dasar Jaringan Komputer');
        $response->assertSee('Menampilkan 1 hasil pencarian.');
    }

    public function test_catalog_can_filter_books_by_category(): void
    {
        $book = $this->createBook();

        $response = $this->get(route('member.index', ['kategori' => $book->id_kategori]));

        $response->assertOk();
        $response->assertSee($book->judul_buku);
        $response->assertSee('value="'.$book->id_kategori.'"', false);
        $response->assertSee('selected>', false);
    }

    public function test_detail_page_displays_book_metadata(): void
    {
        $book = $this->createBook();

        $response = $this->get(route('member.detailBuku', $book));

        $response->assertOk();
        $response->assertViewIs('Member.detail-buku');
        $response->assertSee($book->judul_buku);
        $response->assertSee($book->kategori->nama_kategori);
        $response->assertSee($book->pengarang);
        $response->assertSee($book->isbn);
    }

    public function test_detail_page_returns_not_found_for_an_unknown_book(): void
    {
        $response = $this->get(route('member.detailBuku', 999));

        $response->assertNotFound();
    }

    public function test_login_page_displays_a_working_login_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('action="'.route('login').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('Login Admin');
        $response->assertSee('href="'.route('member.index').'"', false);

        $this->get('/Login')->assertRedirect('/login');
    }

    public function test_registration_page_displays_a_working_registration_form(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('action="'.route('register').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('Daftar sebagai anggota');
    }

    public function test_guest_can_register_as_an_active_member_without_being_logged_in(): void
    {
        $response = $this->post(route('register'), [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'anggota-baru@example.test',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'role_id' => 1,
            'is_active' => false,
        ]);

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('success', 'Registrasi berhasil. Silakan masuk menggunakan akun Anda.');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'anggota-baru@example.test',
            'role_id' => 2,
            'is_active' => 1,
            'image' => 'profil-pic/default.jpg',
        ]);

        $member = User::query()->where('email', 'anggota-baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('password-rahasia', $member->password));
    }

    public function test_guest_can_register_from_the_catalog_modal_endpoint(): void
    {
        $response = $this->postJson(route('registerMember'), [
            'nama' => 'Anggota Modal',
            'alamat' => 'Depok',
            'email' => 'anggota-modal@example.test',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => 'Registrasi berhasil. Silakan masuk menggunakan akun Anda.',
            ]);
        $this->assertDatabaseHas('users', [
            'nama' => 'Anggota Modal',
            'alamat' => 'Depok',
            'email' => 'anggota-modal@example.test',
            'role_id' => 2,
            'is_active' => 1,
        ]);
        $this->assertGuest();
    }

    public function test_registration_rejects_an_existing_email(): void
    {
        $this->createUser(2);

        $response = $this->from(route('register'))->post(route('register'), [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'member@example.test',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar. Silakan gunakan email lain.',
        ]);
        $this->assertSame(1, User::query()->where('email', 'member@example.test')->count());
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'anggota-baru@example.test',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-berbeda',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'password' => 'Konfirmasi password tidak sama.',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'anggota-baru@example.test',
        ]);
    }

    public function test_registration_rejects_an_invalid_email_address(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'bukan-email',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'email' => 'Masukkan alamat email yang valid.',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'bukan-email',
        ]);
    }

    public function test_registration_rejects_a_password_shorter_than_eight_characters(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'nama' => 'Anggota Baru',
            'alamat' => 'Jakarta',
            'email' => 'anggota-baru@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'password' => 'Password minimal 8 karakter.',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'anggota-baru@example.test',
        ]);
    }

    public function test_registration_requires_all_member_details(): void
    {
        $response = $this->from(route('register'))->post(route('register'), []);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['nama', 'alamat', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_member_cannot_log_in_through_the_admin_login_page(): void
    {
        $member = $this->createUser(2);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $member->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_member_can_log_in_from_the_catalog_modal_endpoint(): void
    {
        $member = $this->createUser(2);

        $response = $this->postJson(route('member.loginMember'), [
            'email' => $member->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => 'Berhasil login.',
                'redirect' => route('member.index'),
            ]);
        $this->assertAuthenticatedAs($member);
    }

    public function test_admin_can_log_in_through_the_catalog_modal_endpoint_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = $this->createUser(1);

        $response = $this->postJson(route('member.loginMember'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => 'Berhasil login.',
                'redirect' => route('admin.dashboard'),
            ]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_log_in_and_is_redirected_to_the_admin_dashboard(): void
    {
        $admin = $this->createUser(1);

        $response = $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $member = $this->createUser(2, false);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $member->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        foreach (range(1, 5) as $_) {
            $this->from(route('login'))->post(route('login'), [
                'email' => 'member@example.test',
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'));
        }

        $this->from(route('login'))->post(route('login'), [
            'email' => 'member@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_user_with_an_unsupported_role_cannot_log_in(): void
    {
        $user = $this->createUser(3);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invalid_login_credentials_are_rejected(): void
    {
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'member@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $member = $this->createUser(2);

        $response = $this->actingAs($member)->post(route('logout'));

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHas('success', 'Anda telah logout.');
        $this->assertGuest();
    }

    private function createBook(): Buku
    {
        $category = Kategori::create([
            'nama_kategori' => 'Fiksi',
        ]);

        return Buku::create([
            'judul_buku' => 'Laskar Pelangi',
            'id_kategori' => $category->id,
            'pengarang' => 'Andrea Hirata',
            'penerbit' => 'Bentang Pustaka',
            'tahun_terbit' => 2005,
            'isbn' => '9789793062792',
            'stok' => 3,
            'dipinjam' => 0,
            'dibooking' => 0,
            'image' => 'cover-buku/laskar-pelangi.jpg',
        ]);
    }

    private function createUser(int $roleId, bool $isActive = true): User
    {
        $roleName = match ($roleId) {
            1 => 'admin',
            2 => 'member',
            default => 'unsupported',
        };

        return User::create([
            'nama' => $roleId === 1 ? 'Administrator' : 'Anggota',
            'alamat' => 'Jakarta',
            'email' => $roleName.'@example.test',
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'is_active' => $isActive,
        ]);
    }
}
