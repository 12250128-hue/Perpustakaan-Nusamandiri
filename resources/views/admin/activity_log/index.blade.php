@extends('admin.layout.main')

@section('title', 'Log Aktivitas Sistem')
@section('content')
    <div class="container-fluid">
        <div class="card card-outline card-primary mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ route('admin.aktivitas-log.index') }}" class="form-row align-items-end">
                    <div class="col-md-4 form-group mb-md-0">
                        <label for="modul">Filter Modul</label>
                        <select id="modul" name="modul" class="form-control form-control-sm">
                            <option value="">Semua Modul</option>
                            @foreach ($moduls as $mod)
                                <option value="{{ $mod }}" {{ $modul === $mod ? 'selected' : '' }}>{{ strtoupper($mod) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group mb-md-0">
                        <label for="tanggal">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 d-flex" style="gap: 4px;">
                        <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                            <i class="fas fa-filter mr-1"></i> Terapkan
                        </button>
                        @if ($modul !== '' || $tanggal !== '')
                            <a href="{{ route('admin.aktivitas-log.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Waktu (WIB)</th>
                            <th>Petugas / User</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $log->user?->nama ?? 'Sistem' }}</td>
                                <td><span class="badge badge-info">{{ $log->modul }}</span></td>
                                <td><strong>{{ $log->aksi }}</strong></td>
                                <td>{{ $log->deskripsi }}</td>
                                <td class="text-muted small">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada log aktivitas tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
@endsection
