@extends('Member.Layout.main')

@section('title', $isHistory ? 'Riwayat Pinjam' : 'Sedang Pinjam')
@section('content')
    <main class="container pt-4 pb-5">
        @if ($pinjaman->isEmpty())
            <div class="alert alert-info">
                {{ $isHistory ? 'Tidak ada riwayat peminjaman.' : 'Tidak ada buku yang sedang dipinjam.' }}
                <a href="{{ route('member.index') }}" class="alert-link">Lihat katalog buku</a>.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-striped loan-history-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Pinjam</th>
                            <th>Tgl. Pinjam</th>
                            <th>Batas Pengembalian</th>
                            <th>Lama Pinjam</th>
                            <th>Tgl. Pengembalian</th>
                            <th>Judul Buku</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Gambar</th>
                            <th>Petugas</th>
                            @unless ($isHistory)
                                <th>Aksi</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pinjaman as $detail)
                            <tr>
                                <td>{{ $pinjaman->firstItem() + $loop->index }}</td>
                                <td>{{ $detail->no_pinjam }}</td>
                                <td>{{ $detail->pinjam->tgl_pinjam->format('d/m/Y H:i') }}</td>
                                <td>{{ $detail->tgl_kembali?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>{{ $detail->lama_pinjam }} hari</td>
                                <td>{{ $detail->tgl_pengembalian?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>{{ $detail->buku->judul_buku }}</td>
                                <td>
                                    <span class="badge {{ $detail->status === 'Kembali' ? 'badge-success' : 'badge-info' }}">
                                        {{ $detail->status }}
                                    </span>
                                </td>
                                <td>
                                    <strong>Denda/hari:</strong>
                                    Rp{{ number_format((float) $detail->denda, 0, ',', '.') }}<br>
                                    <strong>Terlambat:</strong>
                                    {{ $detail->hariTerlambat() === null ? '-' : $detail->hariTerlambat().' hari' }}<br>
                                    <strong>Total denda:</strong>
                                    {{ $detail->totalDenda() === null ? '-' : 'Rp'.number_format($detail->totalDenda(), 0, ',', '.') }}<br>
                                    @if ($detail->extended_at)
                                        <span class="badge badge-success mt-1">
                                            <i class="fas fa-history"></i> Diperpanjang {{ $detail->extended_at->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <img src="{{ asset('storage/'.$detail->buku->image) }}"
                                        alt="Sampul {{ $detail->buku->judul_buku }}" class="img-pinjam">
                                </td>
                                <td>
                                    <strong>Pinjam:</strong>
                                    {{ $detail->pinjam->petugas_pinjam?->nama ?? '-' }}<br>
                                    <strong>Kembali:</strong>
                                    {{ $detail->petugas_kembali?->nama ?? '-' }}
                                </td>
                                @unless ($isHistory)
                                    <td>
                                        <div class="d-flex flex-column" style="gap: 6px;">
                                            @if ($detail->return_requested_at)
                                                <span class="badge badge-warning">Menunggu konfirmasi petugas</span>
                                            @else
                                                <form method="POST"
                                                    action="{{ route('member.pinjam.return-request', $detail) }}"
                                                    onsubmit="return confirm('Ajukan pengembalian buku ini? Serahkan bukunya kepada petugas untuk menyelesaikan pengembalian.')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-warning w-100">
                                                        <i class="fas fa-undo"></i> Ajukan Kembali
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($detail->canBeExtended())
                                                <form method="POST"
                                                    action="{{ route('member.pinjam.perpanjang', $detail) }}"
                                                    onsubmit="return confirm('Perpanjang masa peminjaman buku ini?')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-info w-100">
                                                        <i class="fas fa-clock"></i> Perpanjang Pinjam
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $pinjaman->links() }}
        @endif
    </main>

    <style>
        .loan-history-table thead th {
            background-color: #48ad55 !important;
            border-color: #3b9847 !important;
            color: #fff !important;
        }
    </style>
@endsection
