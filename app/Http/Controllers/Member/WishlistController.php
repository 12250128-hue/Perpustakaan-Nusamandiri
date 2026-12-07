<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $wishlists = Wishlist::query()
            ->with(['buku.kategori'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(12);

        return view('Member.wishlist', compact('wishlists'));
    }

    public function toggle(Request $request, Buku $buku): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $wishlist = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('buku_id', $buku->id)
            ->first();

        if ($wishlist) {
            $wishlist->delete();
            $status = 'removed';
            $message = "Buku \"{$buku->judul_buku}\" dihapus dari daftar favorit / wishlist.";
        } else {
            Wishlist::create([
                'user_id' => $user->id,
                'buku_id' => $buku->id,
            ]);
            $status = 'added';
            $message = "Buku \"{$buku->judul_buku}\" berhasil ditambahkan ke favorit / wishlist!";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $status,
                'message' => $message,
                'totalWishlist' => $user->totalWishlist(),
            ]);
        }

        return back()->with('success', $message);
    }
}
