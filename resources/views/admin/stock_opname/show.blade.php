@extends('admin.layout.main')

@section('title', 'Detail Stock Opname — ' . $stockOpname->kode_opname)
@section('content')
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <div>
                <a href="{{ route('admin.master.stock-opname.index') }}" class="btn btn-sm btn-outline-secondary mr-2">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                <span class="badge {{ $stockOpname->status === 'selesai' ? 'badge-success' : 'badge-warning' }} px-2 py-1">
                    Status: {{ strtoupper($stockOpname->status) }}
                </span>
            </div>

            @if ($stockOpname->status === 'draft')
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#scannerOpnameModal">
                        <i class="fas fa-qrcode mr-1"></i> Scan QR / Barcode Buku (+1 Fisik)
                    </button>
                    <form method="POST" action="{{ route('admin.master.stock-opname.complete', $stockOpname) }}" class="d-inline mb-0"
                        onsubmit="return confirm('Selesaikan sesi Stock Opname ini?')">
                        @csrf
                        <input type="hidden" name="sync_stok" value="1">
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="fas fa-check-double mr-1"></i> Selesaikan &amp; Sinkronkan Stok
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped table-sm mb-0" id="opnameTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Buku</th>
                            <th>ISBN</th>
                            <th class="text-right">Stok Sistem</th>
                            <th style="width: 120px;">Stok Fisik</th>
                            <th class="text-right">Selisih</th>
                            <th>Catatan</th>
                            @if ($stockOpname->status === 'draft')
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stockOpname->items as $item)
                            @php($bookCode = $item->buku?->isbn ?: 'BK-' . str_pad((string) $item->buku_id, 5, '0', STR_PAD_LEFT))
                            <tr data-item-id="{{ $item->id }}" data-book-id="{{ $item->buku_id }}" data-isbn="{{ $item->buku?->isbn }}" data-code="{{ $bookCode }}">
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $item->buku?->judul_buku ?? '-' }}</strong></td>
                                <td class="small">{{ $item->buku?->isbn ?: $bookCode }}</td>
                                <td class="text-right">{{ $item->stok_sistem }}</td>
                                <td>
                                    @if ($stockOpname->status === 'draft')
                                        <input type="number" class="form-control form-control-sm opname-fisik-input"
                                            value="{{ $item->stok_fisik }}" min="0">
                                    @else
                                        {{ $item->stok_fisik }}
                                    @endif
                                </td>
                                <td class="text-right opname-selisih {{ $item->selisih < 0 ? 'text-danger font-weight-bold' : ($item->selisih > 0 ? 'text-info font-weight-bold' : 'text-success') }}">
                                    {{ $item->selisih > 0 ? '+' . $item->selisih : $item->selisih }}
                                </td>
                                <td>
                                    @if ($stockOpname->status === 'draft')
                                        <input type="text" class="form-control form-control-sm opname-catatan-input"
                                            value="{{ $item->catatan }}" placeholder="Catatan...">
                                    @else
                                        {{ $item->catatan ?: '-' }}
                                    @endif
                                </td>
                                @if ($stockOpname->status === 'draft')
                                    <td>
                                        <button type="button" class="btn btn-xs btn-primary btn-save-opname-item"
                                            data-url="{{ route('admin.master.stock-opname.item.update', [$stockOpname, $item]) }}">
                                            Simpan
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($stockOpname->status === 'draft')
        <div class="modal fade" id="scannerOpnameModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title"><i class="fas fa-qrcode mr-1"></i> Scan QR / Barcode Label Buku</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body text-center">
                        <p class="text-muted small">Setiap hasil scan akan otomatis menambah +1 pada Stok Fisik buku terkait.</p>
                        <div id="opname-qr-reader" style="width: 100%; min-height: 250px;"></div>
                        <div id="opname-qr-results" class="mt-2 font-weight-bold text-info"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        function saveOpnameRow($row, fisikVal) {
            const url = $row.find('.btn-save-opname-item').data('url');
            const catatan = $row.find('.opname-catatan-input').val();

            $.ajax({
                url: url,
                method: 'PUT',
                data: {
                    _token: @json(csrf_token()),
                    stok_fisik: fisikVal,
                    catatan: catatan
                },
                dataType: 'json',
                success: function (res) {
                    $row.find('.opname-fisik-input').val(res.stok_fisik);
                    const selisihText = res.selisih > 0 ? '+' + res.selisih : String(res.selisih);
                    $row.find('.opname-selisih').text(selisihText);
                    toastr.success(res.message);
                },
                error: function () {
                    toastr.error('Gagal menyimpan stok fisik.');
                }
            });
        }

        $(document).on('click', '.btn-save-opname-item', function () {
            const $row = $(this).closest('tr');
            const fisik = parseInt($row.find('.opname-fisik-input').val() || '0', 10);
            saveOpnameRow($row, fisik);
        });

        let opnameScanner = null;
        $('#scannerOpnameModal').on('shown.bs.modal', function () {
            function onScanSuccess(decodedText) {
                const code = decodedText.trim();
                let $matchedRow = null;

                $('#opnameTable tbody tr').each(function () {
                    const $row = $(this);
                    if (
                        String($row.data('isbn') || '') === code ||
                        String($row.data('code') || '') === code ||
                        String($row.data('book-id') || '') === code
                    ) {
                        $matchedRow = $row;
                        return false;
                    }
                });

                if ($matchedRow) {
                    const currentVal = parseInt($matchedRow.find('.opname-fisik-input').val() || '0', 10);
                    saveOpnameRow($matchedRow, currentVal + 1);
                    $('#opname-qr-results').text('Ditambahkan +1 untuk kode: ' + code);
                } else {
                    toastr.warning('Buku dengan kode "' + code + '" tidak ditemukan dalam sesi opname ini.');
                }

                if (opnameScanner) {
                    opnameScanner.clear();
                }
                $('#scannerOpnameModal').modal('hide');
            }

            opnameScanner = new Html5QrcodeScanner("opname-qr-reader", { fps: 10, qrbox: 200 });
            opnameScanner.render(onScanSuccess);
        });

        $('#scannerOpnameModal').on('hidden.bs.modal', function () {
            if (opnameScanner) {
                opnameScanner.clear();
            }
        });
    </script>
@endpush
