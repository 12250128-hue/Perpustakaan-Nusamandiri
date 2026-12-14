@extends('Member.Layout.main')

@section('title', 'Antrean Reservasi Buku')
@section('content')
    <main class="container pt-4 pb-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-bell mr-1 text-warning"></i> Daftar Antrean Buku</h3>
                <a href="{{ route('member.index') }}" class="btn btn-sm btn-outline-primary">Jelajahi Katalog</a>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Buku</th>
                            <th>Kategori</th>
                            <th>Status Antrean</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reservasi as $item)
                            <tr>
                                <td>{{ $reservasi->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ route('member.detailBuku', $item->buku) }}" class="font-weight-bold">
                                        {{ $item->buku->judul_buku }}
                                    </a>
                                </td>
                                <td>{{ $item->buku->kategori?->nama_kategori ?? '-' }}</td>
                                <td>
                                    @if ($item->status === 'siap_diambil')
                                        <span class="badge badge-success">Tersedia — Silakan Pinjam</span>
                                    @elseif ($item->status === 'menunggu')
                                        <span class="badge badge-warning">Menunggu Pengembalian</span>
                                    @elseif ($item->status === 'selesai')
                                        <span class="badge badge-primary">Selesai</span>
                                    @else
                                        <span class="badge badge-secondary">Dibatalkan</span>
                                    @endif
                                </td>
                                <td>{{ $item->created_at?->format('d/m/Y H:i') }} WIB</td>
                                <td>
                                    @if (in_array($item->status, ['menunggu', 'siap_diambil'], true))
                                        @if ($item->status === 'siap_diambil' && $item->buku->availableStock() > 0)
                                            <form method="POST" action="{{ route('member.keranjang.store', $item->buku) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-success">
                                                    <i class="fas fa-cart-plus"></i> Keranjang
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('member.reservasi.destroy', $item) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger">Batalkan</button>
                                        </form>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada antrean reservasi buku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                {{ $reservasi->links() }}
            </div>
        </div>
    </main>
@endsection
