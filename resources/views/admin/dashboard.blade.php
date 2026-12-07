@extends('admin.layout.main') 
@section('title', 'Dashboard') 
@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-12">
                <h1 class="h3 mb-1">Selamat datang, {{ Auth::user()->nama }}</h1>
                <p class="text-muted mb-0">Ringkasan aktivitas perpustakaan hari ini.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-3 col-sm-6">
                <div class="info-box">
                    <span class="info-box-icon bg-primary"><i class="fas fa-book"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Koleksi Buku</span>
                        <span class="info-box-number">{{ number_format($statistics['totalBooks']) }}</span>
                        <a href="{{ route('admin.master.buku.index') }}" class="small">Lihat katalog <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="info-box">
                    <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Anggota</span>
                        <span class="info-box-number">{{ number_format($statistics['totalMembers']) }}</span>
                        <a href="{{ route('admin.master.user.index') }}" class="small">Kelola anggota <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="info-box">
                    <span class="info-box-icon bg-warning"><i class="fas fa-book-reader"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Sedang Dipinjam</span>
                        <span class="info-box-number">{{ number_format($statistics['activeLoans']) }}</span>
                        <a href="{{ route('admin.transaksi.pengembalian.index') }}" class="small">Lihat peminjaman <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="info-box">
                    <span class="info-box-icon bg-success"><i class="fas fa-undo"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pengajuan Pengembalian</span>
                        <span class="info-box-number">{{ number_format($statistics['returnRequests']) }}</span>
                        <a href="{{ route('admin.transaksi.pengembalian.index') }}" class="small">Tinjau pengajuan <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection