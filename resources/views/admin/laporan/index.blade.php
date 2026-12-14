@extends('admin.layout.main')

@section('title', 'Laporan Peminjaman')
@section('content')
    <div class="container-fluid">

        {{-- Filter --}}
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.transaksi.laporan.index') }}" class="form-row align-items-end">
                    <div class="form-group col-md-3">
                        <label for="tgl_mulai">Tanggal Mulai</label>
                        <input type="date" id="tgl_mulai" name="tgl_mulai" class="form-control"
                            value="{{ $filters['tgl_mulai'] ?? '' }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="tgl_akhir">Tanggal Akhir</label>
                        <input type="date" id="tgl_akhir" name="tgl_akhir" class="form-control"
                            value="{{ $filters['tgl_akhir'] ?? '' }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="Pinjam" {{ ($filters['status'] ?? '') === 'Pinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
                            <option value="Kembali" {{ ($filters['status'] ?? '') === 'Kembali' ? 'selected' : '' }}>Sudah Dikembalikan</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3 d-flex gap-1">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="fas fa-search"></i> Tampilkan
                        </button>
                        @if (array_filter($filters))
                            <a href="{{ route('admin.transaksi.laporan.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Ringkasan & Tombol Export --}}
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Denda (hasil filter)</span>
                        <span class="info-box-number">Rp {{ number_format($totalDenda, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 d-flex flex-wrap align-items-center justify-content-end" style="gap: 8px;">
                <a href="{{ route('admin.transaksi.laporan.pdf', request()->query()) }}"
                    target="_blank" class="btn btn-danger">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
                <a href="{{ route('admin.transaksi.laporan.excel', request()->query()) }}"
                    class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <a href="{{ route('admin.transaksi.laporan.csv', request()->query()) }}"
                    class="btn btn-info">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        {{-- Tabel Data --}}
        <div class="card">
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped table-sm">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>No</th>
                            <th>No. Pinjam</th>
                            <th>Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tgl. Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Tgl. Pengembalian</th>
                            <th>Lama Pinjam</th>
                            <th>Denda/Hari</th>
                            <th>Total Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $detail)
                            <tr>
                                <td>{{ $data->firstItem() + $loop->index }}</td>
                                <td>{{ $detail->no_pinjam }}</td>
                                <td>
                                    {{ $detail->pinjam?->namaPeminjam() ?? '-' }}
                                    @if ($detail->pinjam?->isTamu())
                                        <div>
                                            <span class="badge badge-secondary">Tamu</span>
                                            @if ($detail->pinjam->labelIdentitas())
                                                <small class="text-muted d-block">{{ $detail->pinjam->labelIdentitas() }}</small>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $detail->buku->judul_buku ?? '-' }}</td>
                                <td>{{ $detail->pinjam->tgl_pinjam->format('d/m/Y') }}</td>
                                <td>
                                    @if ($detail->tgl_kembali)
                                        @if ($detail->status === 'Pinjam' && $detail->tgl_kembali->isPast())
                                            <span class="text-danger font-weight-bold">{{ $detail->tgl_kembali->format('d/m/Y') }}</span>
                                        @else
                                            {{ $detail->tgl_kembali->format('d/m/Y') }}
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $detail->tgl_pengembalian?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $detail->lama_pinjam }} hari</td>
                                <td>Rp {{ number_format((float) $detail->denda, 0, ',', '.') }}</td>
                                <td>
                                    @if ($detail->totalDenda() > 0)
                                        <strong class="text-danger">Rp {{ number_format($detail->totalDenda(), 0, ',', '.') }}</strong>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $detail->status === 'Kembali' ? 'badge-success' : 'badge-info' }}">
                                        {{ $detail->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">
                                    Tidak ada data transaksi yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                {{ $data->links() }}
            </div>
        </div>

    </div>
@endsection
