@extends('admin.layout.main')

@section('title', 'Stock Opname Buku')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-clipboard-check mr-1"></i> Buat Sesi Stock Opname</h3>
                    </div>
                    <form method="POST" action="{{ route('admin.master.stock-opname.store') }}">
                        @csrf
                        <div class="card-body">
                            <p class="small text-muted">
                                Sistem akan mengambil snapshot stok seluruh koleksi buku saat ini untuk dicocokkan dengan jumlah fisik di rak (manual atau scan QR/barcode).
                            </p>
                            <div class="form-group mb-0">
                                <label for="catatan">Catatan Sesi (Opsional)</label>
                                <textarea id="catatan" name="catatan" rows="2" class="form-control" placeholder="Contoh: Stock Opname Akhir Kuartal 4"></textarea>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-plus-circle mr-1"></i> Mulai Stock Opname Baru
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-history mr-1"></i> Riwayat Sesi Stock Opname</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-bordered table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tanggal (WIB)</th>
                                    <th>Petugas</th>
                                    <th>Jumlah Judul</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($opnames as $opname)
                                    <tr>
                                        <td><strong>{{ $opname->kode_opname }}</strong></td>
                                        <td>{{ $opname->created_at?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $opname->petugas?->nama ?? '-' }}</td>
                                        <td>{{ $opname->items_count }} judul</td>
                                        <td>
                                            <span class="badge {{ $opname->status === 'selesai' ? 'badge-success' : 'badge-warning' }}">
                                                {{ ucfirst($opname->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.master.stock-opname.show', $opname) }}" class="btn btn-xs btn-primary">
                                                <i class="fas fa-eye mr-1"></i> Buka
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada sesi stock opname.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">{{ $opnames->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
