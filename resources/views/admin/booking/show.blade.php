@extends('admin.layout.main')

@section('title', 'Detail Booking')
@section('content')
    <div class="container-fluid">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($booking->batas_ambil->isPast())
            <div class="alert alert-danger" role="alert">
                Booking ini telah melewati batas waktu pengambilan dan tidak dapat diproses sebagai peminjaman.
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <strong>ID Booking</strong>
                        <div>{{ $booking->id_booking }}</div>
                    </div>
                    <div class="col-md-3">
                        <strong>Tanggal Booking</strong>
                        <div>{{ $booking->tgl_booking->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="col-md-3">
                        <strong>Batas Ambil</strong>
                        <div>{{ $booking->batas_ambil->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="col-md-3">
                        <strong>Anggota</strong>
                        <div>{{ $booking->anggota->nama }}</div>
                    </div>
                </div>

                @unless ($booking->batas_ambil->isPast())
                    <form action="{{ route('admin.transaksi.peminjaman.store', $booking) }}" method="POST">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" data-enhanced-table>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul Buku</th>
                                        <th>Kategori</th>
                                        <th>Pengarang</th>
                                        <th>Lama Pinjam (hari)</th>
                                        <th>Denda/Buku/Hari</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($booking->booking_detail as $detail)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $detail->buku->judul_buku }}</td>
                                            <td>{{ $detail->buku->kategori?->nama_kategori ?? 'Belum dipilih' }}</td>
                                            <td>{{ $detail->buku->pengarang }}</td>
                                            <td>{{ $detail->lama_pinjam }} hari</td>
                                            <td>
                                                <input type="number" name="denda[{{ $detail->id }}]"
                                                    class="form-control" min="0" step="0.01" required
                                                    value="{{ old('denda.'.$detail->id) }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <a href="{{ route('admin.transaksi.booking.index') }}" class="btn btn-outline-secondary">
                            Kembali
                        </a>
                        <button type="submit" class="btn btn-success">
                            Proses Pinjam
                        </button>
                    </form>
                @else
                    <a href="{{ route('admin.transaksi.booking.index') }}" class="btn btn-outline-secondary">
                        Kembali
                    </a>
                @endunless
            </div>
        </div>
    </div>
@endsection
