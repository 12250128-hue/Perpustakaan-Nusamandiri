@php
    $btnSize = $size ?? 'btn-sm';
@endphp
<div class="d-inline-flex flex-wrap align-items-center" style="gap: 6px;">
    <a href="{{ $pdfUrl }}" target="_blank" class="btn {{ $btnSize }} btn-danger" title="Export ke PDF">
        <i class="fas fa-file-pdf mr-1"></i> PDF
    </a>
    <a href="{{ $xlsxUrl }}" class="btn {{ $btnSize }} btn-success" title="Export ke Excel (.xlsx)">
        <i class="fas fa-file-excel mr-1"></i> Excel
    </a>
    <a href="{{ $csvUrl }}" class="btn {{ $btnSize }} btn-info" title="Export ke CSV (.csv)">
        <i class="fas fa-file-csv mr-1"></i> CSV
    </a>
</div>
