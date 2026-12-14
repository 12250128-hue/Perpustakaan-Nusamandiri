<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorPNG;
use RuntimeException;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::all();

        return view('admin.user.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $messages = [
            'image.image' => 'Field image harus berupa file gambar.',
            'image.mimes' => 'Field image hanya boleh berupa file dengan format: jpeg, jpg, atau png.',
            'image.max' => 'Ukuran file pada field image tidak boleh lebih dari 1 MB.',
            'nama.required' => 'Field nama wajib diisi.',
            'alamat.required' => 'Field alamat wajib diisi.',
            'email.required' => 'Field email wajib diisi.',
            'email.email' => 'Field email harus berisi alamat email yang valid.',
            'email.max' => 'Field email tidak boleh lebih dari 128 karakter.',
            'email.unique' => 'Field email sudah terdaftar. Silakan gunakan email lain.',
            'role_id.required' => 'Field role wajib dipilih.',
            'role_id.in' => 'Role yang dipilih tidak valid.',
        ];

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:128'],
            'alamat' => ['required', 'string'],
            'email' => ['required', 'email', 'max:128', 'unique:users'],
            'role_id' => ['required', 'integer', 'in:1,2'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:1024'],
        ], $messages);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('profil-pic', 'public')
            : 'profil-pic/default.jpg';

        $data = collect($validated)->only(['nama', 'alamat', 'email', 'role_id'])->all();
        $data['image'] = $imagePath;
        $data['password'] = Hash::make('password');
        $data['is_active'] = 1;

        $createdUser = User::create($data);

        ActivityLog::record('user', 'Tambah User', "Menambahkan user \"{$createdUser->nama}\" ({$createdUser->email}).", $createdUser);

        return redirect()->back()->with('success', 'User berhasil ditambahkan!');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $messages = [
            'image.image' => 'Field image harus berupa file gambar.',
            'image.mimes' => 'Field image hanya boleh berupa file dengan format: jpeg, jpg, atau png.',
            'image.max' => 'Ukuran file pada field image tidak boleh lebih dari 1 MB.',
            'nama.required' => 'Field nama wajib diisi.',
            'alamat.required' => 'Field alamat wajib diisi.',
            'role_id.required' => 'Field role wajib dipilih.',
            'role_id.in' => 'Role yang dipilih tidak valid.',
            'status.required' => 'Field status wajib dipilih.',
            'status.in' => 'Status yang dipilih tidak valid.',
        ];

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:128'],
            'alamat' => ['required', 'string'],
            'role_id' => ['required', 'integer', 'in:1,2'],
            'status' => ['required', 'in:0,1'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:1024'],
        ], $messages);

        $data = [
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'role_id' => $validated['role_id'],
            'is_active' => $validated['status'],
        ];

        if ($request->hasFile('image')) {
            $oldImagePath = $user->image;
            $imagePath = $request->file('image')->store('profil-pic', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('Gagal menyimpan gambar profil user.');
            }

            $data['image'] = $imagePath;
        }

        $user->update($data);

        ActivityLog::record('user', 'Ubah User', "Memperbarui data user \"{$user->nama}\".", $user);

        if (isset($oldImagePath) && $oldImagePath !== 'profil-pic/default.jpg') {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->back()->with('success', 'User berhasil diupdate!');
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user);
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $temporaryPassword = Str::random(16);

        $user->update([
            'password' => Hash::make($temporaryPassword),
        ]);

        ActivityLog::record('user', 'Reset Password', "Mereset password user \"{$user->nama}\".", $user);

        return redirect()->route('admin.master.user.index')
            ->with('success', 'Password sementara untuk '.$user->nama.': '.$temporaryPassword);
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->image && $user->image !== 'profil-pic/default.jpg') {
            Storage::disk('public')->delete($user->image);
        }
        $deletedName = $user->nama;
        $user->delete();

        ActivityLog::record('user', 'Hapus User', "Menghapus user \"{$deletedName}\".");

        return redirect()->back()->with('success', 'User berhasil dihapus.');
    }

    public function cetakKartu(User $user): Response
    {
        $memberCode = 'ANG-' . str_pad((string) $user->id, 5, '0', STR_PAD_LEFT);

        // 1. Generate Barcode 1D (Garis-garis hitam vertikal Code 128)
        $barcodeGenerator = new BarcodeGeneratorPNG();
        $barcode1dBase64 = base64_encode(
            $barcodeGenerator->getBarcode($memberCode, $barcodeGenerator::TYPE_CODE_128, 2, 32)
        );

        // 2. Generate QR Code 2D
        $qrCode = new QrCode($user->id . '|' . $user->nama);
        $qrCode->setSize(90);
        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        $qrBase64 = base64_encode($result->getString());

        $pdf = Pdf::loadView('admin.user.kartu', compact('user', 'barcode1dBase64', 'qrBase64', 'memberCode'))
            ->setPaper([0, 0, 243, 153]);

        return $pdf->stream("kartu-anggota-{$user->id}.pdf");
    }
}
