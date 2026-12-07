@extends('admin.layout.main') 
 
@section('title', 'Profil Saya') 
@section('content') 
    <div class="container-fluid"> 
        <div class="row"> 
            <div class="col-md-8 col-lg-6"> 
                <!-- general form elements --> 
                <div class="card card-primary"> 
                    <div class="card-header"> 
                        <h3 class="card-title">Profil Saya</h3> 
                    </div> 
                    <!-- /.card-header --> 
                    <!-- form start --> 
                    <form role="form" action="{{ route('admin.profil') }}" 
                        method="post" enctype="multipart/form-data" 
                        id="profilForm"> 
                        @csrf 
                        @method('PUT') 
                        <div class="card-body"> 
                            <div class="form-group">
                                <label for="nama">Nama</label>
                                <input
                                    type="text"
                                    class="form-control @error('nama') is-invalid @enderror"
                                    name="nama"
                                    id="nama"
                                    placeholder="Nama Lengkap"
                                    value="{{ Auth::user()->nama }}"
                                    data-initial-value="{{ Auth::user()->nama }}"
                                    readonly
                                >
                                @error('nama')
                                    <span id="nama-error" class="error invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="alamat">Alamat</label>
                                <input
                                    type="text"
                                    class="form-control @error('alamat') is-invalid @enderror"
                                    name="alamat"
                                    id="alamat"
                                    placeholder="Alamat"
                                    value="{{ Auth::user()->alamat }}"
                                    data-initial-value="{{ Auth::user()->alamat }}"
                                    readonly
                                >
                                @error('alamat')
                                    <span id="alamat-error" class="error invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    name="email"
                                    id="email"
                                    placeholder="Email"
                                    value="{{ Auth::user()->email }}"
                                    data-initial-value="{{ Auth::user()->email }}"
                                    readonly
                                >
                            </div>
                            <div class="form-group">
                                <label for="image">Gambar</label>
                                <input type="hidden" name="oldImage" value="{{ Auth::user()->image }}">
                                <img
                                    class="img-preview img-fluid mb-3 col-sm-5 d-block"
                                    src="{{ asset('storage/' . (Auth::user()->image ?? 'profil-pic/default.jpg')) }}"
                                    alt="Profil"
                                >
                                <div class="input-group @error('image') is-invalid @enderror">
                                    <div class="custom-file">
                                        <input
                                            type="file"
                                            class="custom-file-input @error('image') is-invalid @enderror"
                                            id="image"
                                            name="image"
                                            data-default-src="{{ Auth::user()->image ?? 'profil-pic/default.jpg' }}"
                                            accept="image/png,image/jpg,image/jpeg"
                                            onchange="previewImage()"
                                            disabled
                                        >
                                        <label class="custom-file-label" for="image">Pilih file...</label>
                                    </div>
                                </div>
                                @error('image')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div> 
                        <!-- /.card-body --> 
 
                        <div class="card-footer">
                            <button type="button" class="btn btn-secondary" id="toggleButton">Klik untuk Ubah Profil</button>
                            <button type="button" class="btn btn-danger d-none" id="batal">Batal</button>
                        </div>
                    </form> 
 </div> 
                <!-- /.card --> 
            </div> 
            <!-- /.col-md-6 --> 
        </div> 
        <!-- /.row --> 
    </div><!-- /.container-fluid --> 
@endsection 
 
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton = document.getElementById('toggleButton');
            const batalButton = document.getElementById('batal');
            const form = document.getElementById('profilForm');
            const namaInput = document.getElementById('nama');
            const alamatInput = document.getElementById('alamat');
            const imageInput = document.getElementById('image');
            const defaultProfileImage = "{{ asset('storage/' . (Auth::user()->image ?? 'profil-pic/default.jpg')) }}";

            toggleButton.addEventListener('click', function (e) {
                e.preventDefault();

                const isEditing = toggleButton.dataset.editing === 'true';

                if (!isEditing) {
                    toggleButton.dataset.editing = 'true';
                    toggleButton.textContent = 'Simpan Perubahan';
                    toggleButton.type = 'submit';
                    batalButton.classList.remove('d-none');
                    namaInput.readOnly = false;
                    alamatInput.readOnly = false;
                    imageInput.disabled = false;
                    namaInput.focus();
                    return;
                }

                form.submit();
            });

            batalButton.addEventListener('click', function (e) {
                e.preventDefault();
                toggleButton.dataset.editing = 'false';
                toggleButton.textContent = 'Klik untuk Ubah Profil';
                toggleButton.type = 'button';
                batalButton.classList.add('d-none');

                namaInput.value = namaInput.dataset.initialValue;
                alamatInput.value = alamatInput.dataset.initialValue;
                namaInput.readOnly = true;
                alamatInput.readOnly = true;
                imageInput.disabled = true;

                const preview = document.querySelector('.img-preview');
                if (preview) {
                    preview.src = defaultProfileImage;
                }

                const fileLabel = document.querySelector('.custom-file-label');
                if (fileLabel) {
                    fileLabel.textContent = 'Pilih file...';
                }
            });
        });

        function previewImage() {
            const image = document.getElementById('image');
            const imgPreview = document.querySelector('.img-preview');
            const file = image.files[0];

            if (!file) {
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                imgPreview.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    </script>
@endpush 