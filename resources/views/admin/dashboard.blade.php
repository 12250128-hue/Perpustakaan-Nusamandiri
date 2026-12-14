@extends('admin.layout.main')
@section('title', 'Dashboard')
@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-7">
                <h1 class="h3 mb-1">Selamat datang, {{ Auth::user()->nama }}</h1>
                <p class="text-muted mb-0">Ringkasan aktivitas &amp; analitik perpustakaan hari ini.</p>
            </div>
            <div class="col-md-5 text-md-right mt-2 mt-md-0">
                @include('admin.partials.export-buttons', [
                    'pdfUrl' => route('admin.dashboard.export', 'pdf'),
                    'xlsxUrl' => route('admin.dashboard.export', 'xlsx'),
                    'csvUrl' => route('admin.dashboard.export', 'csv'),
                ])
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

        {{-- Sorotan Analitik Kunjungan, Favorit & Tunggakan --}}
        <div class="row mt-2">
            <div class="col-md-4">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ $analytics['busiestDay']['hari'] }}</h3>
                        <p>
                            Hari Paling Banyak Kunjungan
                            ({{ number_format($analytics['busiestDay']['total']) }} kunjungan / {{ $analytics['busiestDay']['persentase'] }}%)
                        </p>
                    </div>
                    <div class="icon"><i class="fas fa-calendar-day"></i></div>
                    <a href="{{ route('admin.transaksi.buku-tamu.index') }}" class="small-box-footer">
                        Lihat Buku Tamu <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-md-4">
                @php($topCategory = $analytics['favoriteCategories'][0] ?? null)
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ $topCategory ? \Illuminate\Support\Str::limit($topCategory['nama_kategori'], 18) : '-' }}</h3>
                        <p>
                            Jenis Buku Terfavorit
                            @if ($topCategory)
                                ({{ $topCategory['total_pinjam'] }}x dipinjam, {{ $topCategory['persentase'] }}%)
                            @endif
                        </p>
                    </div>
                    <div class="icon"><i class="fas fa-star"></i></div>
                    <a href="{{ route('admin.transaksi.laporan.index') }}" class="small-box-footer">
                        Lihat Laporan Peminjaman <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>Rp {{ number_format($analytics['unpaidFinesTotal'], 0, ',', '.') }}</h3>
                        <p>
                            Denda Belum Lunas &bull; {{ $analytics['pendingGuestIdentities'] }} Jaminan Tamu Ditahan
                        </p>
                    </div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                    <a href="{{ route('admin.transaksi.denda.index') }}" class="small-box-footer">
                        Kelola Denda &amp; Jaminan <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Matriks Kunjungan per Kuartal & Distribusi Hari --}}
        <div class="row">
            <div class="col-lg-7">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-chart-line mr-1"></i> Matriks Tingkat Kunjungan per Kuartal ({{ $analytics['tahun'] }})
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="quarterlyVisitsChart" style="height: 220px; max-height: 240px;"></canvas>
                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Kuartal</th>
                                        <th>Periode</th>
                                        <th class="text-right">Anggota</th>
                                        <th class="text-right">Tamu Umum</th>
                                        <th class="text-right">Total Kunjungan</th>
                                        <th class="text-right">Pertumbuhan (QoQ)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($analytics['quarterlyVisits'] as $qRow)
                                        <tr>
                                            <td><strong>{{ $qRow['kuartal'] }}</strong></td>
                                            <td>{{ $qRow['periode'] }}</td>
                                            <td class="text-right">{{ number_format($qRow['member']) }}</td>
                                            <td class="text-right">{{ number_format($qRow['tamu']) }}</td>
                                            <td class="text-right font-weight-bold">{{ number_format($qRow['total']) }}</td>
                                            <td class="text-right">
                                                @if ($qRow['pertumbuhan'] === null)
                                                    <span class="text-muted">-</span>
                                                @elseif ($qRow['pertumbuhan'] > 0)
                                                    <span class="badge badge-success">+{{ $qRow['pertumbuhan'] }}%</span>
                                                @elseif ($qRow['pertumbuhan'] < 0)
                                                    <span class="badge badge-danger">{{ $qRow['pertumbuhan'] }}%</span>
                                                @else
                                                    <span class="badge badge-secondary">0%</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-calendar-alt mr-1"></i> Kunjungan per Hari (Total: {{ number_format($analytics['totalVisits']) }})
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="dailyVisitsChart" style="height: 220px; max-height: 240px;"></canvas>
                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Hari</th>
                                        <th class="text-right">Jumlah</th>
                                        <th class="text-right">Porsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($analytics['visitsByDay'] as $dayRow)
                                        <tr class="{{ $analytics['busiestDay']['total'] > 0 && $dayRow['hari'] === $analytics['busiestDay']['hari'] ? 'font-weight-bold' : '' }}">
                                            <td>
                                                {{ $dayRow['hari'] }}
                                                @if ($analytics['busiestDay']['total'] > 0 && $dayRow['hari'] === $analytics['busiestDay']['hari'])
                                                    <span class="badge badge-info ml-1">Teramai</span>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ number_format($dayRow['total']) }}</td>
                                            <td class="text-right">{{ $dayRow['persentase'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Jenis Buku Terfavorit & Top 5 Buku --}}
        <div class="row">
            <div class="col-lg-7">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-tags mr-1"></i> Jenis / Kategori Buku Terfavorit
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-5 mb-3 mb-md-0">
                                <canvas id="favoriteCategoryChart" style="height: 210px; max-height: 220px;"></canvas>
                            </div>
                            <div class="col-md-7 table-responsive">
                                <table class="table table-bordered table-sm mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Kategori</th>
                                            <th class="text-right">Koleksi</th>
                                            <th class="text-right">Dipinjam</th>
                                            <th class="text-right">Wishlist</th>
                                            <th class="text-right">Porsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($analytics['favoriteCategories'] as $cat)
                                            <tr>
                                                <td><strong>{{ $cat['nama_kategori'] }}</strong></td>
                                                <td class="text-right">{{ number_format($cat['jumlah_buku']) }}</td>
                                                <td class="text-right font-weight-bold">{{ number_format($cat['total_pinjam']) }}</td>
                                                <td class="text-right">{{ number_format($cat['total_wishlist']) }}</td>
                                                <td class="text-right">{{ $cat['persentase'] }}%</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-3">Belum ada kategori buku.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-trophy mr-1"></i> Top 5 Buku Paling Sering Dipinjam
                        </h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Buku</th>
                                    <th>Kategori</th>
                                    <th class="text-right">Dipinjam</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($analytics['topBooks'] as $book)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $book->judul_buku }}</td>
                                        <td><span class="badge badge-info">{{ $book->kategori?->nama_kategori ?? '-' }}</span></td>
                                        <td class="text-right font-weight-bold">{{ number_format($book->pinjam_details_count) }}x</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Belum ada data peminjaman.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/chart.js/Chart.min.js') }}"></script>
    <script>
        (function () {
            const quarterlyData = @json($analytics['quarterlyVisits']);
            const dailyData = @json($analytics['visitsByDay']);
            const categoryData = @json($analytics['favoriteCategories']);

            const qCanvas = document.getElementById('quarterlyVisitsChart');
            if (qCanvas && typeof Chart !== 'undefined') {
                new Chart(qCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: quarterlyData.map(item => item.kuartal + ' (' + item.periode + ')'),
                        datasets: [
                            {
                                label: 'Anggota',
                                backgroundColor: 'rgba(23, 162, 184, 0.85)',
                                data: quarterlyData.map(item => item.member)
                            },
                            {
                                label: 'Tamu Umum',
                                backgroundColor: 'rgba(40, 167, 69, 0.85)',
                                data: quarterlyData.map(item => item.tamu)
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }]
                        }
                    }
                });
            }

            const dCanvas = document.getElementById('dailyVisitsChart');
            if (dCanvas && typeof Chart !== 'undefined') {
                const maxDay = Math.max(...dailyData.map(item => item.total), 0);
                new Chart(dCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: dailyData.map(item => item.hari),
                        datasets: [{
                            label: 'Jumlah Kunjungan',
                            backgroundColor: dailyData.map(item => item.total === maxDay && maxDay > 0 ? 'rgba(255, 193, 7, 0.9)' : 'rgba(0, 123, 255, 0.75)'),
                            data: dailyData.map(item => item.total)
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: { display: false },
                        scales: {
                            yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }]
                        }
                    }
                });
            }

            const cCanvas = document.getElementById('favoriteCategoryChart');
            if (cCanvas && typeof Chart !== 'undefined' && categoryData.length > 0) {
                const palette = ['#28a745', '#17a2b8', '#ffc107', '#007bff', '#dc3545', '#6f42c1', '#20c997'];
                new Chart(cCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: categoryData.map(item => item.nama_kategori),
                        datasets: [{
                            data: categoryData.map(item => item.total_pinjam),
                            backgroundColor: categoryData.map((_, idx) => palette[idx % palette.length])
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: { position: 'bottom' }
                    }
                });
            }
        })();
    </script>
@endpush
