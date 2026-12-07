<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->post(route('admin.master.user.store'), [
                'nama' => 'User Baru',
                'alamat' => 'Jakarta',
                'email' => 'user-baru@example.test',
                'role_id' => 2,
                'password' => 'member-secret',
                'password_confirmation' => 'member-secret',
            ]);

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHas('success', 'User berhasil ditambahkan!');
        $this->assertDatabaseHas('users', [
            'nama' => 'User Baru',
            'alamat' => 'Jakarta',
            'email' => 'user-baru@example.test',
            'role_id' => 2,
            'image' => 'profil-pic/default.jpg',
            'is_active' => 1,
        ]);
        $user = User::query()->where('email', 'user-baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('member-secret', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_unauthenticated_request_cannot_create_a_user(): void
    {
        $response = $this->post(route('admin.master.user.store'), [
            'nama' => 'User Baru',
            'alamat' => 'Jakarta',
            'email' => 'user-baru@example.test',
            'role_id' => 2,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_non_admin_request_cannot_create_a_user(): void
    {
        $member = $this->createUser(2);

        $response = $this->actingAs($member)
            ->post(route('admin.master.user.store'), [
                'nama' => 'User Baru',
                'alamat' => 'Jakarta',
                'email' => 'user-baru@example.test',
                'role_id' => 2,
            ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('error', 'Akses ditolak.');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_required_user_fields_are_validated(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->post(route('admin.master.user.store'), []);

        $response->assertRedirectBackWithErrors(['nama', 'alamat', 'email', 'role_id', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_new_user_password_confirmation_must_match(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->post(route('admin.master.user.store'), [
                'nama' => 'User Baru',
                'alamat' => 'Jakarta',
                'email' => 'user-baru@example.test',
                'role_id' => 2,
                'password' => 'member-secret',
                'password_confirmation' => 'another-secret',
            ]);

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'user-baru@example.test']);
    }

    public function test_admin_can_reset_a_users_password_to_a_password_they_enter(): void
    {
        $admin = $this->createUser(1);
        $member = $this->createUser(2);

        $response = $this->actingAs($admin)->put(
            route('admin.master.user.resetPassword', $member),
            [
                'password' => 'changed-secret',
                'password_confirmation' => 'changed-secret',
            ],
        );

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHas('success', 'Password berhasil direset.');
        $response->assertSessionMissing('password');
        $this->assertTrue(Hash::check('changed-secret', $member->fresh()->password));
        $this->assertFalse(Hash::check('password', $member->fresh()->password));
    }

    public function test_reset_password_rejects_a_confirmation_mismatch_without_changing_the_password(): void
    {
        $admin = $this->createUser(1);
        $member = $this->createUser(2);
        $originalPasswordHash = $member->password;

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->put(route('admin.master.user.resetPassword', $member), [
                'password' => 'changed-secret',
                'password_confirmation' => 'another-secret',
            ]);

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHasErrors('password');
        $this->assertSame($originalPasswordHash, $member->fresh()->password);
    }

    public function test_admin_can_update_a_user_and_replace_the_profile_image(): void
    {
        $admin = $this->createUser(1);
        $user = $this->createUser(2);
        $originalPasswordHash = $user->password;
        $oldImagePath = 'profil-pic/old.jpg';
        $user->update(['image' => $oldImagePath]);
        Storage::fake('public');
        Storage::disk('public')->put($oldImagePath, 'old image');

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->put(route('admin.master.user.update', $user), [
                'nama' => 'Nama Diperbarui',
                'alamat' => 'Bandung',
                'email' => 'email-tidak-boleh-diubah@example.test',
                'role_id' => 1,
                'status' => 0,
                'image' => UploadedFile::fake()->image('profile.jpg'),
            ]);

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHas('success', 'User berhasil diupdate!');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nama' => 'Nama Diperbarui',
            'alamat' => 'Bandung',
            'email' => 'pengguna-2@example.test',
            'role_id' => 1,
            'is_active' => 0,
        ]);
        $this->assertSame($originalPasswordHash, $user->fresh()->password);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($user->fresh()->image);
    }

    public function test_user_update_requires_valid_form_fields(): void
    {
        $admin = $this->createUser(1);
        $user = $this->createUser(2);

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->put(route('admin.master.user.update', $user), []);

        $response->assertRedirectBackWithErrors(['nama', 'alamat', 'role_id', 'status']);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nama' => 'Pengguna Test',
            'role_id' => 2,
            'is_active' => 1,
        ]);
    }

    public function test_admin_can_delete_a_user_and_their_profile_image(): void
    {
        $admin = $this->createUser(1);
        $user = $this->createUser(2);
        $imagePath = 'profil-pic/user.jpg';
        $user->update(['image' => $imagePath]);
        Storage::fake('public');
        Storage::disk('public')->put($imagePath, 'profile image');

        $response = $this->actingAs($admin)
            ->from(route('admin.master.user.index'))
            ->delete(route('admin.master.user.destroy', $user));

        $response->assertRedirect(route('admin.master.user.index'));
        $response->assertSessionHas('success', 'User berhasil dihapus.');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_non_admin_cannot_delete_a_user(): void
    {
        $member = $this->createUser(2);
        $user = User::create([
            'nama' => 'Target Test',
            'alamat' => 'Jakarta',
            'email' => 'target@example.test',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($member)
            ->delete(route('admin.master.user.destroy', $user));

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_user_page_renders_flash_messages_as_safe_javascript(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)
            ->withSession(['error' => "User isn't permitted."])
            ->get(route('admin.master.user.index'));

        $response->assertOk();
        $response->assertSee("toastr.error('User isn\\u0027t permitted.');", false);
    }

    public function test_user_modal_has_working_close_and_submit_controls(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)->get(route('admin.master.user.index'));

        $response->assertOk();
        $response->assertSee('data-dismiss="modal"', false);
        $response->assertSee('class="btn btn-primary simpan-ubah"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('id="resetPasswordModal"', false);
    }

    private function createUser(int $roleId): User
    {
        return User::create([
            'nama' => 'Pengguna Test',
            'alamat' => 'Jakarta',
            'email' => 'pengguna-'.$roleId.'@example.test',
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'is_active' => 1,
        ]);
    }
}
