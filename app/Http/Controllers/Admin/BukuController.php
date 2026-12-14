<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Buku;
use App\Models\Kategori;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class BukuController extends Controller
{
    public function index()
    {
        $buku = Buku::with('kategori')->get();
        $kategori = Kategori::all();

        return view('admin.buku.index', compact('buku', 'kategori'));
    }

    public function create()
    {
        $kategori = Kategori::all();

        return view('admin.buku.create', compact('kategori'));
    }

    public function store(Request $request)
    {
        $messages = [
            'image.image' => 'Gambar harus berupa file image.',
            'image.max' => 'Maksimal ukuran file 1 MB.',
            'file_ebook.mimes' => 'File E-Book harus berformat PDF.',
            'file_ebook.max' => 'Maksimal ukuran file E-Book adalah 25 MB.',
        ];

        $validatedData = $request->validate([
            'judul_buku' => 'required|string|max:128',
            'id_kategori' => 'required|integer|exists:kategori,id',
            'pengarang' => 'required|string|max:64',
            'penerbit' => 'required|string|max:64',
            'tahun_terbit' => 'required|integer|digits:4',
            'isbn' => 'required|string|max:64',
            'stok' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,jpg,png|file|max:1024',
            'file_ebook' => 'nullable|file|mimes:pdf|max:25600',
        ], $messages);

        // Upload dan simpan gambar
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('cover-buku', 'public');
        } else {
            $imagePath = 'cover-buku/book-default-cover.jpg';
        }

        // Upload file e-book jika ada
        if ($request->hasFile('file_ebook')) {
            $validatedData['file_ebook'] = $request->file('file_ebook')->store('ebooks', 'public');
        }

        // Simpan data ke dalam database
        $validatedData['image'] = $imagePath;
        $validatedData['dipinjam'] = 0;
        $validatedData['dibooking'] = 0;
        $buku = Buku::create($validatedData);

        ActivityLog::record('buku', 'Tambah Buku', "Menambahkan buku \"{$buku->judul_buku}\".", $buku);

        return redirect()->route('admin.master.buku.index')->with('success', 'Buku berhasil ditambahkan!');
    }

    public function show(Buku $buku)
    {
        return view('admin.buku.show', compact('buku'));
    }

    public function edit(Buku $buku)
    {
        $kategori = Kategori::all();

        return view('admin.buku.edit', compact('buku', 'kategori'));
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $messages = [
            'image.image' => 'Gambar harus berupa file image.',
            'image.max' => 'Maksimal ukuran file 1 MB.',
            'file_ebook.mimes' => 'File E-Book harus berformat PDF.',
            'file_ebook.max' => 'Maksimal ukuran file E-Book adalah 25 MB.',
        ];

        $validatedData = $request->validate([
            'judul_buku' => ['required', 'string', 'max:128'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id'],
            'pengarang' => ['required', 'string', 'max:64'],
            'penerbit' => ['required', 'string', 'max:64'],
            'tahun_terbit' => ['required', 'integer', 'digits:4'],
            'isbn' => ['required', 'string', 'max:64'],
            'stok' => ['required', 'integer', 'min:'.((int) $buku->dipinjam + (int) $buku->dibooking)],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'file', 'max:1024'],
            'file_ebook' => ['nullable', 'file', 'mimes:pdf', 'max:25600'],
        ], $messages);

        $data = collect($validatedData)->only([
            'judul_buku',
            'id_kategori',
            'pengarang',
            'penerbit',
            'tahun_terbit',
            'isbn',
            'stok',
        ])->all();

        if ($request->hasFile('image')) {
            if ($buku->image && $buku->image !== 'cover-buku/book-default-cover.jpg') {
                Storage::disk('public')->delete($buku->image);
            }
            $imagePath = $request->file('image')->store('cover-buku', 'public');
            $data['image'] = $imagePath;
        }

        if ($request->hasFile('file_ebook')) {
            if ($buku->file_ebook) {
                Storage::disk('public')->delete($buku->file_ebook);
            }
            $data['file_ebook'] = $request->file('file_ebook')->store('ebooks', 'public');
        }

        $buku->update($data);

        ActivityLog::record('buku', 'Ubah Buku', "Memperbarui data buku \"{$buku->judul_buku}\".", $buku);

        return redirect()->route('admin.master.buku.index')->with('success', 'Buku berhasil diupdate.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        if ($buku->bookingDetails()->exists()) {
            return back()->with('error', 'Buku dengan riwayat booking tidak dapat dihapus.');
        }

        if ($buku->image && $buku->image !== 'cover-buku/book-default-cover.jpg') {
            Storage::disk('public')->delete($buku->image);
        }

        if ($buku->file_ebook) {
            Storage::disk('public')->delete($buku->file_ebook);
        }

        $judulBuku = $buku->judul_buku;
        $buku->delete();

        ActivityLog::record('buku', 'Hapus Buku', "Menghapus buku \"{$judulBuku}\".");

        return redirect()->back()->with('success', 'Buku berhasil dihapus.');
    }

    public function cetakLabel(Buku $buku): Response
    {
        $buku->load('kategori');

        $cleanBarcode = $buku->isbn
            ? preg_replace('/[^A-Za-z0-9\-]/', '', $buku->isbn)
            : 'BK-' . str_pad((string) $buku->id, 5, '0', STR_PAD_LEFT);

        if (! $cleanBarcode) {
            $cleanBarcode = 'BK-' . $buku->id;
        }

        // 1. Generate Barcode 1D (Garis-garis linear vertikal Code 128)
        $barcodeGenerator = new BarcodeGeneratorPNG();
        $barcode1dBase64 = base64_encode(
            $barcodeGenerator->getBarcode($cleanBarcode, $barcodeGenerator::TYPE_CODE_128, 2, 42)
        );

        // 2. Generate QR Code 2D
        $qrCode = new QrCode($cleanBarcode);
        $qrCode->setSize(90);
        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        $qrBase64 = base64_encode($result->getString());

        $pdf = Pdf::loadView('admin.Buku.label', compact('buku', 'barcode1dBase64', 'qrBase64', 'cleanBarcode'));

        return $pdf->stream("label-buku-{$buku->id}.pdf");
    }
}
