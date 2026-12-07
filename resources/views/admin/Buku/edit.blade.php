@extends('admin.layout.main')

@section('title', 'Master Buku')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Edit Data Buku</h3>
                    </div>

                    <form action="{{ route('admin.master.buku.update', $buku->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-4 col-md-6">
                                    <div class="form-group">
                                        <label for="judul_buku">Judul Buku</label>
                                        <textarea class="form-control" rows="1" placeholder="Isikan judul buku." style="resize: none" id="judul_buku" name="judul_buku" required>{{ old('judul_buku', $buku->judul_buku) }}</textarea>
                                    </div>

                                    <div class="form-group">
                                        <label for="id_kategori">Kategori Buku</label>
                                        <select class="form-control select2" style="width: 100%;" name="id_kategori" id="id_kategori" required>
                                            <option value="" disabled @selected(old('id_kategori', $buku->id_kategori) === null)>-- Pilih Kategori --</option>
                                            @foreach ($kategori as $item)
                                                <option value="{{ $item->id }}" @selected((int) old('id_kategori', $buku->id_kategori) === (int) $item->id)>
                                                    {{ $item->nama_kategori }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="pengarang">Pengarang</label>
                                        <input type="text" class="form-control" id="pengarang" name="pengarang" placeholder="Isikan nama pengarang" value="{{ old('pengarang', $buku->pengarang) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="penerbit">Penerbit</label>
                                        <input type="text" class="form-control" id="penerbit" name="penerbit" placeholder="Isikan nama penerbit" value="{{ old('penerbit', $buku->penerbit) }}" required>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6">
                                    <div class="form-group">
                                        <label for="isbn">ISBN</label>
                                        <input type="text" class="form-control" id="isbn" name="isbn" placeholder="Isikan ISBN" value="{{ old('isbn', $buku->isbn) }}" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="tahun_terbit">Tahun Terbit</label>
                                                <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" placeholder="Tahun terbit" value="{{ old('tahun_terbit', $buku->tahun_terbit) }}" min="1000" max="9999" required>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="stok">Stok</label>
                                                <input type="number" class="form-control" id="stok" name="stok" placeholder="Jumlah stok buku" value="{{ old('stok', $buku->stok) }}" min="0" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Dipinjam</label>
                                                <p class="form-control-plaintext">{{ $buku->dipinjam }}</p>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Dibooking</label>
                                                <p class="form-control-plaintext">{{ $buku->dibooking }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="image">Gambar</label>
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" id="image" name="image" accept="image/png,image/jpeg">
                                            <label class="custom-file-label" for="image" id="imageLabel">Pilih file...</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="file_ebook">File E-Book Digital (PDF - Opsional)</label>
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" id="file_ebook" name="file_ebook" accept="application/pdf">
                                            <label class="custom-file-label" for="file_ebook">Pilih file PDF (maks 25 MB)...</label>
                                        </div>
                                        @if ($buku->file_ebook)
                                            <small class="form-text text-success">
                                                <i class="fas fa-file-pdf"></i> E-Book saat ini tersedia: <a href="{{ asset('storage/' . $buku->file_ebook) }}" target="_blank">Lihat PDF</a>
                                            </small>
                                        @else
                                            <small class="form-text text-muted">Belum ada file E-Book digital yang diunggah.</small>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label>Preview Sampul</label>
                                        <img
                                            class="img-fluid d-block mb-3"
                                            id="imagePreview"
                                            src="{{ asset('storage/' . $buku->image) }}"
                                            alt="Sampul {{ $buku->judul_buku }}"
                                            style="width: 100%; max-width: 240px; max-height: 360px; object-fit: contain;"
                                        >
                                        <button type="button" class="btn btn-info d-none" id="resetImage">Batalkan gambar baru</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <a href="{{ route('admin.master.buku.index') }}" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('imagePreview');
        const imageLabel = document.getElementById('imageLabel');
        const resetImageButton = document.getElementById('resetImage');
        const originalImageUrl = @json(asset('storage/' . $buku->image));

        imageInput.addEventListener('change', function () {
            const file = this.files[0];

            if (!file) {
                return;
            }

            if (!file.type.startsWith('image/')) {
                toastr.error('File yang dipilih harus berupa gambar.');
                this.value = '';
                return;
            }

            const reader = new FileReader();

            reader.addEventListener('load', function () {
                imagePreview.src = reader.result;
                imageLabel.textContent = file.name;
                resetImageButton.classList.remove('d-none');
            });

            reader.addEventListener('error', function () {
                toastr.error('Gambar gagal dibaca. Silakan pilih file lain.');
            });

            reader.readAsDataURL(file);
        });

        resetImageButton.addEventListener('click', function () {
            imageInput.value = '';
            imagePreview.src = originalImageUrl;
            imageLabel.textContent = 'Pilih file...';
            this.classList.add('d-none');
        });
    </script>
@endpush
