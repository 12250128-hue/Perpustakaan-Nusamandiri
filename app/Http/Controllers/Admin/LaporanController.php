<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanPeminjamanExport;
use App\Http\Controllers\Controller;
use App\Models\PinjamDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $data = $this->buildQuery($filters)->paginate(15)->withQueryString();

        $totalDenda = $this->buildQuery($filters)->get()->sum(fn (PinjamDetail $d) => $d->totalDenda() ?? 0);

        return view('admin.laporan.index', compact('data', 'filters', 'totalDenda'));
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $data = $this->buildQuery($filters)->get();
        $totalDenda = $data->sum(fn (PinjamDetail $d) => $d->totalDenda() ?? 0);

        $pdf = Pdf::loadView('admin.laporan.pdf', compact('data', 'filters', 'totalDenda'))
            ->setPaper('A4', 'landscape');

        return $pdf->download('laporan-peminjaman.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse|StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return Excel::download(new LaporanPeminjamanExport($filters), 'laporan-peminjaman.xlsx');
    }

    public function exportCsv(Request $request): BinaryFileResponse|StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return Excel::download(
            new LaporanPeminjamanExport($filters),
            'laporan-peminjaman.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    /**
     * @return array{tgl_mulai: string|null, tgl_akhir: string|null, status: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_akhir' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'status'    => ['nullable', 'in:Pinjam,Kembali'],
        ]);
    }

    private function buildQuery(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        return PinjamDetail::query()
            ->with(['pinjam.anggota', 'buku'])
            ->when($filters['tgl_mulai'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['tgl_akhir'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at');
    }
}
