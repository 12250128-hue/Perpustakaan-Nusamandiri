<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('chat', [
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 2.000 karakter.',
        ]);

        ChatMessage::create([
            'member_id' => $request->user()->id,
            'sender_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        return redirect()
            ->to(route('member.index').'#chatModal')
            ->with('success', 'Pesan Anda berhasil dikirim ke admin.');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->totalUnreadChatMessages(),
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        ChatMessage::query()
            ->whereBelongsTo($request->user(), 'member')
            ->whereNull('read_at')
            ->where(fn ($query) => $query
                ->whereNull('sender_id')
                ->orWhere('sender_id', '!=', $request->user()->id))
            ->update(['read_at' => now()]);

        return response()->json([
            'count' => $request->user()->totalUnreadChatMessages(),
        ]);
    }
}
