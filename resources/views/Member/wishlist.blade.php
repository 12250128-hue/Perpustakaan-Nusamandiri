@extends('Member.Layout.main')

@section('title', 'Buku Favorit / Wishlist')
@section('content')
    <main class="container pt-4 pb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="font-weight-bold text-dark mb-1"><i class="fas fa-heart text-danger mr-2"></i>Buku Favorit Saya</h3>
                <p class="text-muted mb-0">Daftar buku yang Anda simpan untuk dibaca atau dipinjam nanti.</p>
            </div>
            <a href="{{ route('member.index') }}" class="btn btn-outline-primary">
                <i class="fas fa-book-open mr-1"></i> Jelajahi Katalog
            </a>
        </div>

        @if ($wishlists->isEmpty())
            <div class="card shadow-sm border-0 py-5 text-center">
                <div class="card-body">
                    <i class="far fa-heart fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Wishlist Anda Masih Kosong</h5>
                    <p class="text-muted">Jelajahi koleksi buku dan klik ikon hati <i class="fas fa-heart text-danger"></i> untuk menyimpannya di sini.</p>
                    <a href="{{ route('member.index') }}" class="btn btn-primary mt-2">
                        <i class="fas fa-search mr-1"></i> Cari Buku Sekarang
                    </a>
                </div>
            </div>
        @else
            <div class="row">
                @foreach ($wishlists as $item)
                    @php($b = $item->buku)
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4 d-flex align-items-stretch">
                        <div class="card w-100 shadow-sm border-0 position-relative">
                            {{-- Tombol Hapus Favorit --}}
                            <form method="POST" action="{{ route('member.wishlist.toggle', $b) }}"
                                class="position-absolute" style="top: 8px; right: 8px; z-index: 10;">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-light rounded-circle shadow-sm text-danger"
                                    title="Hapus dari favorit" onclick="return confirm('Hapus buku ini dari favorit?')">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </form>

                            <div class="card-header bg-transparent border-0 d-flex justify-content-center pt-3">
                                <img src="{{ asset('storage/' . ($b->image ?: 'cover-buku/book-default-cover.jpg')) }}"
                                    class="catalog-book-cover" alt="Sampul {{ $b->judul_buku }}">
                            </div>

                            <div class="card-body text-center pb-1">
                                <h6 class="font-weight-bold text-dark mb-1 text-truncate" title="{{ $b->judul_buku }}">{{ $b->judul_buku }}</h6>
                                <span class="badge badge-info mb-2">{{ $b->kategori?->nama_kategori ?? 'Umum' }}</span>
                                <p class="text-muted small mb-1">{{ $b->pengarang }}</p>
                                <p class="text-secondary small mb-0">{{ $b->tahun_terbit }}</p>
                            </div>

                            <div class="card-footer bg-transparent border-0 pt-0 pb-3">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('member.detailBuku', $b) }}" class="btn btn-sm btn-outline-primary flex-grow-1 mr-1">
                                        Detail
                                    </a>
                                    @if ($b->availableStock() > 0)
                                        <form method="POST" action="{{ route('member.keranjang.store', $b) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="jumlah" value="1">
                                            <button type="submit" class="btn btn-sm btn-success" title="Pinjam sekarang">
                                                <i class="fas fa-cart-plus"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            {{ $wishlists->links() }}
        @endif
    </main>
@endsection
