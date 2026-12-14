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
                        @php
                            $defaultTipe = old('tipe_peminjam', $selectedGuestVisit ? 'tamu' : 'member');
                            $defaultBukuTamuId = old('buku_tamu_id', $selectedGuestVisit?->id);
                            $defaultNamaTamu = old('nama_tamu', $selectedGuestVisit?->nama_tamu);
                            $defaultInstitusiTamu = old('institusi_tamu', $selectedGuestVisit?->institusi);
                            $defaultAsalWilayah = old('asal_wilayah', 'dalam_wilayah');
                        @endphp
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

                            {{-- Pilih Tipe Peminjam --}}
                            <div class="form-group">
                                <label class="font-weight-bold d-block">
                                    <i class="fas fa-user-tag text-primary mr-1"></i> Tipe Peminjam <span class="text-danger">*</span>
                                </label>
                                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                                    <label class="btn btn-outline-primary flex-fill {{ $defaultTipe === 'member' ? 'active' : '' }}">
                                        <input type="radio" name="tipe_peminjam" id="walkin_tipe_member" value="member"
                                            {{ $defaultTipe === 'member' ? 'checked' : '' }} autocomplete="off">
                                        Anggota Perpustakaan
                                    </label>
                                    <label class="btn btn-outline-primary flex-fill {{ $defaultTipe === 'tamu' ? 'active' : '' }}">
                                        <input type="radio" name="tipe_peminjam" id="walkin_tipe_tamu" value="tamu"
                                            {{ $defaultTipe === 'tamu' ? 'checked' : '' }} autocomplete="off">
                                        User Tamu / Non-Member
                                    </label>
                                </div>
                            </div>

                            {{-- Pilih Anggota --}}
                            <div class="form-group" id="group_walkin_member">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="user_id" class="mb-0">
                                        <i class="fas fa-user text-primary mr-1"></i> Anggota Peminjam <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#scannerWalkinMemberModal">
                                        <i class="fas fa-qrcode mr-1"></i> Scan Kartu Anggota
                                    </button>
                                </div>
                                <select id="user_id" name="user_id" class="form-control select2" style="width: 100%;">
                                    <option value="">-- Pilih Anggota Perpustakaan --</option>
                                    @foreach ($members as $m)
                                        <option value="{{ $m->id }}" {{ old('user_id') == $m->id ? 'selected' : '' }}>
                                            {{ str_pad($m->id, 5, '0', STR_PAD_LEFT) }} — {{ $m->nama }} ({{ $m->email }}) [Sedang Pinjam: {{ $m->totalSedangPinjam() }} buku]
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Maksimal peminjaman bersamaan untuk tiap anggota adalah <strong>{{ $maksBuku }} buku</strong>.</small>
                            </div>

                            {{-- Form Data User Tamu --}}
                            <div id="group_walkin_tamu" class="border rounded p-3 mb-3" style="display: none;">
                                <div class="form-group">
                                    <label for="buku_tamu_id">
                                        <i class="fas fa-address-book text-info mr-1"></i> Ambil dari Riwayat Buku Tamu (Opsional)
                                    </label>
                                    <select id="buku_tamu_id" name="buku_tamu_id" class="form-control">
                                        <option value="">-- Catat Tamu Baru / Pilih dari Buku Tamu --</option>
                                        @foreach ($guestVisits as $visit)
                                            <option value="{{ $visit->id }}"
                                                data-nama="{{ $visit->nama_tamu }}"
                                                data-institusi="{{ $visit->institusi }}"
                                                {{ (string) $defaultBukuTamuId === (string) $visit->id ? 'selected' : '' }}>
                                                {{ $visit->created_at?->format('d/m/Y H:i') }} WIB — {{ $visit->nama_tamu }} ({{ $visit->institusi ?: 'Umum' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Jika tamu sudah mengisi Buku Tamu, pilih di sini agar log kunjungan dan peminjamannya terhubung.</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="nama_tamu">Nama Lengkap Tamu <span class="text-danger">*</span></label>
                                        <input type="text" id="nama_tamu" name="nama_tamu" class="form-control"
                                            placeholder="Masukkan nama lengkap tamu" value="{{ $defaultNamaTamu }}">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="institusi_tamu">Asal Instansi / Sekolah / Alamat</label>
                                        <input type="text" id="institusi_tamu" name="institusi_tamu" class="form-control"
                                            placeholder="Contoh: SMA 1 / Luar Wilayah Setara Nusa" value="{{ $defaultInstitusiTamu }}">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="asal_wilayah">Asal Wilayah <span class="text-danger">*</span></label>
                                    <select id="asal_wilayah" name="asal_wilayah" class="form-control">
                                        <option value="dalam_wilayah" {{ $defaultAsalWilayah === 'dalam_wilayah' ? 'selected' : '' }}>
                                            Dalam Wilayah Setara Nusa
                                        </option>
                                        <option value="luar_wilayah" {{ $defaultAsalWilayah === 'luar_wilayah' ? 'selected' : '' }}>
                                            Luar Wilayah Setara Nusa
                                        </option>
                                    </select>
                                </div>

                                <div id="identityRequirementNotice" class="alert alert-info py-2 px-3 small mb-3">
                                    <i class="fas fa-id-card mr-1"></i>
                                    <span id="identityRequirementText">
                                        Pencatatan NIK (KTP) atau NIM/NIS (Kartu Pelajar) bersifat opsional untuk durasi pinjam &le; 2 hari atau tamu dalam wilayah, dan <strong>wajib diisi</strong> jika tamu dari <strong>Luar Wilayah Setara Nusa</strong> meminjam <strong>lebih dari 2 hari</strong>.
                                    </span>
                                </div>

                                <div class="row">
                                    <div class="col-md-5 form-group mb-md-0">
                                        <label for="jenis_identitas">
                                            Jenis Identitas <span id="identityRequiredMark1" class="text-danger d-none">*</span>
                                        </label>
                                        <select id="jenis_identitas" name="jenis_identitas" class="form-control">
                                            <option value="">-- Pilih Identitas --</option>
                                            <option value="ktp" {{ old('jenis_identitas') === 'ktp' ? 'selected' : '' }}>KTP (NIK)</option>
                                            <option value="kartu_pelajar" {{ old('jenis_identitas') === 'kartu_pelajar' ? 'selected' : '' }}>Kartu Pelajar / Mahasiswa (NIM/NIS)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-7 form-group mb-0">
                                        <label for="nomor_identitas">
                                            Nomor Identitas (NIK / NIM) <span id="identityRequiredMark2" class="text-danger d-none">*</span>
                                        </label>
                                        <input type="text" id="nomor_identitas" name="nomor_identitas" class="form-control"
                                            placeholder="Masukkan NIK KTP atau NIM/NIS Kartu Pelajar" value="{{ old('nomor_identitas') }}">
                                    </div>
                                </div>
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

        function syncWalkinBorrowerUI() {
            let tipe = $('input[name="tipe_peminjam"]:checked').val() || 'member';
            let isTamu = tipe === 'tamu';

            $('#group_walkin_member').toggle(!isTamu);
            $('#group_walkin_tamu').toggle(isTamu);
            $('#user_id').prop('required', !isTamu);
            $('#nama_tamu').prop('required', isTamu);
            $('#asal_wilayah').prop('required', isTamu);

            let lamaPinjam = parseInt($('#lama_pinjam').val() || '0', 10);
            let asalWilayah = $('#asal_wilayah').val();
            let wajibIdentitas = isTamu && lamaPinjam > 2 && asalWilayah === 'luar_wilayah';

            $('#jenis_identitas').prop('required', wajibIdentitas);
            $('#nomor_identitas').prop('required', wajibIdentitas);
            $('#identityRequiredMark1, #identityRequiredMark2').toggleClass('d-none', !wajibIdentitas);

            if (wajibIdentitas) {
                $('#identityRequirementNotice')
                    .removeClass('alert-info')
                    .addClass('alert-warning');
                $('#identityRequirementText').html(
                    '<strong>Wajib Identitas:</strong> Durasi pinjam <strong>&gt; 2 hari</strong> untuk tamu dari <strong>Luar Wilayah Setara Nusa</strong> wajib mencatat <strong>NIK (KTP)</strong> atau <strong>NIM/NIS (Kartu Pelajar)</strong>.'
                );
            } else {
                $('#identityRequirementNotice')
                    .removeClass('alert-warning')
                    .addClass('alert-info');
                $('#identityRequirementText').html(
                    'Pencatatan NIK (KTP) atau NIM/NIS (Kartu Pelajar) bersifat opsional untuk durasi pinjam &le; 2 hari atau tamu dalam wilayah, dan <strong>wajib diisi</strong> jika tamu dari <strong>Luar Wilayah Setara Nusa</strong> meminjam <strong>lebih dari 2 hari</strong>.'
                );
            }
        }

        $('input[name="tipe_peminjam"]').on('change', syncWalkinBorrowerUI);
        $('#lama_pinjam, #asal_wilayah').on('input change', syncWalkinBorrowerUI);

        $('#buku_tamu_id').on('change', function () {
            let selected = $(this).find('option:selected');
            let nama = selected.data('nama');
            let institusi = selected.data('institusi');

            if (nama) {
                $('#nama_tamu').val(nama);
                if (institusi) {
                    $('#institusi_tamu').val(institusi);
                }
            }
        });

        $(document).ready(function () {
            syncWalkinBorrowerUI();
        });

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
