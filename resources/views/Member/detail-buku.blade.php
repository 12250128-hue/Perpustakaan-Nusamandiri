@extends('Member.Layout.main')

@section('title', 'Detail Buku — ' . $buku->judul_buku)
@section('content')
    <main class="container pt-4 pb-5">
        <a href="{{ route('member.index') }}" class="btn btn-outline-secondary mb-3">
            <i class="fas fa-arrow-left"></i> Kembali ke Katalog
        </a>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 d-flex justify-content-center align-items-start mb-4 mb-md-0">
                        <img
                            src="{{ asset('storage/' . ($buku->image ?: 'cover-buku/book-default-cover.jpg')) }}"
                            class="detail-book-cover img-fluid rounded shadow-sm"
                            alt="Sampul {{ $buku->judul_buku }}"
                            style="max-height: 380px; object-fit: cover;"
                        >
                    </div>

                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h2 class="font-weight-bold text-dark mb-1">{{ $buku->judul_buku }}</h2>
                                <div class="d-flex align-items-center mb-3">
                                    <span class="badge badge-info mr-2">
                                        {{ $buku->kategori?->nama_kategori ?? 'Belum dikategorikan' }}
                                    </span>
                                    <div class="text-warning small mr-2">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="fas fa-star{{ $i <= round($buku->averageRating()) ? '' : '-half-alt text-muted' }}"></i>
                                        @endfor
                                    </div>
                                    <span class="font-weight-bold mr-1">{{ $buku->averageRating() }}</span>
                                    <span class="text-muted small">({{ $buku->totalReviews() }} ulasan)</span>
                                </div>
                            </div>

                            @auth
                                @if (Auth::user()->role_id === 2)
                                    <form method="POST" action="{{ route('member.wishlist.toggle', $buku) }}">
                                        @csrf
                                        <button type="submit" class="btn {{ $isWishlisted ? 'btn-danger' : 'btn-outline-danger' }} shadow-sm">
                                            <i class="{{ $isWishlisted ? 'fas' : 'far' }} fa-heart mr-1"></i>
                                            {{ $isWishlisted ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist' }}
                                        </button>
                                    </form>
                                @endif
                            @endauth
                        </div>

                        <dl class="row mb-4">
                            <dt class="col-sm-4 text-muted">Pengarang</dt>
                            <dd class="col-sm-8 font-weight-bold">{{ $buku->pengarang ?: '-' }}</dd>

                            <dt class="col-sm-4 text-muted">Penerbit</dt>
                            <dd class="col-sm-8 font-weight-bold">{{ $buku->penerbit ?: '-' }}</dd>

                            <dt class="col-sm-4 text-muted">Tahun Terbit</dt>
                            <dd class="col-sm-8">{{ $buku->tahun_terbit ?: '-' }}</dd>

                            <dt class="col-sm-4 text-muted">ISBN</dt>
                            <dd class="col-sm-8">{{ $buku->isbn ?: '-' }}</dd>

                            <dt class="col-sm-4 text-muted">Stok Tersedia</dt>
                            <dd class="col-sm-8">
                                @if ($buku->availableStock() > 0)
                                    <span class="badge badge-success px-2 py-1">Tersedia ({{ $buku->availableStock() }} eksemplar)</span>
                                @else
                                    <span class="badge badge-danger px-2 py-1">Stok Habis / Sedang Dipinjam</span>
                                @endif
                            </dd>
                        </dl>

                        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                            @if ($buku->availableStock() > 0)
                                <form method="POST" action="{{ route('member.keranjang.store', $buku) }}" class="d-inline mb-0">
                                    @csrf
                                    <input type="hidden" name="jumlah" value="1">
                                    <button type="submit" class="btn btn-success btn-lg shadow-sm">
                                        <i class="fas fa-cart-plus mr-1"></i> Tambahkan ke Keranjang Pinjam
                                    </button>
                                </form>
                            @elseif (Auth::check() && Auth::user()->role_id === 2)
                                @if (! empty($userReservation))
                                    <a href="{{ route('member.reservasi.index') }}" class="btn btn-warning btn-lg shadow-sm">
                                        <i class="fas fa-clock mr-1"></i> Sudah Dalam Antrean ({{ ucfirst(str_replace('_', ' ', $userReservation->status)) }})
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('member.reservasi.store', $buku) }}" class="d-inline mb-0">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-lg shadow-sm">
                                            <i class="fas fa-bell mr-1"></i> Antre / Reservasi Buku
                                        </button>
                                    </form>
                                @endif
                            @endif

                            @if ($buku->file_ebook)
                                <a href="{{ route('member.ebook', $buku) }}" class="btn btn-info btn-lg shadow-sm">
                                    <i class="fas fa-book-reader mr-1"></i> Baca E-Book Digital (PDF)
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bagian Ulasan & Rating --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h4 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-comments text-primary mr-2"></i>Ulasan & Penilaian Pembaca ({{ $buku->totalReviews() }})
                </h4>
            </div>
            <div class="card-body">
                @auth
                    @if (Auth::user()->role_id === 2)
                        @if ($canReview)
                            <div class="card bg-light border-0 mb-4">
                                <div class="card-body">
                                    <h5 class="font-weight-bold mb-3">
                                        <i class="fas fa-pencil-alt text-success mr-1"></i>
                                        {{ $userReview ? 'Ubah Ulasan Anda' : 'Tulis Ulasan & Berikan Rating' }}
                                    </h5>
                                    <form method="POST" action="{{ route('member.ulasan.store', $buku) }}">
                                        @csrf
                                        <div class="form-group">
                                            <label class="font-weight-bold">Beri Bintang:</label>
                                            <div class="d-flex align-items-center">
                                                <select name="rating" class="form-control col-md-3" required>
                                                    <option value="5" {{ old('rating', $userReview?->rating) == 5 ? 'selected' : '' }}>⭐⭐⭐⭐⭐ (5 - Sangat Bagus)</option>
                                                    <option value="4" {{ old('rating', $userReview?->rating) == 4 ? 'selected' : '' }}>⭐⭐⭐⭐ (4 - Bagus)</option>
                                                    <option value="3" {{ old('rating', $userReview?->rating) == 3 ? 'selected' : '' }}>⭐⭐⭐ (3 - Cukup)</option>
                                                    <option value="2" {{ old('rating', $userReview?->rating) == 2 ? 'selected' : '' }}>⭐⭐ (2 - Kurang)</option>
                                                    <option value="1" {{ old('rating', $userReview?->rating) == 1 ? 'selected' : '' }}>⭐ (1 - Buruk)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label class="font-weight-bold">Komentar / Pengalaman Membaca:</label>
                                            <textarea name="komentar" rows="3" class="form-control"
                                                placeholder="Ceritakan pandangan Anda tentang isi buku ini...">{{ old('komentar', $userReview?->komentar) }}</textarea>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane mr-1"></i> Simpan Ulasan
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info py-2 mb-4">
                                <i class="fas fa-info-circle mr-1"></i>
                                Anda dapat memberikan rating & ulasan setelah meminjam dan menyelesaikan pengembalian buku ini.
                            </div>
                        @endif
                    @endif
                @endauth

                {{-- Daftar Ulasan --}}
                @forelse ($buku->ulasan as $review)
                    <div class="media mb-3 pb-3 border-bottom">
                        <img src="{{ asset('storage/' . ($review->user->image ?: 'profil-pic/default.jpg')) }}"
                            class="mr-3 rounded-circle shadow-sm" alt="Foto {{ $review->user->nama }}"
                            style="width: 48px; height: 48px; object-fit: cover;">
                        <div class="media-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mt-0 font-weight-bold mb-1">{{ $review->user->nama }}</h6>
                                <span class="text-muted small">{{ $review->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-warning small mb-1">
                                @for ($s = 1; $s <= 5; $s++)
                                    <i class="fas fa-star{{ $s <= $review->rating ? '' : ' text-muted' }}"></i>
                                @endfor
                                <span class="badge badge-secondary ml-1">{{ $review->rating }}/5</span>
                            </div>
                            @if ($review->komentar)
                                <p class="text-secondary mb-0">{{ $review->komentar }}</p>
                            @endif

                            @if (Auth::id() === $review->user_id)
                                <form method="POST" action="{{ route('member.ulasan.destroy', $review) }}"
                                    class="d-inline" onsubmit="return confirm('Hapus ulasan Anda?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link text-danger p-0 small mt-1">
                                        <i class="fas fa-trash-alt"></i> Hapus ulasan saya
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted text-center py-3 mb-0">Belum ada ulasan untuk buku ini. Jadilah pembaca pertama yang mengulas!</p>
                @endforelse
            </div>
        </div>
    </main>
@endsection
