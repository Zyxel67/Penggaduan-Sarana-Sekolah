<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/* Guest routes */
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* Authenticated routes */
Route::middleware(['role:Admin,Petugas,Siswa'])->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::get('/laporan', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/lihat_laporan', [ReportController::class, 'myReports'])->name('my.reports');
    Route::get('/chat_laporan/{id}', [ChatController::class, 'index'])->name('chat.report');
    Route::post('/chat_laporan/{id}', [ChatController::class, 'index']);
    Route::get('/chat_attachment/{id}', [ChatController::class, 'attachment'])->name('chat.attachment');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::post('/reports/{id}/status', [ReportController::class, 'updateStatus'])->name('reports.update');

/* Petugas routes */
Route::middleware(['role:Admin,Petugas'])->group(function () {
    Route::get('/petugas_reports', [PetugasController::class, 'reports'])->name('petugas.reports');
    Route::get('/petugas_detail/{id}', [PetugasController::class, 'detail'])->name('petugas.detail');
});

/* Admin routes */
Route::middleware(['role:Admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/manage_reports', [AdminController::class, 'manageReports'])->name('admin.reports');
    Route::post('/admin/manage_reports/delete/{id}', [AdminController::class, 'deleteReport'])->name('admin.reports.delete');
    Route::get('/admin/manage_kategori', [AdminController::class, 'manageKategori'])->name('admin.kategori');
    Route::get('/admin/manage_siswa', [AdminController::class, 'manageSiswa'])->name('admin.siswa');
    Route::get('/admin/manage_admin', [AdminController::class, 'manageAdmin'])->name('admin.admin');
    Route::get('/admin/annual_summary', function () {
        return view('admin.annual_summary');
    })->name('admin.annual_summary');
});
