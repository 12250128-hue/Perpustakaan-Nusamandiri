<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $pengaturan = Pengaturan::query()->orderBy('id')->get();

        return view('admin.pengaturan.index', compact('pengaturan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pengaturan' => ['required', 'array'],
            'pengaturan.*' => ['required', 'string'],
        ]);

        foreach ($data['pengaturan'] as $kunci => $nilai) {
            Pengaturan::query()->where('kunci', $kunci)->update(['nilai' => $nilai]);
        }

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan perpustakaan berhasil diperbarui.');
    }
}
