@extends('Member.Layout.main')

@section('title', 'Data Keranjang')
@section('content')
    <main class="container pt-4 pb-5">
        @if ($hasUnavailableBooks)
            <div class="alert alert-danger" role="alert">
                Ada buku yang stoknya kosong. Hapus buku tersebut sebelum menyelesaikan booking.
            </div>
        @endif

        <div class="form-group">
            <a href="{{ route('member.index') }}" class="btn btn-outline-primary">Lanjutkan Booking</a>
            <form id="checkout-form" action="{{ route('member.keranjang.checkout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-success" @disabled($hasUnavailableBooks)>
                    Selesai Booking
                </button>
            </form>
        </div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped mb-0" data-enhanced-table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Buku</th>
                            <th>Kategori</th>
                            <th>Pengarang</th>
                            <th>Penerbit</th>
                            <th>Tahun Terbit</th>
                            <th>Stok</th>
                            <th>Lama Pinjam</th>
                            <th>Gambar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr @class(['bg-danger' => $item->buku->stok < 1])>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->buku->judul_buku }}</td>
                                <td>{{ $item->buku->kategori?->nama_kategori ?? 'Belum dikategorikan' }}</td>
                                <td>{{ $item->buku->pengarang }}</td>
                                <td>{{ $item->buku->penerbit }}</td>
                                <td>{{ $item->buku->tahun_terbit }}</td>
                                <td>{{ $item->buku->stok }}</td>
                                <td>
                                    <label class="sr-only" for="loan-duration-{{ $item->id }}">
                                        Lama pinjam {{ $item->buku->judul_buku }}
                                    </label>
                                    <select id="loan-duration-{{ $item->id }}" name="lama[{{ $item->id }}]"
                                        form="checkout-form" class="form-control" data-loan-duration="{{ $item->id }}" required>
                                        <option value="" @selected(old('lama.'.$item->id, '') === '') disabled>
                                            Pilih lama pinjam
                                        </option>
                                        <option value="7" @selected(old('lama.'.$item->id, '7') === '7')>
                                            1 minggu (7 hari)
                                        </option>
                                        <option value="14" @selected(old('lama.'.$item->id) === '14')>
                                            2 minggu (14 hari)
                                        </option>
                                        <option value="custom" @selected(old('lama.'.$item->id) === 'custom')>
                                            Durasi khusus
                                        </option>
                                    </select>
                                    <input type="number" name="lama_khusus[{{ $item->id }}]"
                                        form="checkout-form" class="form-control mt-2" min="1" max="30" step="1"
                                        value="{{ old('lama_khusus.'.$item->id) }}"
                                        placeholder="1–30 hari" data-custom-duration="{{ $item->id }}">
                                    <small class="form-text text-muted">
                                        Maksimal 30 hari.
                                    </small>
                                </td>
                                <td class="text-center">
                                    <img
                                        src="{{ asset('storage/' . $item->buku->image) }}"
                                        alt="Sampul {{ $item->buku->judul_buku }}"
                                        class="catalog-book-cover"
                                    >
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('member.keranjang.destroy', $item->buku) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" aria-label="Hapus {{ $item->buku->judul_buku }}">
                                            <i class="fas fa-trash-alt"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        document.querySelectorAll('[data-loan-duration]').forEach(function (select) {
            const customInput = document.querySelector(
                '[data-custom-duration="' + select.dataset.loanDuration + '"]'
            );

            function updateCustomDuration() {
                const isCustom = select.value === 'custom';
                customInput.required = isCustom;
                customInput.disabled = !isCustom;
            }

            select.addEventListener('change', updateCustomDuration);
            updateCustomDuration();
        });
    </script>
@endsection
