<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BukuController;
use App\Http\Controllers\Admin\BukuTamuController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DendaController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PengembalianController;
use App\Http\Controllers\Admin\PinjamController;
use App\Http\Controllers\Admin\StockOpnameController;
use App\Http\Controllers\Admin\WalkInController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Member\BookingController;
use App\Http\Controllers\Member\ChatController as MemberChatController;
use App\Http\Controllers\Member\KeranjangController;
use App\Http\Controllers\Member\MemberController;
use App\Http\Controllers\Member\PerpanjanganController;
use App\Http\Controllers\Member\PinjamController as MemberPinjamController;
use App\Http\Controllers\Member\ReservasiController;
use App\Http\Controllers\Member\ReturnRequestController;
use App\Http\Controllers\Member\UlasanController;
use App\Http\Controllers\Member\WishlistController;
use App\Http\Controllers\PublicBukuTamuController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return (int) auth()->user()->role_id === 1
            ? redirect()->route('admin.dashboard')
            : redirect()->route('member.index');
    }

    return redirect()->route('login');
});
Route::get('/Katalog_Buku', [MemberController::class, 'index'])->name('member.index')->middleware('isMember');
Route::get('detail-buku/{buku}', [MemberController::class, 'detailBuku'])->name('member.detailBuku')->middleware('isMember');
Route::get('/baca-ebook/{buku}', [MemberController::class, 'bacaEbook'])->name('member.ebook')->middleware('isMember');
Route::get('/kunjungan-tamu', [PublicBukuTamuController::class, 'create'])->name('tamu.create');
Route::post('/kunjungan-tamu', [PublicBukuTamuController::class, 'store'])->name('tamu.store')->middleware('throttle:10,1');
Route::get('/kunjungan-tamu/{kodeTamu}', [PublicBukuTamuController::class, 'showPass'])->name('tamu.pass');
Route::redirect('/Login', '/login');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/register-member', [AuthController::class, 'register'])
        ->name('registerMember')
        ->middleware('throttle:5,1');
    Route::post('/login-member', [AuthController::class, 'loginMember'])
        ->name('member.loginMember')
        ->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'isMember'])->name('member.')->group(function () {
    Route::get('/profil', [MemberController::class, 'tampilProfil'])->name('profil');
    Route::get('/profil/kartu', [MemberController::class, 'kartuQr'])->name('profil.kartu-qr');
    Route::put('/profil', [MemberController::class, 'updateProfil'])->name('profil.update');
    Route::get('/ganti-password', [MemberController::class, 'tampilGantiPassword'])->name('ganti-password');
    Route::put('/ganti-password', [MemberController::class, 'updateGantiPassword'])->name('ganti-password.update');

    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang/checkout', [KeranjangController::class, 'checkout'])->name('keranjang.checkout');
    Route::post('/keranjang/{buku}', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::delete('/keranjang/{buku}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');

    Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/booking/{booking}/pdf', [BookingController::class, 'pdf'])->name('booking.pdf');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('booking.show');

    Route::get('/pinjam', [MemberPinjamController::class, 'index'])->name('pinjam.index');
    Route::get('/riwayat-peminjaman', [MemberPinjamController::class, 'riwayat'])->name('pinjam.riwayat');
    Route::post('/chat', [MemberChatController::class, 'store'])
        ->name('chat.store')
        ->middleware('throttle:10,1');
    Route::get('/chat/unread', [MemberChatController::class, 'unreadCount'])->name('chat.unread');
    Route::post('/chat/read', [MemberChatController::class, 'markRead'])->name('chat.read');
    Route::post('/pinjam/{pinjamDetail}/pengembalian', [ReturnRequestController::class, 'store'])
        ->name('pinjam.return-request');
    Route::post('/pinjam/{pinjamDetail}/perpanjang', [PerpanjanganController::class, 'store'])
        ->name('pinjam.perpanjang');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{buku}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::get('/reservasi', [ReservasiController::class, 'index'])->name('reservasi.index');
    Route::post('/reservasi/{buku}', [ReservasiController::class, 'store'])->name('reservasi.store');
    Route::delete('/reservasi/{reservasiBuku}', [ReservasiController::class, 'destroy'])->name('reservasi.destroy');
    Route::post('/ulasan/{buku}', [UlasanController::class, 'store'])->name('ulasan.store');
    Route::delete('/ulasan/{ulasan}', [UlasanController::class, 'destroy'])->name('ulasan.destroy');
});

Route::middleware(['auth', 'isAdmin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
});

Route::prefix('admin/master')->name('admin.master.')->middleware(['auth', 'isAdmin'])->group(function () {
    Route::put('user/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('user.resetPassword');
    Route::get('user/{user}/kartu', [UserController::class, 'cetakKartu'])->name('user.kartu');
    Route::resource('user', UserController::class);
    Route::resource('kategori', KategoriController::class);
    Route::get('buku/{buku}/label', [BukuController::class, 'cetakLabel'])->name('buku.label');
    Route::resource('buku', BukuController::class);
    Route::get('stock-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
    Route::post('stock-opname', [StockOpnameController::class, 'store'])->name('stock-opname.store');
    Route::get('stock-opname/{stockOpname}', [StockOpnameController::class, 'show'])->name('stock-opname.show');
    Route::put('stock-opname/{stockOpname}/item/{item}', [StockOpnameController::class, 'updateItem'])->name('stock-opname.item.update');
    Route::post('stock-opname/{stockOpname}/selesai', [StockOpnameController::class, 'complete'])->name('stock-opname.complete');
});

Route::prefix('admin/transaksi')->name('admin.transaksi.')->middleware(['auth', 'isAdmin'])->group(function () {
    Route::get('booking', [AdminBookingController::class, 'index'])->name('booking.index');
    Route::get('booking/export/{format}', [AdminBookingController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx', 'csv'])
        ->name('booking.export');
    Route::post('booking/verifikasi-qr', [AdminBookingController::class, 'verifyQr'])->name('booking.verifikasi-qr');
    Route::get('booking/{booking}', [AdminBookingController::class, 'show'])->name('booking.show');
    Route::post('booking/{booking}/peminjaman', [PinjamController::class, 'store'])
        ->name('peminjaman.store');
    Route::get('pengembalian', [PengembalianController::class, 'index'])
        ->name('pengembalian.index');
    Route::get('pengembalian/export/{format}', [PengembalianController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx', 'csv'])
        ->name('pengembalian.export');
    Route::post('pengembalian/{pinjamDetail}', [PengembalianController::class, 'store'])
        ->name('pengembalian.store');
    Route::get('denda', [DendaController::class, 'index'])->name('denda.index');
    Route::get('denda/export/{format}', [DendaController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx', 'csv'])
        ->name('denda.export');
    Route::post('denda/{pinjamDetail}/lunasi', [DendaController::class, 'lunasi'])->name('denda.lunasi');
    Route::post('denda/{pinjam}/kembalikan-identitas', [DendaController::class, 'kembalikanIdentitas'])->name('denda.kembalikan-identitas');
    Route::get('chat', [AdminChatController::class, 'index'])->name('chat.index');
    Route::get('chat/unread', [AdminChatController::class, 'unreadCount'])->name('chat.unread');
    Route::get('chat/{member}', [AdminChatController::class, 'show'])->name('chat.show');
    Route::post('chat/{member}', [AdminChatController::class, 'store'])
        ->name('chat.store')
        ->middleware('throttle:10,1');
    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('laporan/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
    Route::get('laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
    Route::get('laporan/csv', [LaporanController::class, 'exportCsv'])->name('laporan.csv');
    Route::get('walkin', [WalkInController::class, 'create'])->name('walkin.create');
    Route::post('walkin', [WalkInController::class, 'store'])->name('walkin.store');
    Route::get('buku-tamu', [BukuTamuController::class, 'index'])->name('buku-tamu.index');
    Route::get('buku-tamu/export/{format}', [BukuTamuController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx', 'csv'])
        ->name('buku-tamu.export');
    Route::post('buku-tamu', [BukuTamuController::class, 'store'])->name('buku-tamu.store');
    Route::post('buku-tamu/verifikasi-qr', [BukuTamuController::class, 'verifyQr'])->name('buku-tamu.verifikasi-qr');
    Route::post('buku-tamu/{bukuTamu}/checkout', [BukuTamuController::class, 'checkout'])->name('buku-tamu.checkout');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'isAdmin'])->group(function () {
    Route::get('aktivitas-log', [ActivityLogController::class, 'index'])->name('aktivitas-log.index');
    Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'isAdmin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
    Route::get('/dashboard/export/{format}', [DashboardController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx', 'csv'])
        ->name('dashboard.export');

    Route::get('/profil', [DashboardController::class, 'tampilProfil'])
        ->name('profil');
    Route::put('/profil', [DashboardController::class, 'updateProfil']);

    Route::get('/ganti-password', [DashboardController::class, 'tampilGantiPassword'])->name('ganti-password');
    Route::post('/ganti-password', [DashboardController::class, 'updateGantiPassword']);
});


