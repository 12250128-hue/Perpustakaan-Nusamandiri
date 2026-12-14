<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Buku;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        $opnames = StockOpname::query()
            ->with('petugas')
            ->withCount('items')
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.stock_opname.index', compact('opnames'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $opname = DB::transaction(function () use ($request, $validated): StockOpname {
            $kode = 'OPN-'.now()->format('ymdHis');
            $opname = StockOpname::create([
                'kode_opname' => $kode,
                'user_id' => $request->user()->id,
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'draft',
            ]);

            $books = Buku::query()->orderBy('judul_buku')->get();
            foreach ($books as $book) {
                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'buku_id' => $book->id,
                    'stok_sistem' => (int) $book->stok,
                    'stok_fisik' => 0,
                    'selisih' => -((int) $book->stok),
                ]);
            }

            ActivityLog::record('stock_opname', 'Mulai Stock Opname', "Memulai sesi stock opname {$opname->kode_opname}.", $opname);

            return $opname;
        });

        return redirect()->route('admin.master.stock-opname.show', $opname)
            ->with('success', "Sesi Stock Opname {$opname->kode_opname} berhasil dibuat.");
    }

    public function show(StockOpname $stockOpname): View
    {
        $stockOpname->load(['petugas', 'items.buku.kategori']);

        return view('admin.stock_opname.show', compact('stockOpname'));
    }

    public function updateItem(Request $request, StockOpname $stockOpname, StockOpnameItem $item): JsonResponse|RedirectResponse
    {
        abort_unless((int) $item->stock_opname_id === (int) $stockOpname->id, 404);

        if ($stockOpname->status !== 'draft') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Stock opname sudah selesai dan tidak dapat diubah.'], 422);
            }

            return back()->with('error', 'Stock opname sudah selesai.');
        }

        $validated = $request->validate([
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $stokFisik = (int) $validated['stok_fisik'];
        $selisih = $stokFisik - (int) $item->stok_sistem;

        $item->update([
            'stok_fisik' => $stokFisik,
            'selisih' => $selisih,
            'catatan' => $validated['catatan'] ?? $item->catatan,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Stok fisik diperbarui.',
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
            ]);
        }

        return back()->with('success', 'Stok fisik item berhasil diperbarui.');
    }

    public function complete(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status === 'selesai') {
            return back()->with('info', 'Stock opname ini sudah diselesaikan sebelumnya.');
        }

        $syncStock = $request->boolean('sync_stok');

        DB::transaction(function () use ($stockOpname, $syncStock): void {
            $stockOpname->load('items.buku');

            if ($syncStock) {
                foreach ($stockOpname->items as $item) {
                    if ($item->buku) {
                        $item->buku->update(['stok' => $item->stok_fisik]);
                    }
                }
            }

            $stockOpname->update([
                'status' => 'selesai',
                'completed_at' => now(),
            ]);

            ActivityLog::record(
                'stock_opname',
                'Selesaikan Stock Opname',
                "Menyelesaikan {$stockOpname->kode_opname}".($syncStock ? ' dengan sinkronisasi stok sistem.' : ' tanpa mengubah stok sistem.'),
                $stockOpname
            );
        });

        return redirect()->route('admin.master.stock-opname.show', $stockOpname)
            ->with('success', 'Stock Opname berhasil diselesaikan.');
    }
}
