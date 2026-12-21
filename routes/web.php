<?php

/**
 * Daftar rute utama aplikasi Ordino Coffee.
 * Terbagi menjadi 4 area: Pengunjung publik, Autentikasi (guest),
 * Pelanggan (customer), Panel Kasir/Barista, dan Panel Admin.
 */

use App\Http\Controllers;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Barista;
use App\Http\Controllers\Kasir;
use Illuminate\Support\Facades\Route;

// Pengunjung
Route::get('/', [Controllers\HomeController::class, 'index'])->name('home');
Route::get('/menu', [Controllers\MenuController::class, 'index'])->name('menu');
Route::get('/menu/rekomendasi', [Controllers\MenuController::class, 'match'])->name('menu.match');
Route::get('/reservasi', [Controllers\ReservationController::class, 'index'])->name('reservasi.index');
Route::get('/reservasi/ketersediaan', [Controllers\ReservationController::class, 'availability'])->name('reservasi.availability');

// Live Chat "Ordino Barista Lounge" — Umum (publik), Kasir/Barista & Admin (privat), Grup Staf (internal)
Route::get('/chat', [Controllers\ChatController::class, 'index'])->name('chat.index');
Route::get('/chat/state', [Controllers\ChatController::class, 'state'])->name('chat.state');
Route::post('/chat/messages', [Controllers\ChatController::class, 'store'])->name('chat.send');
Route::patch('/chat/messages/{message}', [Controllers\ChatController::class, 'updateMessage'])->name('chat.update');
Route::delete('/chat/messages/{message}', [Controllers\ChatController::class, 'destroyMessage'])->name('chat.destroy');
Route::post('/chat/messages/{message}/react', [Controllers\ChatController::class, 'react'])->name('chat.react');
Route::post('/chat/typing', [Controllers\ChatController::class, 'typing'])->name('chat.typing');
Route::post('/chat/nickname', [Controllers\ChatController::class, 'nickname'])->name('chat.nickname');
Route::post('/chat/reconnect', [Controllers\ChatController::class, 'reconnect'])->name('chat.reconnect');
Route::get('/chat/export', [Controllers\ChatController::class, 'export'])->name('chat.export');
Route::post('/chat/grup-staf/invite', [Controllers\ChatController::class, 'inviteToGroup'])->name('chat.group.invite');
Route::delete('/chat/grup-staf/members/{cashier}', [Controllers\ChatController::class, 'removeFromGroup'])->name('chat.group.remove');
Route::get('/chat/{room}', [Controllers\ChatController::class, 'index'])->whereIn('room', ['umum', 'barista', 'admin', 'grup-staf'])->name('chat.room');
Route::post('/midtrans/notification', [Controllers\PaymentController::class, 'notification'])->name('midtrans.notification');

Route::middleware('guest:admin,cashier,customer')->group(function () {
    Route::get('/masuk', [Controllers\AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [Controllers\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [Controllers\AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [Controllers\AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-sandi', [Controllers\AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-sandi', [Controllers\AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-sandi/{token}', [Controllers\AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/atur-ulang-sandi', [Controllers\AuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth:admin,cashier,customer')->group(function () {
    Route::post('/keluar', [Controllers\AuthController::class, 'logout'])->name('logout');
    Route::get('/ganti-sandi', [Controllers\AuthController::class, 'showChange'])->name('password.change');
    Route::post('/ganti-sandi', [Controllers\AuthController::class, 'change'])->name('password.change.save');

    // Pelanggan (staf juga boleh memesan dengan akunnya, tapi checkout memakai akun pelanggan)
    Route::middleware('role:customer')->group(function () {
        Route::post('/keranjang', [Controllers\CartController::class, 'store'])->name('cart.store');
        Route::patch('/keranjang/{cart}', [Controllers\CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{cart}', [Controllers\CartController::class, 'destroy'])->name('cart.destroy');
        Route::get('/checkout', [Controllers\CheckoutController::class, 'show'])->name('checkout');
        Route::post('/checkout', [Controllers\CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/reservasi', [Controllers\ReservationController::class, 'store'])->name('reservasi.store');
        Route::delete('/reservasi/{reservation}', [Controllers\ReservationController::class, 'cancel'])->name('reservasi.cancel');
        Route::get('/pesanan', [Controllers\OrderController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/status', [Controllers\OrderController::class, 'status'])->name('pesanan.status');
        Route::get('/pesanan/{order}/bayar', [Controllers\PaymentController::class, 'pay'])->name('pesanan.pay');
        Route::get('/pesanan/{order}/struk', [Controllers\OrderController::class, 'receipt'])->name('pesanan.receipt');
        Route::post('/pesanan/{order}/struk/email', [Controllers\OrderController::class, 'emailReceipt'])->name('pesanan.receipt.email');
        Route::get('/akun', [Controllers\AccountController::class, 'edit'])->name('akun');
        Route::put('/akun', [Controllers\AccountController::class, 'update'])->name('akun.update');
        Route::put('/akun/sandi', [Controllers\AccountController::class, 'password'])->name('akun.password');
    });

    // Kasir (admin juga boleh): pembayaran, mengabari pelanggan, meja, stok, shift
    Route::middleware('role:cashier,admin')->prefix('kasir')->name('kasir.')->group(function () {
        Route::post('/shift', [Kasir\ShiftController::class, 'open'])->name('shift.open');
        Route::get('/', [Kasir\BoardController::class, 'index'])->name('board');
        Route::get('/papan', [Kasir\BoardController::class, 'partial'])->name('board.partial');
        Route::post('/pesanan/{order}/bayar', [Kasir\BoardController::class, 'pay'])->name('order.pay');
        Route::post('/pesanan/{order}/kabari', [Kasir\BoardController::class, 'notify'])->name('order.notify');
        Route::post('/pesanan/{order}/selesai', [Kasir\BoardController::class, 'done'])->name('order.done');
        Route::get('/meja', [Kasir\TableController::class, 'index'])->name('meja');
        Route::post('/reservasi/{reservation}/datang', [Kasir\TableController::class, 'arrive'])->name('meja.arrive');
        Route::post('/meja/{table}/isi', [Kasir\TableController::class, 'walkin'])->name('meja.walkin');
        Route::post('/meja/{table}/kosongkan', [Kasir\TableController::class, 'free'])->name('meja.free');
        Route::get('/stok', [Kasir\StockController::class, 'index'])->name('stok');
        Route::post('/stok/{product}', [Kasir\StockController::class, 'add'])->name('stok.add');
        Route::get('/shift', [Kasir\ShiftController::class, 'show'])->name('shift');
        Route::post('/shift/tutup', [Kasir\ShiftController::class, 'close'])->name('shift.close');
        Route::get('/shift/{shift}/pdf', [Kasir\ShiftController::class, 'pdf'])->name('shift.pdf');
    });

    // Barista (admin juga boleh): terima, proses, dan selesaikan pesanan
    Route::middleware('role:barista,admin')->prefix('barista')->name('barista.')->group(function () {
        Route::get('/', [Barista\BoardController::class, 'index'])->name('board');
        Route::get('/papan', [Barista\BoardController::class, 'partial'])->name('board.partial');
        Route::post('/pesanan/{order}/terima', [Barista\BoardController::class, 'accept'])->name('order.accept');
        Route::post('/pesanan/{order}/proses', [Barista\BoardController::class, 'start'])->name('order.start');
        Route::post('/pesanan/{order}/tambah-waktu', [Barista\BoardController::class, 'extend'])->name('order.extend');
        Route::post('/pesanan/{order}/selesai', [Barista\BoardController::class, 'finish'])->name('order.finish');
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('menu', Admin\ProductController::class)->except(['show'])->parameters(['menu' => 'product']);
        Route::post('/menu/{product}/tampil', [Admin\ProductController::class, 'toggle'])->name('menu.toggle');
        Route::get('/stok', [Kasir\StockController::class, 'index'])->name('stok');
        Route::post('/stok/{product}/batas', [Kasir\StockController::class, 'threshold'])->name('stok.threshold');
        Route::get('/bahan', [Admin\IngredientController::class, 'index'])->name('ingredients');
        Route::post('/bahan', [Admin\IngredientController::class, 'store'])->name('ingredients.store');
        Route::put('/bahan/{ingredient}', [Admin\IngredientController::class, 'update'])->name('ingredients.update');
        Route::post('/bahan/{ingredient}/stok', [Admin\IngredientController::class, 'adjustStock'])->name('ingredients.stock');
        Route::post('/bahan/{ingredient}/resep', [Admin\IngredientController::class, 'saveRecipe'])->name('ingredients.recipe');
        Route::delete('/bahan/{ingredient}/resep/{product}', [Admin\IngredientController::class, 'removeRecipe'])->name('ingredients.recipe.remove');
        Route::get('/meja', [Admin\TableController::class, 'index'])->name('meja');
        Route::post('/meja', [Admin\TableController::class, 'store'])->name('meja.store');
        Route::put('/meja/{table}', [Admin\TableController::class, 'update'])->name('meja.update');
        Route::delete('/meja/{table}', [Admin\TableController::class, 'destroy'])->name('meja.destroy');
        Route::put('/pengaturan', [Admin\TableController::class, 'settings'])->name('settings');
        Route::put('/pengaturan/cuaca', [Admin\TableController::class, 'weather'])->name('settings.weather');
        Route::get('/meja/qr.svg', [Admin\TableController::class, 'qr'])->name('meja.qr');
        Route::get('/meja/{table}/qr.svg', [Admin\TableController::class, 'tableQr'])->name('meja.qr.table');
        Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users');
        Route::post('/pengguna', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{type}/{id}', [Admin\UserController::class, 'update'])->whereIn('type', ['admin', 'cashier'])->name('users.update');
        Route::post('/pengguna/{type}/{id}/aktif', [Admin\UserController::class, 'toggle'])->whereIn('type', ['admin', 'cashier', 'customer'])->name('users.toggle');
        Route::delete('/pengguna/{type}/{id}', [Admin\UserController::class, 'destroy'])->whereIn('type', ['admin', 'cashier', 'customer'])->name('users.destroy');
        Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('laporan');
        Route::get('/laporan/excel', [Admin\ReportController::class, 'excel'])->name('laporan.excel');
        Route::get('/laporan/pdf', [Admin\ReportController::class, 'pdf'])->name('laporan.pdf');
        Route::get('/stempel', [Admin\LoyaltyController::class, 'index'])->name('loyalty');
        Route::put('/stempel', [Admin\LoyaltyController::class, 'update'])->name('loyalty.update');
    });
});
