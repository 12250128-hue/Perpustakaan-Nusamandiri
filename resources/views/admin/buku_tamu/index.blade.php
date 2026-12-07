@extends('admin.layout.main')

@section('title', 'Buku Tamu & Presensi Pengunjung')
@section('content')
    <div class="container-fluid">
        {{-- Ringkasan Statistik --}}
        <div class="row">
            <div class="col-md-4 col-sm-6 col-12">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info"><i class="fas fa-user-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pengunjung Hari Ini</span>
                        <span class="info-box-number text-lg">{{ $stats['hariIni'] }} orang</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-12">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success"><i class="fas fa-calendar-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pengunjung Bulan Ini</span>
                        <span class="info-box-number text-lg">{{ $stats['bulanIni'] }} orang</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-12">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Seluruh Kunjungan</span>
                        <span class="info-box-number text-lg">{{ $stats['total'] }} orang</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Form Presensi Tamu --}}
            <div class="col-lg-4 mb-4">
                <div class="card card-outline card-success shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-edit mr-1"></i> Catat Kunjungan
                        </h3>
                        <button type="button" class="btn btn-sm btn-outline-success" data-toggle="modal" data-target="#scannerModal">
                            <i class="fas fa-qrcode mr-1"></i> Scan Kartu
                        </button>
                    </div>
                    <form method="POST" action="{{ route('admin.transaksi.buku-tamu.store') }}">
                        @csrf
                        <div class="card-body">
                            <div class="form-group">
                                <label class="font-weight-bold">Tipe Pengunjung:</label>
                                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                                    <label class="btn btn-outline-primary active flex-fill">
                                        <input type="radio" name="tipe_tamu" id="tipe_member" value="member" checked autocomplete="off"> Anggota Perpustakaan
                                    </label>
                                    <label class="btn btn-outline-primary flex-fill">
                                        <input type="radio" name="tipe_tamu" id="tipe_umum" value="umum" autocomplete="off"> Umum / Tamu Luar
                                    </label>
                                </div>
                            </div>

                            {{-- Pilih Anggota --}}
                            <div class="form-group" id="group_member">
                                <label for="user_id">Pilih Anggota Perpustakaan:</label>
                                <select id="user_id" name="user_id" class="form-control select2" style="width: 100%;">
                                    <option value="">-- Pilih Anggota --</option>
                                    @foreach ($members as $m)
                                        <option value="{{ $m->id }}" {{ old('user_id') == $m->id ? 'selected' : '' }}>
                                            {{ str_pad($m->id, 5, '0', STR_PAD_LEFT) }} — {{ $m->nama }} ({{ $m->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Input Tamu Umum --}}
                            <div id="group_umum" style="display: none;">
                                <div class="form-group">
                                    <label for="nama_tamu">Nama Pengunjung:</label>
                                    <input type="text" id="nama_tamu" name="nama_tamu" class="form-control"
                                        placeholder="Nama lengkap pengunjung" value="{{ old('nama_tamu') }}">
                                </div>
                                <div class="form-group">
                                    <label for="institusi">Asal Instansi / Fakultas / Jurusan:</label>
                                    <input type="text" id="institusi" name="institusi" class="form-control"
                                        placeholder="Contoh: FT UNM, Umum, dsb." value="{{ old('institusi') }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="keperluan">Keperluan:</label>
                                <select id="keperluan" name="keperluan" class="form-control" required>
                                    <option value="Membaca & Meminjam Buku">Membaca & Meminjam Buku</option>
                                    <option value="Tugas Akhir / Skripsi / Penelitian">Tugas Akhir / Skripsi / Penelitian</option>
                                    <option value="Belajar Mandiri / Diskusi">Belajar Mandiri / Diskusi</option>
                                    <option value="Kunjungan & Studi Banding">Kunjungan & Studi Banding</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-check-circle mr-1"></i> Catat Presensi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Tabel Riwayat Kunjungan --}}
            <div class="col-lg-8">
                <div class="card card-outline card-primary shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-list mr-1"></i> Riwayat Kunjungan
                        </h3>
                        <form method="GET" action="{{ route('admin.transaksi.buku-tamu.index') }}" class="form-inline">
                            <label class="mr-2 text-muted small">Filter Tanggal:</label>
                            <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                            @if ($tanggal !== now()->format('Y-m-d'))
                                <a href="{{ route('admin.transaksi.buku-tamu.index') }}" class="btn btn-sm btn-outline-secondary" title="Kembali ke Hari Ini">
                                    Hari Ini
                                </a>
                            @endif
                        </form>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-bordered table-striped table-sm mb-0">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>No</th>
                                    <th>Jam</th>
                                    <th>Nama Pengunjung</th>
                                    <th>Status / Institusi</th>
                                    <th>Keperluan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kunjungan as $visit)
                                    <tr>
                                        <td>{{ $kunjungan->firstItem() + $loop->index }}</td>
                                        <td>{{ $visit->created_at->format('H:i') }} WITA</td>
                                        <td>
                                            @if ($visit->user)
                                                <i class="fas fa-id-badge text-success mr-1"></i>
                                                <strong>{{ $visit->user->nama }}</strong>
                                            @else
                                                <i class="fas fa-user text-muted mr-1"></i>
                                                {{ $visit->nama_tamu }}
                                            @endif
                                        </td>
                                        <td>
                                            @if ($visit->user)
                                                <span class="badge badge-info">Anggota Perpustakaan</span>
                                            @else
                                                <span class="badge badge-secondary">{{ $visit->institusi ?: 'Tamu Umum' }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $visit->keperluan }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Belum ada presensi kunjungan pada tanggal ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        {{ $kunjungan->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Scan QR Code Kartu Anggota --}}
    <div class="modal fade" id="scannerModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-camera mr-1"></i> Scan QR Code Kartu Anggota</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted small">Arahkan kamera ke QR Code pada Kartu Anggota Perpustakaan.</p>
                    <div id="qr-reader" style="width: 100%; min-height: 250px;"></div>
                    <div id="qr-reader-results" class="mt-2 font-weight-bold text-success"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- html5-qrcode scanner via CDN --}}
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        $('input[name="tipe_tamu"]').on('change', function () {
            if ($(this).val() === 'member') {
                $('#group_member').show();
                $('#group_umum').hide();
            } else {
                $('#group_member').hide();
                $('#group_umum').show();
            }
        });

        let html5QrcodeScanner = null;

        $('#scannerModal').on('shown.bs.modal', function () {
            function onScanSuccess(decodedText) {
                // QR Code berisi: "ID|NAMA"
                let parts = decodedText.split('|');
                let memberId = parts[0].trim();

                $('#qr-reader-results').text('Terdeteksi: ' + decodedText);

                // Auto select di dropdown
                $('#tipe_member').prop('checked', true).trigger('change');
                $('#user_id').val(memberId).trigger('change');

                toastr.success('Kartu anggota berhasil di-scan: ' + decodedText);

                if (html5QrcodeScanner) {
                    html5QrcodeScanner.clear();
                }
                $('#scannerModal').modal('hide');
            }

            html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", { fps: 10, qrbox: 200 });
            html5QrcodeScanner.render(onScanSuccess);
        });

        $('#scannerModal').on('hidden.bs.modal', function () {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear();
            }
        });
    </script>
@endpush
