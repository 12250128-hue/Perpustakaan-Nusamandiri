<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:128'],
            'alamat' => ['required', 'string'],
            'email' => ['required', 'email', 'max:128', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal 128 karakter.',
            'email.unique' => 'Email sudah terdaftar. Silakan gunakan email lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        User::create([
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'email' => $validated['email'],
            'image' => 'profil-pic/default.jpg',
            'password' => Hash::make($validated['password']),
            'role_id' => 2,
            'is_active' => true,
        ]);

        $successMessage = 'Registrasi berhasil. Silakan masuk menggunakan akun Anda.';

        if ($request->expectsJson()) {
            return response()->json(['success' => $successMessage]);
        }

        return redirect()->route('login')->with('success', $successMessage);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            return back()
                ->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        if (! in_array((int) $request->user()->role_id, [1, 2], true)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $destination = (int) $request->user()->role_id === 1
            ? route('admin.dashboard')
            : route('member.index');

        return redirect($destination);
    }

    public function loginMember(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            return response()->json([
                'errors' => [
                    'email' => ['Email atau password salah, atau akun tidak aktif.'],
                ],
            ], 422);
        }

        if (! in_array((int) $request->user()->role_id, [1, 2], true)) {
            Auth::logout();

            return response()->json([
                'errors' => [
                    'email' => ['Email atau password salah, atau akun tidak aktif.'],
                ],
            ], 422);
        }

        $request->session()->regenerate();

        $destination = (int) $request->user()->role_id === 1
            ? route('admin.dashboard')
            : route('member.index');

        return response()->json([
            'success' => 'Berhasil login.',
            'redirect' => $destination,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.index')->with('success', 'Anda telah logout.');
    }
}
