@extends('Member.Layout.main')

@section('title', 'Baca E-Book — ' . $buku->judul_buku)
@section('content')
    <main class="container pt-3 pb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <a href="{{ route('member.detailBuku', $buku) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Detail Buku
            </a>
            <div>
                <strong>{{ $buku->judul_buku }}</strong>
                <span class="text-muted small ml-1">({{ $buku->pengarang }})</span>
            </div>
            <a href="{{ asset('storage/' . $buku->file_ebook) }}" download class="btn btn-sm btn-outline-info">
                <i class="fas fa-download mr-1"></i> Unduh PDF
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <iframe
                    src="{{ asset('storage/' . $buku->file_ebook) }}#toolbar=1"
                    title="E-Book {{ $buku->judul_buku }}"
                    style="width: 100%; height: 78vh; border: 0;"
                ></iframe>
            </div>
        </div>
    </main>
@endsection
