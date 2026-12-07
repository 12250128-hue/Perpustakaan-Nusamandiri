<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(): View
    {
        $latestMessageIds = ChatMessage::query()
            ->selectRaw('MAX(id)')
            ->groupBy('member_id');
        $conversations = ChatMessage::query()
            ->with('member')
            ->whereIn('id', $latestMessageIds)
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.chat.index', compact('conversations'));
    }

    public function show(User $member): View
    {
        abort_unless($member->role_id === 2, 404);

        ChatMessage::query()
            ->whereBelongsTo($member, 'member')
            ->whereColumn('sender_id', 'member_id')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $member->chatMessages()
            ->with('sender')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return view('admin.chat.show', compact('member', 'messages'));
    }

    public function store(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role_id === 2, 404);

        $validated = $request->validateWithBag('chat', [
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Balasan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 2.000 karakter.',
        ]);

        ChatMessage::create([
            'member_id' => $member->id,
            'sender_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        return redirect()
            ->route('admin.transaksi.chat.show', $member)
            ->with('success', 'Balasan berhasil dikirim.');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->totalUnreadChatMessages(),
        ]);
    }
}
