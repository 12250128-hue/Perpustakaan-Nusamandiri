@extends('admin.layout.main')

@section('title', 'Pengaturan Perpustakaan')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-8 col-md-10 mx-auto">
                <div class="card card-outline card-primary shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-cogs mr-1"></i> Kebijakan & Pengaturan Sistem Perpustakaan
                        </h3>
                    </div>

                    <form method="POST" action="{{ route('admin.pengaturan.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <p class="text-muted mb-4">
                                Nilai pengaturan di bawah ini akan digunakan sebagai nilai standar otomatis saat proses peminjaman, perpanjangan, dan sanksi keterlambatan.
                            </p>

                            @foreach ($pengaturan as $item)
                                <div class="form-group row align-items-center">
                                    <label class="col-sm-5 col-form-label font-weight-bold">
                                        {{ $item->label }}
                                    </label>
                                    <div class="col-sm-7">
                                        <div class="input-group">
                                            <input type="{{ $item->tipe === 'number' ? 'number' : 'text' }}"
                                                name="pengaturan[{{ $item->kunci }}]"
                                                class="form-control"
                                                value="{{ old('pengaturan.' . $item->kunci, $item->nilai) }}"
                                                required>
                                            @if (str_contains($item->kunci, 'hari') || str_contains($item->kunci, 'durasi'))
                                                <div class="input-group-append">
                                                    <span class="input-group-text">Hari</span>
                                                </div>
                                            @elseif (str_contains($item->kunci, 'buku'))
                                                <div class="input-group-append">
                                                    <span class="input-group-text">Buku</span>
                                                </div>
                                            @elseif (str_contains($item->kunci, 'denda'))
                                                <div class="input-group-prepend order-first">
                                                    <span class="input-group-text">Rp</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
