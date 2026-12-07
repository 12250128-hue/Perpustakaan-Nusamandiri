<?php

namespace Tests\Feature\Http\Controllers\Member;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_send_a_chat_message_from_the_catalog(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($member)->post(route('member.chat.store'), [
            'message' => 'Apakah buku ini tersedia?',
            'member_id' => 999,
            'sender_id' => 999,
        ]);

        $response->assertRedirect(route('member.index').'#chatModal');
        $response->assertSessionHas('success', 'Pesan Anda berhasil dikirim ke admin.');
        $this->assertDatabaseHas('chat_messages', [
            'member_id' => $member->id,
            'sender_id' => $member->id,
            'message' => 'Apakah buku ini tersedia?',
        ]);
        $this->assertDatabaseMissing('chat_messages', ['member_id' => 999]);
    }

    public function test_member_sees_their_chat_history_and_not_another_members_messages(): void
    {
        $member = $this->createUser(2, 'member@example.test');
        $otherMember = $this->createUser(2, 'other@example.test');
        $admin = $this->createUser(1, 'admin@example.test');
        $member->chatMessages()->create([
            'sender_id' => $member->id,
            'message' => 'Pertanyaan saya sendiri',
        ]);
        $member->chatMessages()->create([
            'sender_id' => $admin->id,
            'message' => 'Balasan dari admin',
        ]);
        $otherMember->chatMessages()->create([
            'sender_id' => $otherMember->id,
            'message' => 'Pesan rahasia anggota lain',
        ]);

        $response = $this->actingAs($member)->get(route('member.index'));

        $response->assertOk();
        $response->assertSee('Chat Admin');
        $response->assertSee('class="catalog-chat-panel d-none"', false);
        $response->assertSee('aria-controls="chatModal" aria-expanded="false"', false);
        $response->assertSee('pointerdown', false);
        $response->assertSee('right: calc(100% + 12px)', false);
        $response->assertSee('id="member-chat-unread-badge"', false);
        $response->assertSee('Pertanyaan saya sendiri');
        $response->assertSee('Balasan dari admin');
        $response->assertDontSee('Pesan rahasia anggota lain');
    }

    public function test_member_gets_a_notification_for_admin_messages_and_clears_it_when_opening_chat(): void
    {
        $this->travelTo('2026-11-02 12:00:00');
        $member = $this->createUser(2, 'member@example.test');
        $admin = $this->createUser(1, 'admin@example.test');
        $member->chatMessages()->create([
            'sender_id' => $member->id,
            'message' => 'Pertanyaan anggota',
        ]);
        $reply = $member->chatMessages()->create([
            'sender_id' => $admin->id,
            'message' => 'Balasan admin',
        ]);

        $this->actingAs($member)
            ->get(route('member.chat.unread'))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $response = $this->postJson(route('member.chat.read'));

        $response->assertOk()->assertJson(['count' => 0]);
        $this->assertDatabaseHas('chat_messages', [
            'id' => $reply->id,
            'read_at' => now()->toDateTimeString(),
        ]);
    }

    public function test_guest_is_prompted_to_log_in_before_using_catalog_chat(): void
    {
        $response = $this->get(route('member.index'));

        $response->assertOk();
        $response->assertSee('Login untuk Chat');
        $this->post(route('member.chat.store'), ['message' => 'Tanya admin'])
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_member_chat_message_is_required_and_not_stored_when_empty(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($member)
            ->from(route('member.index'))
            ->post(route('member.chat.store'), ['message' => '']);

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHasErrorsIn('chat', [
            'message' => 'Pesan tidak boleh kosong.',
        ]);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_member_chat_rejects_messages_longer_than_two_thousand_characters(): void
    {
        $member = $this->createUser(2, 'member@example.test');

        $response = $this->actingAs($member)
            ->from(route('member.index'))
            ->post(route('member.chat.store'), [
                'message' => str_repeat('a', 2001),
            ]);

        $response->assertRedirect(route('member.index'));
        $response->assertSessionHasErrorsIn('chat', 'message');
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_admin_is_redirected_away_from_member_chat_endpoint(): void
    {
        $admin = $this->createUser(1, 'admin@example.test');

        $this->actingAs($admin)
            ->post(route('member.chat.store'), ['message' => 'Tidak boleh'])
            ->assertRedirect('/admin/dashboard');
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
