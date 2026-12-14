@extends('admin.layout.main')

@section('title', 'Tunggakan Denda & Jaminan Tamu')
@section('content')
    <div class="container-fluid">
        <div class="card card-outline card-danger mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <h3 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-money-bill-wave mr-1"></i> Tunggakan Denda Belum Lunas
                </h3>
                @include('admin.partials.export-buttons', [
                    'pdfUrl' => route('admin.transaksi.denda.export', 'pdf'),
                    'xlsxUrl' => route('admin.transaksi.denda.export', 'xlsx'),
                    'csvUrl' => route('admin.transaksi.denda.export', 'csv'),
                ])
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Pinjam</th>
                            <th>Peminjam</th>
                            <th>Judul Buku</th>
                            <th>Kondisi</th>
                            <th>Denda Keterlambatan</th>
                            <th>Denda Kerusakan</th>
                            <th>Total Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tunggakan as $detail)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $detail->no_pinjam }}</td>
                                <td>
                                    <strong>{{ $detail->pinjam?->namaPeminjam() ?? '-' }}</strong>
                                    @if ($detail->pinjam?->isTamu())
                                        <span class="badge badge-secondary ml-1">Tamu</span>
                                    @endif
                                </td>
                                <td>{{ $detail->buku?->judul_buku ?? '-' }}</td>
                                <td><span class="badge badge-info">{{ ucfirst($detail->kondisi_buku ?? 'baik') }}</span></td>
                                <td>Rp{{ number_format((float) ($detail->dendaKeterlambatan() ?? 0), 0, ',', '.') }}</td>
                                <td>Rp{{ number_format((float) ($detail->denda_kerusakan ?? 0), 0, ',', '.') }}</td>
                                <td class="text-danger font-weight-bold">Rp{{ number_format((float) ($detail->totalDenda() ?? 0), 0, ',', '.') }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.transaksi.denda.lunasi', $detail) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success">
                                            <i class="fas fa-check mr-1"></i> Tandai Lunas
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Tidak ada tunggakan denda yang belum lunas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-id-card mr-1"></i> Jaminan Identitas Tamu (Belum Dikembalikan)
                </h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Pinjam</th>
                            <th>Nama Tamu</th>
                            <th>Identitas Jaminan</th>
                            <th>Buku Dipinjam</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jaminanTamu as $loan)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $loan->no_pinjam }}</td>
                                <td>
                                    <strong>{{ $loan->nama_tamu }}</strong>
                                    @if ($loan->institusi_tamu)
                                        <div class="small text-muted">{{ $loan->institusi_tamu }}</div>
                                    @endif
                                </td>
                                <td><span class="badge badge-warning">{{ $loan->labelIdentitas() }}</span></td>
                                <td>
                                    @foreach ($loan->pinjam_detail as $item)
                                        <div class="small">
                                            {{ $item->buku?->judul_buku ?? '-' }}
                                            <span class="badge {{ $item->status === 'Kembali' ? 'badge-success' : 'badge-info' }}">{{ $item->status }}</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    @if ($loan->pinjam_detail->every(fn ($d) => $d->status === 'Kembali'))
                                        <form method="POST" action="{{ route('admin.transaksi.denda.kembalikan-identitas', $loan) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-success">
                                                <i class="fas fa-handshake mr-1"></i> Identitas Dikembalikan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">Menunggu buku kembali</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada jaminan identitas tamu yang masih ditahan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
