@extends('admin.layout.main') 
 
@section('title', 'Master Buku') 
@section('content') 
    <div class="container-fluid"> 
        <div class="row"> 
            <div class="col-12"> 
                <div class="card card-primary"> 
                    <div class="card-header"> 
                        <h3 class="card-title">Tambah Data Buku</h3> 
                    </div> 
                    <!-- /.card-header --> 
                    <!-- form start --> 
                    <form action="{{ route('admin.master.buku.store') }}" 
method="POST" id="bukuForm" 
                        enctype="multipart/form-data"> 
                        @csrf 
                        <div class="card-body"> 
                            <div class="row"> 
                                <div class="col-lg-4 col-md-6"> 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label for="judul_buku">Judul 
Buku</label> 
                                                <textarea class="form-control"
                                                    rows="1" placeholder="Isikan judul buku." style="resize: none" id="judul_buku"
                                                    name="judul_buku" 
required></textarea> 
                                            </div> 
                                        </div> 
                                    </div> 
 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label for="id_kategori">Kategori 
Buku</label> 
                                                <select class="form-control select2" style="width: 100%;" name="id_kategori" id="id_kategori">
                                                    <option selected="selected">-- 
Pilih Kategori --</option> 
                                                    @foreach ($kategori as $item) 
 <option value="{{ $item->id 
}}">{{ $item->nama_kategori }} 
                                                        </option> 
                                                    @endforeach 
                                                </select> 
                                            </div> 
                                        </div> 
                                    </div> 
 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label 
for="pengarang">Pengarang</label> 
                                                <input type="text" class="form-control" id="pengarang" name="pengarang" placeholder="Isikan nama pengarang"
required> 
                                            </div> 
                                        </div> 
                                    </div> 
 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label 
for="penerbit">Penerbit</label> 
                                                <input type="text" class="form-control" id="penerbit" name="penerbit" placeholder="Isikan nama penerbit" required>
                                            </div> 
                                        </div> 
                                    </div> 
                                </div> 
 
                                <div class="col-lg-4 col-md-6"> 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label for="isbn">ISBN</label> 
                                                <input type="text" class="form-control" id="isbn" name="isbn" placeholder="Isikan ISBN"
                                                    onkeypress="return /[0-9, ]/i.test(event.key)" required>
                                            </div> 
                                        </div> 
                                    </div> 
 
                                    <div class="row"> 
                                        <div class="col-lg-4 col-md-6"> 
                                            <div class="form-group"> 
                                                <label for="tahun_terbit">Tahun 
Terbit</label> 
<input type="text" class="form-control" id="tahun_terbit" name="tahun_terbit" placeholder="Isikan tahun terbit"
                                                    onkeypress="return /[0-9]/i.test(event.key)" required>
                                            </div> 
                                        </div> 
 
                                        <div class="col-lg-8 col-md-6"> 
                                            <div class="form-group"> 
                                                <label for="stok">Stok</label> 
                                                <input type="text" class="form-control" id="stok" name="stok" placeholder="Jumlah stok buku"
                                                    onkeypress="return /[0-9]/i.test(event.key)" required>
                                            </div> 
                                        </div> 
                                    </div> 
 
                                    <p class="text-muted">Jumlah dipinjam dan dibooking akan dihitung otomatis dari transaksi.</p>
 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label for="image">Gambar Sampul</label>
                                                <div class="custom-file"> 
                                                    <input type="file" class="custom-file-input" id="image" name="image" accept="image/png,image/jpg,image/jpeg">
                                                    <label class="custom-file-label" for="image">Pilih gambar sampul...</label>
                                                </div> 
                                            </div> 
                                        </div> 
                                    </div>

                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <label for="file_ebook">File E-Book Digital (PDF - Opsional)</label>
                                                <div class="custom-file"> 
                                                    <input type="file" class="custom-file-input" id="file_ebook" name="file_ebook" accept="application/pdf">
                                                    <label class="custom-file-label" for="file_ebook">Pilih file PDF (maks 25 MB)...</label>
                                                </div> 
                                                <small class="form-text text-muted">Jika diunggah, anggota dapat membaca pratinjau buku secara digital.</small>
                                            </div> 
                                        </div> 
                                    </div> 
                                </div> 
 
                                <div class="col-lg-4"> 
                                    <div class="row"> 
                                        <div class="col-lg-12"> 
                                            <div class="form-group"> 
                                                <img class="img-preview img-fluid mb-3 d-none" id="imagePreview" src="" alt="Preview sampul buku" style="width: 100%; max-height: 360px; object-fit: contain;">
                                                <button type="button" class="btn btn-info d-none" id="resetImage">Reset Image</button>
                                            </div> 
                                        </div> 
                                    </div> 
                                </div> 
                            </div> 
                        </div> 
                        <!-- /.card-body --> 
 
                        <div class="card-footer"> 
                            <a href="{{ URL::previous() }}" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div> 
                    </form> 
                </div> 
            </div> 
        </div> 
    </div><!-- /.container-fluid --> 
@endsection 
 
@push('scripts') 
    <script> 
        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('imagePreview');
        const imageLabel = document.querySelector('label[for="image"].custom-file-label');
        const resetImageButton = document.getElementById('resetImage');

        imageInput.addEventListener('change', function () {
            const file = this.files[0];

            if (!file) {
                return;
            }

            if (!file.type.startsWith('image/')) {
                toastr.error('File yang dipilih harus berupa gambar.');
                this.value = '';
                imagePreview.src = '';
                imagePreview.classList.add('d-none');
                imageLabel.textContent = 'Pilih file...';
                resetImageButton.classList.add('d-none');
                return;
            }

            const reader = new FileReader();

            reader.addEventListener('load', function () {
                imagePreview.src = reader.result;
                imagePreview.classList.remove('d-none');
                imageLabel.textContent = file.name;
                resetImageButton.classList.remove('d-none');
            });

            reader.addEventListener('error', function () {
                toastr.error('Gambar gagal dibaca. Silakan pilih file lain.');
                imageInput.value = '';
                imagePreview.src = '';
                imagePreview.classList.add('d-none');
                imageLabel.textContent = 'Pilih file...';
                resetImageButton.classList.add('d-none');
            });

            reader.readAsDataURL(file);
        });

        resetImageButton.addEventListener('click', function () {
            imageInput.value = '';
            imagePreview.src = '';
            imagePreview.classList.add('d-none');
            imageLabel.textContent = 'Pilih file...';
            this.classList.add('d-none');
        });
    </script> 
@endpush