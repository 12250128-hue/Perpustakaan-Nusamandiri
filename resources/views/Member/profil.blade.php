@extends('Member.Layout.main')

@section('title', 'Profil Saya')
@section('content')
    <div class="container pt-4">
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Profil Saya</h3>
                    </div>
                    <form action="{{ route('member.profil.update') }}" method="POST" enctype="multipart/form-data"
                        id="profilForm">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-8">
                                    <div class="form-group">
                                        <label for="nama">Nama</label>
                                        <input type="text" class="form-control @error('nama') is-invalid @enderror"
                                            name="nama" id="nama" value="{{ old('nama', Auth::user()->nama) }}"
                                            data-initial-value="{{ Auth::user()->nama }}" readonly>
                                        @error('nama')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="form-group">
                                        <label for="alamat">Alamat</label>
                                        <input type="text" class="form-control @error('alamat') is-invalid @enderror"
                                            name="alamat" id="alamat" value="{{ old('alamat', Auth::user()->alamat) }}"
                                            data-initial-value="{{ Auth::user()->alamat }}" readonly>
                                        @error('alamat')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email</label>
                                        <input type="email" class="form-control" id="email"
                                            value="{{ Auth::user()->email }}" readonly>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label for="image">Gambar</label>
                                        <div class="input-group">
                                            <div class="custom-file">
                                                <input type="file"
                                                    class="custom-file-input @error('image') is-invalid @enderror"
                                                    id="image" name="image" accept="image/png,image/jpeg"
                                                    data-default-src="{{ asset('storage/'.(Auth::user()->image ?: 'profil-pic/default.jpg')) }}"
                                                    disabled>
                                                <label class="custom-file-label" for="image">Pilih file...</label>
                                            </div>
                                        </div>
                                        @error('image')
                                            <span class="text-danger">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-lg-4 d-flex align-items-center justify-content-center">
                                    <img class="img-preview img-fluid d-block"
                                        src="{{ asset('storage/'.(Auth::user()->image ?: 'profil-pic/default.jpg')) }}"
                                        alt="Foto profil" style="max-height: 180px;">
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn btn-secondary" id="toggleButton">Klik untuk Ubah Profil</button>
                            <button type="button" class="btn btn-danger d-none" id="batal">Batal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('profilForm');
            const toggleButton = document.getElementById('toggleButton');
            const cancelButton = document.getElementById('batal');
            const nameInput = document.getElementById('nama');
            const addressInput = document.getElementById('alamat');
            const imageInput = document.getElementById('image');
            const imagePreview = document.querySelector('.img-preview');

            toggleButton.addEventListener('click', function () {
                if (toggleButton.dataset.editing !== 'true') {
                    toggleButton.dataset.editing = 'true';
                    toggleButton.textContent = 'Simpan Perubahan';
                    cancelButton.classList.remove('d-none');
                    nameInput.readOnly = false;
                    addressInput.readOnly = false;
                    imageInput.disabled = false;
                    nameInput.focus();
                    return;
                }

                form.requestSubmit();
            });

            cancelButton.addEventListener('click', function () {
                nameInput.value = nameInput.dataset.initialValue;
                addressInput.value = addressInput.dataset.initialValue;
                nameInput.readOnly = true;
                addressInput.readOnly = true;
                imageInput.disabled = true;
                imageInput.value = '';
                imagePreview.src = imageInput.dataset.defaultSrc;
                imageInput.nextElementSibling.textContent = 'Pilih file...';
                toggleButton.dataset.editing = 'false';
                toggleButton.textContent = 'Klik untuk Ubah Profil';
                cancelButton.classList.add('d-none');
            });

            imageInput.addEventListener('change', function () {
                const file = imageInput.files[0];

                if (file) {
                    imagePreview.src = URL.createObjectURL(file);
                    imageInput.nextElementSibling.textContent = file.name;
                }
            });
        });
    </script>
@endpush
