<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirekturController;
use App\Http\Controllers\KomisarisController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemasukanController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Redirect root ke login jika belum auth
Route::view('/', 'welcome')->name('beranda');

// Semua route transaksi diproteksi auth
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
    Route::get('/laporan/cetak', [LaporanController::class, 'print'])->name('laporan.print');
    Route::get('/komisaris', [KomisarisController::class, 'index'])->name('komisaris.index');
    Route::get('/komisaris/export', [KomisarisController::class, 'export'])->name('komisaris.export');
    Route::get('/komisaris/print', [KomisarisController::class, 'print'])->name('komisaris.print');
    Route::post('/komisaris', [KomisarisController::class, 'store'])->name('komisaris.store');
    Route::get('/komisaris/{transaksi}/bukti', [KomisarisController::class, 'downloadReceipt'])->name('komisaris.bukti');
    Route::put('/komisaris/{transaksi}', [KomisarisController::class, 'update'])->name('komisaris.update');
    Route::delete('/komisaris/{transaksi}', [KomisarisController::class, 'destroy'])->name('komisaris.destroy');
    Route::get('/direktur', [DirekturController::class, 'index'])->name('direktur.index');
    Route::get('/direktur/export', [DirekturController::class, 'export'])->name('direktur.export');
    Route::get('/direktur/print', [DirekturController::class, 'print'])->name('direktur.print');
    Route::post('/direktur', [DirekturController::class, 'store'])->name('direktur.store');
    Route::get('/direktur/{transaksi}/bukti', [DirekturController::class, 'downloadReceipt'])->name('direktur.bukti');
    Route::put('/direktur/{transaksi}', [DirekturController::class, 'update'])->name('direktur.update');
    Route::delete('/direktur/{transaksi}', [DirekturController::class, 'destroy'])->name('direktur.destroy');
    Route::get('/pemasukan', [PemasukanController::class, 'index'])->name('pemasukan.index');
    Route::get('/pemasukan/export', [PemasukanController::class, 'export'])->name('pemasukan.export');
    Route::get('/pemasukan/print', [PemasukanController::class, 'print'])->name('pemasukan.print');
    Route::post('/pemasukan', [PemasukanController::class, 'store'])->name('pemasukan.store');
    Route::get('/pemasukan/{transaksi}/bukti', [PemasukanController::class, 'downloadReceipt'])->name('pemasukan.bukti');
    Route::put('/pemasukan/{transaksi}', [PemasukanController::class, 'update'])->name('pemasukan.update');
    Route::delete('/pemasukan/{transaksi}', [PemasukanController::class, 'destroy'])->name('pemasukan.destroy');
    Route::get('/pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
    Route::get('/pengeluaran/export', [PengeluaranController::class, 'export'])->name('pengeluaran.export');
    Route::get('/pengeluaran/print', [PengeluaranController::class, 'print'])->name('pengeluaran.print');
    Route::get('/pengeluaran/{transaksi}/bukti', [PengeluaranController::class, 'downloadReceipt'])->name('pengeluaran.bukti');
    Route::put('/pengeluaran/{transaksi}', [PengeluaranController::class, 'update'])->name('pengeluaran.update');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/notifikasi', [\App\Http\Controllers\CariTransaksiController::class, 'notifikasi'])->name('notifikasi');
    Route::get('/cari', [\App\Http\Controllers\CariTransaksiController::class, 'index'])->name('cari');
    Route::get('/cari/data', [\App\Http\Controllers\CariTransaksiController::class, 'data'])->name('cari.data');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');
    Route::delete('/transaksi', [TransaksiController::class, 'destroyAll'])->name('transaksi.destroyAll');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
