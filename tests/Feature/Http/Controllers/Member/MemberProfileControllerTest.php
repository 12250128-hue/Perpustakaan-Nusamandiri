<?php

namespace Tests\Feature\Http\Controllers\Member;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_member_profile_and_password_pages(): void
    {
        $this->get(route('member.profil'))->assertRedirect(route('login'));
        $this->get(route('member.ganti-password'))->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_member_profile_pages(): void
    {
        $admin = $this->createUser(1);

        $this->actingAs($admin)
            ->get(route('member.profil'))
            ->assertRedirect('/admin/dashboard');

        $this->actingAs($admin)
            ->get(route('member.ganti-password'))
            ->assertRedirect('/admin/dashboard');
    }

    public function test_member_can_view_their_profile_and_change_password_forms(): void
    {
        $member = $this->createUser(2);

        $this->actingAs($member)
            ->get(route('member.profil'))
            ->assertOk()
            ->assertSee($member->nama)
            ->assertSee($member->alamat)
            ->assertSee($member->email)
            ->assertSee(route('member.profil.update'))
            ->assertSee('id="toggleButton">Klik untuk Ubah Profil</button>', false)
            ->assertSee('id="image"', false)
            ->assertSee('form.requestSubmit();', false)
            ->assertDontSee("toggleButton.type = 'submit'", false);

        $this->actingAs($member)
            ->get(route('member.ganti-password'))
            ->assertOk()
            ->assertSee(route('member.ganti-password.update'))
            ->assertSee('name="password_saat_ini"', false)
            ->assertSee('name="password_baru"', false)
            ->assertSee('name="konfirmasi_password"', false);
    }

    public function test_member_can_update_profile_and_replace_their_profile_image(): void
    {
        $member = $this->createUser(2);
        $originalImage = 'profil-pic/old-profile.jpg';
        $member->update(['image' => $originalImage]);
        Storage::fake('public');
        Storage::disk('public')->put($originalImage, 'old profile image');

        $response = $this->actingAs($member)
            ->put(route('member.profil.update'), [
                'nama' => 'Nama Baru',
                'alamat' => 'Bandung',
                'email' => 'untrusted@example.test',
                'role_id' => 1,
                'image' => UploadedFile::fake()->image('profile.png'),
            ]);

        $response->assertRedirect(route('member.profil'));
        $response->assertSessionHas('success', 'Profilmu berhasil diupdate.');
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'nama' => 'Nama Baru',
            'alamat' => 'Bandung',
            'email' => 'member@example.test',
            'role_id' => 2,
        ]);
        Storage::disk('public')->assertMissing($originalImage);
        Storage::disk('public')->assertExists($member->fresh()->image);
    }

    public function test_member_profile_update_requires_name_and_address(): void
    {
        $member = $this->createUser(2);

        $response = $this->actingAs($member)
            ->from(route('member.profil'))
            ->put(route('member.profil.update'), []);

        $response->assertRedirect(route('member.profil'));
        $response->assertSessionHasErrors(['nama', 'alamat']);
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'nama' => 'Anggota',
            'alamat' => 'Jakarta',
        ]);
    }

    public function test_member_profile_rejects_a_non_image_upload_without_changing_the_profile(): void
    {
        $member = $this->createUser(2);
        Storage::fake('public');

        $response = $this->actingAs($member)
            ->from(route('member.profil'))
            ->put(route('member.profil.update'), [
                'nama' => 'Nama Baru',
                'alamat' => 'Bandung',
                'image' => UploadedFile::fake()->create('profile.txt', 10, 'text/plain'),
            ]);

        $response->assertRedirect(route('member.profil'));
        $response->assertSessionHasErrors('image');
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'nama' => 'Anggota',
            'alamat' => 'Jakarta',
        ]);
        $this->assertSame(null, $member->fresh()->image);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_member_can_change_password_with_their_current_password(): void
    {
        $member = $this->createUser(2);

        $response = $this->actingAs($member)->put(route('member.ganti-password.update'), [
            'password_saat_ini' => 'password',
            'password_baru' => 'new-password',
            'konfirmasi_password' => 'new-password',
        ]);

        $response->assertRedirect(route('member.ganti-password'));
        $response->assertSessionHas('success', 'Password berhasil diupdate.');
        $this->assertTrue(Hash::check('new-password', $member->fresh()->password));
    }

    public function test_member_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $member = $this->createUser(2);
        $passwordHash = $member->password;

        $response = $this->actingAs($member)
            ->from(route('member.ganti-password'))
            ->put(route('member.ganti-password.update'), [
                'password_saat_ini' => 'wrong-password',
                'password_baru' => 'new-password',
                'konfirmasi_password' => 'new-password',
            ]);

        $response->assertRedirect(route('member.ganti-password'));
        $response->assertSessionHasErrors([
            'password_saat_ini' => 'Password saat ini salah.',
        ]);
        $this->assertSame($passwordHash, $member->fresh()->password);
    }

    public function test_member_cannot_change_password_when_confirmation_does_not_match(): void
    {
        $member = $this->createUser(2);
        $passwordHash = $member->password;

        $response = $this->actingAs($member)
            ->from(route('member.ganti-password'))
            ->put(route('member.ganti-password.update'), [
                'password_saat_ini' => 'password',
                'password_baru' => 'new-password',
                'konfirmasi_password' => 'different-password',
            ]);

        $response->assertRedirect(route('member.ganti-password'));
        $response->assertSessionHasErrors('konfirmasi_password');
        $this->assertSame($passwordHash, $member->fresh()->password);
    }

    private function createUser(int $roleId): User
    {
        return User::create([
            'nama' => $roleId === 1 ? 'Administrator' : 'Anggota',
            'alamat' => 'Jakarta',
            'email' => $roleId === 1 ? 'admin@example.test' : 'member@example.test',
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'is_active' => true,
        ]);
    }
}
