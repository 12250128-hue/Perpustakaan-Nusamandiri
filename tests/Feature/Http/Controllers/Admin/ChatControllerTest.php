<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_conversations_started_by_members(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $member->chatMessages()->create([
            'sender_id' => $member->id,
            'message' => 'Pesan awal',
        ]);
        $member->chatMessages()->create([
            'sender_id' => $admin->id,
            'message' => 'Balasan sebelumnya',
        ]);
        $otherMember->chatMessages()->create([
            'sender_id' => $otherMember->id,
            'message' => 'Pertanyaan anggota lain',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transaksi.chat.index'));

        $response->assertOk();
        $response->assertSee($member->nama);
        $response->assertSee('Balasan sebelumnya');
        $response->assertSee('Pertanyaan anggota lain');
        $response->assertDontSee('Pesan awal');
    }

    public function test_admin_can_reply_to_the_selected_member(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($admin)->post(
            route('admin.transaksi.chat.store', $member),
            ['message' => 'Silakan datang ke perpustakaan.'],
        );

        $response->assertRedirect(route('admin.transaksi.chat.show', $member));
        $response->assertSessionHas('success', 'Balasan berhasil dikirim.');
        $this->assertDatabaseHas('chat_messages', [
            'member_id' => $member->id,
            'sender_id' => $admin->id,
            'message' => 'Silakan datang ke perpustakaan.',
        ]);
    }

    public function test_admin_can_view_a_member_chat_and_message_content_is_escaped(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $member->chatMessages()->create([
            'sender_id' => $member->id,
            'message' => '<script>alert("unsafe")</script>',
        ]);
        $otherMember->chatMessages()->create([
            'sender_id' => $otherMember->id,
            'message' => 'Pesan milik orang lain',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.transaksi.chat.show', $member));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(&quot;unsafe&quot;)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert("unsafe")</script>', false);
        $response->assertDontSee('Pesan milik orang lain');
    }

    public function test_admin_gets_a_notification_for_member_messages_and_reading_thread_clears_it(): void
    {
        $this->travelTo('2026-11-02 12:00:00');
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');
        $memberMessage = $member->chatMessages()->create([
            'sender_id' => $member->id,
            'message' => 'Saya ingin bertanya.',
        ]);
        $member->chatMessages()->create([
            'sender_id' => $admin->id,
            'message' => 'Silakan.',
            'read_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.transaksi.chat.unread'))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $this->get(route('admin.transaksi.chat.show', $member))
            ->assertOk();

        $this->assertDatabaseHas('chat_messages', [
            'id' => $memberMessage->id,
            'read_at' => now()->toDateTimeString(),
        ]);

        $this->get(route('admin.transaksi.chat.unread'))
            ->assertOk()
            ->assertJson(['count' => 0]);
    }

    public function test_member_cannot_open_admin_chat_management(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $this->actingAs($member)
            ->get(route('admin.transaksi.chat.index'))
            ->assertRedirect('/');
    }

    public function test_admin_cannot_open_a_chat_for_a_non_member_account(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $otherAdmin = $this->createUser(1, 'other-admin@example.test');

        $this->actingAs($admin)
            ->get(route('admin.transaksi.chat.show', $otherAdmin))
            ->assertNotFound();

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_admin_reply_requires_a_message(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($admin)
            ->from(route('admin.transaksi.chat.show', $member))
            ->post(route('admin.transaksi.chat.store', $member), ['message' => '']);

        $response->assertRedirect(route('admin.transaksi.chat.show', $member));
        $response->assertSessionHasErrorsIn('chat', [
            'message' => 'Balasan tidak boleh kosong.',
        ]);
        $this->assertDatabaseCount('chat_messages', 0);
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
