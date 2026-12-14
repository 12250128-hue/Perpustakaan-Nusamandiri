@extends('admin.layout.main')

@section('title', 'Pengembalian Buku')
@section('content')
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
            <h4 class="mb-0 text-dark font-weight-bold">
                <i class="fas fa-undo text-primary mr-1"></i> Sirkulasi Pengembalian Buku
            </h4>
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                @include('admin.partials.export-buttons', [
                    'size' => '',
                    'pdfUrl' => route('admin.transaksi.pengembalian.export', array_merge(['format' => 'pdf'], request()->only(['q', 'member_id']))),
                    'xlsxUrl' => route('admin.transaksi.pengembalian.export', array_merge(['format' => 'xlsx'], request()->only(['q', 'member_id']))),
                    'csvUrl' => route('admin.transaksi.pengembalian.export', array_merge(['format' => 'csv'], request()->only(['q', 'member_id']))),
                ])
                <button type="button" class="btn btn-info shadow-sm" data-toggle="modal" data-target="#scannerReturnModal">
                    <i class="fas fa-qrcode mr-1"></i> Scan QR / Barcode
                </button>
                <a href="{{ route('admin.transaksi.walkin.create') }}" class="btn btn-success shadow-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Peminjaman Langsung (Walk-in)
                </a>
            </div>
        </div>

        {{-- Form Pencarian Cepat / Scanner USB --}}
        <div class="card card-outline card-info shadow-sm mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ route('admin.transaksi.pengembalian.index') }}" class="form-row align-items-center">
                    <input type="hidden" id="memberIdInput" name="member_id" value="{{ $memberId ?? '' }}">
                    <div class="col-md-9 my-1">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                            </div>
                            <input type="text" id="quickSearchInput" name="q" value="{{ $search ?? '' }}"
                                class="form-control" placeholder="Scan barcode buku / kartu anggota / No. Pinjam / nama / NIK/NIM tamu..." autofocus>
                        </div>
                    </div>
                    <div class="col-md-3 my-1 d-flex" style="gap: 4px;">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="fas fa-search mr-1"></i> Cari
                        </button>
                        @if (!empty($search) || !empty($memberId))
                            <a href="{{ route('admin.transaksi.pengembalian.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-outline card-primary">
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Pinjam</th>
                            <th>Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Batas Pengembalian</th>
                            <th>Lama Pinjam</th>
                            <th>Denda/Hari</th>
                            <th>Permintaan Anggota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pinjaman as $detail)
                            <tr>
                                <td>{{ $pinjaman->firstItem() + $loop->index }}</td>
                                <td>{{ $detail->no_pinjam }}</td>
                                <td>
                                    <strong>{{ $detail->pinjam->namaPeminjam() }}</strong>
                                    @if ($detail->pinjam->isTamu())
                                        <div>
                                            <span class="badge badge-secondary">Tamu</span>
                                            @if ($detail->pinjam->isLuarWilayah())
                                                <span class="badge badge-warning">Luar Wilayah</span>
                                            @endif
                                        </div>
                                        @if ($detail->pinjam->labelIdentitas())
                                            <div class="small text-muted">{{ $detail->pinjam->labelIdentitas() }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $detail->buku->judul_buku }}</td>
                                <td>{{ $detail->pinjam->tgl_pinjam->format('d/m/Y H:i') }}</td>
                                <td>
                                    {{ $detail->tgl_kembali?->format('d/m/Y H:i') ?? '-' }}
                                    @if ($detail->extended_at)
                                        <br><span class="badge badge-success"><i class="fas fa-clock"></i> Diperpanjang</span>
                                    @endif
                                </td>
                                <td>{{ $detail->lama_pinjam }} hari</td>
                                <td>Rp{{ number_format((float) $detail->denda, 0, ',', '.') }}</td>
                                <td>
                                    @if ($detail->return_requested_at)
                                        <span class="badge badge-warning">
                                            Diajukan {{ $detail->return_requested_at->format('d/m/Y H:i') }}
                                        </span>
                                    @else
                                        <span class="text-muted">Belum diajukan</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($detail->tgl_kembali?->isPast())
                                        <span class="badge badge-danger">
                                            Terlambat ({{ $detail->hariTerlambat() }} hr)
                                        </span>
                                        @if ($detail->totalDenda() > 0)
                                            <div class="text-danger small font-weight-bold">
                                                Denda: Rp{{ number_format($detail->totalDenda(), 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge badge-info">Sedang dipinjam</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-success btn-sm"
                                        data-toggle="modal" data-target="#modalKembali-{{ $detail->id }}">
                                        <i class="fas fa-undo"></i> Proses Kembali
                                    </button>

                                    <!-- Modal Konfirmasi Pengembalian -->
                                    <div class="modal fade" id="modalKembali-{{ $detail->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <form method="POST" action="{{ route('admin.transaksi.pengembalian.store', $detail) }}">
                                                    @csrf
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title"><i class="fas fa-check-circle"></i> Catat Pengembalian Buku</h5>
                                                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p><strong>Judul:</strong> {{ $detail->buku->judul_buku }}</p>
                                                        <p><strong>Peminjam:</strong> {{ $detail->pinjam->namaPeminjam() }}
                                                            @if ($detail->pinjam->isTamu())
                                                                <span class="badge badge-secondary ml-1">Tamu</span>
                                                            @endif
                                                        </p>
                                                        @if ($detail->pinjam->labelIdentitas())
                                                            <p class="small text-info mb-2">
                                                                <i class="fas fa-id-card mr-1"></i>
                                                                <strong>Identitas Tercatat:</strong> {{ $detail->pinjam->labelIdentitas() }}
                                                            </p>
                                                        @endif
                                                        @if ($detail->totalDenda() > 0)
                                                            <div class="alert alert-warning">
                                                                <strong>Terlambat {{ $detail->hariTerlambat() }} hari!</strong><br>
                                                                Total Denda: <strong>Rp{{ number_format($detail->totalDenda(), 0, ',', '.') }}</strong>
                                                            </div>
                                                        @endif

                                                        <div class="form-group">
                                                            <label>Kondisi Buku Saat Dikembalikan:</label>
                                                            <select name="kondisi_buku" class="form-control" required>
                                                                <option value="baik">Baik / Normal</option>
                                                                <option value="rusak">Rusak (Halaman robek / basah / dsb)</option>
                                                                <option value="hilang">Hilang (Tidak dikembalikan)</option>
                                                            </select>
                                                        </div>

                                                        <div class="form-group">
                                                            <label>Denda Kerusakan / Penggantian Buku (Rp, Opsional):</label>
                                                            <input type="number" name="denda_kerusakan" class="form-control" min="0" step="1000" value="0">
                                                        </div>

                                                        <div class="form-group">
                                                            <label>Catatan Kondisi (Opsional):</label>
                                                            <input type="text" name="catatan_kondisi" class="form-control" placeholder="Contoh: sampul sobek, coretan pensil">
                                                        </div>

                                                        <div class="form-group">
                                                            <label>Status Pembayaran Denda:</label>
                                                            <select name="denda_status" class="form-control">
                                                                <option value="lunas">Lunas (Sudah Dibayar)</option>
                                                                <option value="belum">Belum Lunas</option>
                                                            </select>
                                                        </div>

                                                        @if ($detail->pinjam->isTamu() && $detail->pinjam->labelIdentitas() && ! $detail->pinjam->identitas_dikembalikan_at)
                                                            <div class="form-check mb-2">
                                                                <input class="form-check-input" type="checkbox" name="kembalikan_identitas" value="1" id="kembalikanIdentitas-{{ $detail->id }}" checked>
                                                                <label class="form-check-label font-weight-bold text-success" for="kembalikanIdentitas-{{ $detail->id }}">
                                                                    KTP / Kartu Pelajar jaminan sudah dikembalikan kepada tamu
                                                                </label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-success">
                                                            <i class="fas fa-save"></i> Simpan Pengembalian
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center">Tidak ada buku yang menunggu pengembalian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                {{ $pinjaman->links() }}
            </div>
        </div>
    </div>

    {{-- Modal Scanner Kamera Pengembalian --}}
    <div class="modal fade" id="scannerReturnModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-camera mr-1"></i> Scan QR Code / Barcode Buku atau Kartu</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted small mb-2">Arahkan kamera ke Barcode / QR Code pada buku atau kartu anggota.</p>
                    <div id="return-qr-reader" style="width: 100%; min-height: 250px;"></div>
                    <div id="return-qr-results" class="mt-2 font-weight-bold text-info"></div>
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
        let returnQrScanner = null;

        $('#quickSearchInput').on('input', function () {
            $('#memberIdInput').val('');
        });

        $('#scannerReturnModal').on('shown.bs.modal', function () {
            function onScanSuccess(decodedText) {
                let rawCode = decodedText.trim();
                let qrMemberMatch = rawCode.match(/^(\d+)\|(.+)$/);
                let barcodeMemberMatch = rawCode.match(/^ANG-0*(\d+)$/i);

                let displaySearch = rawCode;
                let detectedMemberId = '';
                let statusLabel = rawCode;

                if (qrMemberMatch) {
                    detectedMemberId = qrMemberMatch[1].trim();
                    displaySearch = qrMemberMatch[2].trim();
                    statusLabel = displaySearch + ' (ID: ' + detectedMemberId + ')';
                } else if (barcodeMemberMatch) {
                    detectedMemberId = barcodeMemberMatch[1];
                    displaySearch = rawCode.toUpperCase();
                    statusLabel = displaySearch;
                }

                $('#return-qr-results').text('Terdeteksi: ' + statusLabel);
                toastr.success('Kode terdeteksi: ' + statusLabel);

                if (returnQrScanner) {
                    returnQrScanner.clear();
                }
                $('#scannerReturnModal').modal('hide');

                // Isi form pencarian dan submit
                $('#memberIdInput').val(detectedMemberId);
                $('#quickSearchInput').val(displaySearch);
                $('#quickSearchInput').closest('form').submit();
            }

            returnQrScanner = new Html5QrcodeScanner("return-qr-reader", { fps: 10, qrbox: 200 });
            returnQrScanner.render(onScanSuccess);
        });

        $('#scannerReturnModal').on('hidden.bs.modal', function () {
            if (returnQrScanner) {
                returnQrScanner.clear();
            }
        });
    </script>
@endpush
