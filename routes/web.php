<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\DashboardController;
// use App\Http\Controllers\OrderController; 
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. HALAMAN UTAMA SISTEM (REDIRECT KE /qr/meja UNTUK PELANGGAN)
// ==========================================
Route::get('/', function () {
    return redirect()->route('customer.landing');
})->name('landing');

// ==========================================
// 1.5. PENGATUR LALU LINTAS DASHBOARD
// ==========================================
Route::get('/dashboard', function () {
    if (auth()->user()->role === 'owner') {
        return redirect()->route('owner.dashboard');
    } elseif (auth()->user()->role === 'kasir') {
        return redirect()->route('kasir.dashboard');
    }
    return redirect('/sistem');
})->middleware(['auth'])->name('dashboard');

// ==========================================
// 2. PENGATURAN AKUN BAWAAN BREEZE
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ==========================================
// 3. AREA KASIR
// ==========================================
Route::prefix('kasir')->middleware(['auth', 'role:kasir'])->group(function () {
    
    // 3.1 Dashboard & Riwayat
    Route::get('/dashboard', [DashboardController::class, 'indexKasir'])->name('kasir.dashboard');
    Route::get('/riwayat', [PosController::class, 'history'])->name('kasir.history');
    Route::get('/export-laporan', [PosController::class, 'export'])->name('kasir.export');
    
    // 3.2 Pesanan Masuk (Dine-in)
    Route::get('/pesanan-masuk', [PosController::class, 'index'])->name('kasir.pesanan');
    Route::post('/verifikasi-pembayaran/{order_id}', [PosController::class, 'verifyPayment'])->name('kasir.verify');
    Route::post('/pesanan/{id}/selesai', [PosController::class, 'completeOrder'])->name('kasir.complete');
    Route::get('/cetak-struk/{order_id}', [PosController::class, 'printStruk'])->name('kasir.print');
    
    // 3.3 Point of Sales (Mesin Kasir Take-away)
    Route::get('/pos', [PosController::class, 'takeaway'])->name('kasir.pos');
    Route::post('/pos/checkout', [PosController::class, 'checkoutTakeaway'])->name('kasir.pos.checkout');

    // 3.4 Scanner Barcode / QR Tunai
    Route::get('/scanner', [PosController::class, 'scanner'])->name('kasir.scanner');
    Route::post('/scanner/process', [PosController::class, 'processScanner'])->name('kasir.scanner.process');

    // 3.5 Manajemen Menu & Stok
    Route::get('/manajemen-menu', [MenuController::class, 'index'])->name('kasir.menu');
    Route::post('/manajemen-menu/store', [MenuController::class, 'store'])->name('kasir.menu.store');
    Route::post('/manajemen-menu/update/{id}', [MenuController::class, 'update'])->name('kasir.menu.update');
    Route::delete('/manajemen-menu/delete/{id}', [MenuController::class, 'destroy'])->name('kasir.menu.destroy');
    Route::post('/toggle-stok/{menu_id}', [PosController::class, 'toggleStok'])->name('kasir.toggleStok');

    // 3.6 Kelola Kategori
    Route::post('/manajemen-kategori/store', [MenuController::class, 'storeCategory'])->name('kasir.category.store');
    Route::delete('/manajemen-kategori/delete/{id}', [MenuController::class, 'destroyCategory'])->name('kasir.category.destroy');

    // 3.7 Profil Kasir
    Route::get('/profil', [ProfileController::class, 'editKasir'])->name('kasir.profile');
});

// ==========================================
// 4. AREA OWNER
// ==========================================
Route::prefix('owner')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('owner.dashboard');
    Route::get('/riwayat-transaksi', [DashboardController::class, 'history'])->name('owner.history');
    Route::get('/export-laporan', [DashboardController::class, 'export'])->name('owner.export');
});

// ==========================================
// 5. RUTE PELANGGAN (QR ORDER SICASA)
// ==========================================
Route::get('/qr/meja', [App\Http\Controllers\CustomerController::class, 'landing'])->name('customer.landing');
Route::post('/qr/mulai', [App\Http\Controllers\CustomerController::class, 'mulaiPesanan'])->name('customer.mulai');
Route::get('/qr/menu', [App\Http\Controllers\CustomerController::class, 'menu'])->name('customer.menu');
Route::get('/qr/checkout', [App\Http\Controllers\CustomerController::class, 'checkout'])->name('customer.checkout');
Route::post('/qr/pay', [App\Http\Controllers\CustomerController::class, 'processPayment'])->name('customer.pay');

// Rute Tampilan Pembayaran (QRIS & Cash)
Route::get('/qr/qris/{order_id}', [App\Http\Controllers\CustomerController::class, 'showQris'])->name('customer.qris.show');
Route::get('/qr/cash/{order_id}', [App\Http\Controllers\CustomerController::class, 'showCash'])->name('customer.cash.show');

// Rute Pengecekan Status & Nota (Pelanggan)
Route::get('/qr/check-status/{order_id}', [App\Http\Controllers\CustomerController::class, 'checkStatus']);
Route::post('/qr/simulasi-qris/{order_id}', [App\Http\Controllers\CustomerController::class, 'simulateQrisPayment'])->name('customer.qris.simulate');
Route::get('/qr/nota/{order_id}', [App\Http\Controllers\CustomerController::class, 'nota'])->name('customer.nota');

// Rute Webhook/Callback Midtrans
Route::post('/midtrans/callback', [App\Http\Controllers\CustomerController::class, 'callback']);

// Rute Darurat Bersihkan Cache Hosting (InfinityFree)
Route::get('/clear-cache', function () {
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    return response('<h1>✅ Berhasil! Semua cache tampilan dan sistem di hosting sudah dibersihkan.</h1><p><a href="/qr/meja">Klik di sini untuk buka halaman pemesanan</a></p>');
});

require __DIR__.'/auth.php';