@extends('admin.layout.main')

@section('title', 'Peminjaman Langsung (Walk-in)')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-8 col-md-10 mx-auto">
                <div class="card card-outline card-success shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-hand-holding mr-1"></i> Form Peminjaman Langsung di Tempat
                        </h3>
                    </div>

                    <form method="POST" action="{{ route('admin.transaksi.walkin.store') }}">
                        @csrf
                        <div class="card-body">
                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Pilih Anggota --}}
                            <div class="form-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="user_id" class="mb-0">
                                        <i class="fas fa-user text-primary mr-1"></i> Anggota Peminjam <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#scannerWalkinMemberModal">
                                        <i class="fas fa-qrcode mr-1"></i> Scan Kartu Anggota
                                    </button>
                                </div>
                                <select id="user_id" name="user_id" class="form-control select2" required style="width: 100%;">
                                    <option value="">-- Pilih Anggota Perpustakaan --</option>
                                    @foreach ($members as $m)
                                        <option value="{{ $m->id }}" {{ old('user_id') == $m->id ? 'selected' : '' }}>
                                            {{ str_pad($m->id, 5, '0', STR_PAD_LEFT) }} — {{ $m->nama }} ({{ $m->email }}) [Sedang Pinjam: {{ $m->totalSedangPinjam() }} buku]
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Maksimal peminjaman bersamaan untuk tiap anggota adalah <strong>{{ $maksBuku }} buku</strong>.</small>
                            </div>

                            {{-- Pilih Buku --}}
                            <div class="form-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="buku_ids" class="mb-0">
                                        <i class="fas fa-book text-success mr-1"></i> Buku yang Dipinjam <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" class="btn btn-xs btn-outline-success" data-toggle="modal" data-target="#scannerWalkinBookModal">
                                        <i class="fas fa-barcode mr-1"></i> Scan Barcode / QR Buku
                                    </button>
                                </div>
                                <select id="buku_ids" name="buku_ids[]" class="form-control select2" multiple="multiple" data-placeholder="Pilih 1 atau lebih buku..." required style="width: 100%;">
                                    @foreach ($books as $b)
                                        <option value="{{ $b->id }}" data-isbn="{{ $b->isbn }}" data-code="BUKU-{{ $b->id }}" {{ (is_array(old('buku_ids')) && in_array($b->id, old('buku_ids'))) ? 'selected' : '' }}>
                                            {{ $b->judul_buku }} (Stok: {{ $b->availableStock() }}) — {{ $b->pengarang }} [ISBN: {{ $b->isbn ?: '-' }}]
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Tahan CTRL atau ketik untuk memilih beberapa buku sekaligus.</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="lama_pinjam"><i class="fas fa-calendar-alt text-warning mr-1"></i> Lama Pinjam (Hari)</label>
                                    <input type="number" id="lama_pinjam" name="lama_pinjam" class="form-control"
                                        value="{{ old('lama_pinjam', $durasiDefault) }}" min="1" max="30" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="denda"><i class="fas fa-money-bill-wave text-danger mr-1"></i> Tarif Denda Keterlambatan (Rp/hari)</label>
                                    <input type="number" id="denda" name="denda" class="form-control"
                                        value="{{ old('denda', $dendaDefault) }}" min="0" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer d-flex justify-content-between">
                            <a href="{{ route('admin.transaksi.pengembalian.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check-circle mr-1"></i> Simpan Peminjaman Langsung
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Scan Kartu Anggota --}}
    <div class="modal fade" id="scannerWalkinMemberModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-qrcode mr-1"></i> Scan QR Code Kartu Anggota</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted small">Arahkan kamera ke QR Code pada Kartu Anggota.</p>
                    <div id="walkin-member-qr-reader" style="width: 100%; min-height: 250px;"></div>
                    <div id="walkin-member-qr-results" class="mt-2 font-weight-bold text-info"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Scan Barcode/QR Buku --}}
    <div class="modal fade" id="scannerWalkinBookModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-barcode mr-1"></i> Scan Barcode / QR Label Buku</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted small">Arahkan kamera ke Barcode ISBN atau QR Code pada stiker label buku.</p>
                    <div id="walkin-book-qr-reader" style="width: 100%; min-height: 250px;"></div>
                    <div id="walkin-book-qr-results" class="mt-2 font-weight-bold text-success"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        let walkinMemberScanner = null;
        let walkinBookScanner = null;

        // Scanner Kartu Anggota
        $('#scannerWalkinMemberModal').on('shown.bs.modal', function () {
            function onMemberScanSuccess(decodedText) {
                let memberId = decodedText.split('|')[0].trim();
                $('#walkin-member-qr-results').text('Terdeteksi: ' + decodedText);

                $('#user_id').val(memberId).trigger('change');
                toastr.success('Anggota berhasil dipilih: ' + decodedText);

                if (walkinMemberScanner) {
                    walkinMemberScanner.clear();
                }
                $('#scannerWalkinMemberModal').modal('hide');
            }

            walkinMemberScanner = new Html5QrcodeScanner("walkin-member-qr-reader", { fps: 10, qrbox: 200 });
            walkinMemberScanner.render(onMemberScanSuccess);
        });

        $('#scannerWalkinMemberModal').on('hidden.bs.modal', function () {
            if (walkinMemberScanner) {
                walkinMemberScanner.clear();
            }
        });

        // Scanner Barcode / QR Buku
        $('#scannerWalkinBookModal').on('shown.bs.modal', function () {
            function onBookScanSuccess(decodedText) {
                let code = decodedText.trim();
                $('#walkin-book-qr-results').text('Terdeteksi: ' + code);

                // Cari option buku berdasarkan ID, code BUKU-ID, atau ISBN
                let matchedValue = null;
                $('#buku_ids option').each(function () {
                    let optVal = $(this).val();
                    let optIsbn = $(this).data('isbn');
                    let optCode = $(this).data('code');

                    if (code === optVal || code === optCode || (optIsbn && code === optIsbn.toString())) {
                        matchedValue = optVal;
                        return false;
                    }
                });

                if (matchedValue) {
                    let currentVals = $('#buku_ids').val() || [];
                    if (!currentVals.includes(matchedValue)) {
                        currentVals.push(matchedValue);
                        $('#buku_ids').val(currentVals).trigger('change');
                        toastr.success('Buku berhasil ditambahkan ke daftar pinjam!');
                    } else {
                        toastr.info('Buku ini sudah ada di dalam daftar pinjam.');
                    }
                } else {
                    toastr.warning('Buku dengan kode "' + code + '" tidak ditemukan atau stok sedang habis.');
                }

                if (walkinBookScanner) {
                    walkinBookScanner.clear();
                }
                $('#scannerWalkinBookModal').modal('hide');
            }

            walkinBookScanner = new Html5QrcodeScanner("walkin-book-qr-reader", { fps: 10, qrbox: 200 });
            walkinBookScanner.render(onBookScanSuccess);
        });

        $('#scannerWalkinBookModal').on('hidden.bs.modal', function () {
            if (walkinBookScanner) {
                walkinBookScanner.clear();
            }
        });
    </script>
@endpush
