<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CounselingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RestorationController;
use App\Http\Controllers\SummonsController;
use App\Http\Controllers\ViolationController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', function () {
    return redirect()->route('login');
});

// Public Portal Cek Siswa (Orang tua bisa cek via NISN)
Route::get('/cek-siswa', [PortalController::class, 'search'])->name('portal.search');

// Fallback penyaji file upload (logo kop surat & bukti pelanggaran) agar tetap tampil meski symlink storage tidak aktif di shared hosting
Route::get('/media/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    if (!$disk->exists($path)) {
        abort(404);
    }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mimeMap = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];
    $contentType = $mimeMap[$ext] ?? 'application/octet-stream';

    return response($disk->get($path), 200, [
        'Content-Type' => $contentType,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '^(logos|violations)/[A-Za-z0-9._-]+$')->name('media.show');

// Hosting Web Installer Helper (Untuk Cloud Hosting Tanpa Terminal)
Route::get('/hosting-setup', function (\Illuminate\Http\Request $request) {
    if ($request->query('token') !== 'smkmifda2026') {
        abort(403, 'Akses ditolak. Token otorisasi tidak valid.');
    }

    $results = [];

    // 1. Storage Symlink
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        $results[] = 'Storage link: ' . trim(\Illuminate\Support\Facades\Artisan::output());
    } catch (\Throwable $e) {
        $results[] = 'Storage link: ' . $e->getMessage();
    }

    // 2. Clear cache
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $results[] = 'Cache optimize:clear berhasil dijalankan.';
    } catch (\Throwable $e) {
        $results[] = 'Cache error: ' . $e->getMessage();
    }

    // 3. Test Database Connection
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        $results[] = "Koneksi database sukses ({$dbName})";
    } catch (\Throwable $e) {
        $results[] = 'Koneksi database gagal: ' . $e->getMessage();
    }

    return response()->json([
        'status' => 'success',
        'message' => 'Setup hosting berhasil diproses!',
        'details' => $results
    ]);
});

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Profile
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Portal Siswa & Orang Tua
    Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');

    // Routes for Staff (Admin, Guru, Guru BK)
    Route::middleware('role:admin,guru,bk')->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Presensi / Kehadiran
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/daily', [AttendanceController::class, 'daily'])->name('daily');
            Route::post('/daily', [AttendanceController::class, 'saveDaily'])->name('daily.save');
            Route::get('/daily/recap', [AttendanceController::class, 'dailyRecap'])->name('daily.recap');
            Route::post('/daily/sync-monthly', [AttendanceController::class, 'syncDailyToMonthly'])->name('daily.sync');
            Route::get('/daily/export-excel', [AttendanceController::class, 'exportDailyExcel'])->name('daily.export');
            Route::get('/input', [AttendanceController::class, 'input'])->name('input');
            Route::post('/save', [AttendanceController::class, 'save'])->name('save');
            Route::get('/recap', [AttendanceController::class, 'recap'])->name('recap');
            Route::get('/export-excel', [AttendanceController::class, 'exportExcel'])->name('export');
            Route::get('/print-recap', [AttendanceController::class, 'printRecap'])->name('print');
        });

        // Pelanggaran Siswa
        Route::prefix('violations')->name('violations.')->group(function () {
            Route::get('/', [ViolationController::class, 'index'])->name('index');
            Route::get('/create', [ViolationController::class, 'create'])->name('create');
            Route::post('/store', [ViolationController::class, 'store'])->name('store');
            Route::get('/{id}', [ViolationController::class, 'show'])->name('show');
            Route::put('/{id}/status', [ViolationController::class, 'updateStatus'])->name('update_status');
            Route::delete('/{id}', [ViolationController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [ViolationController::class, 'exportExcel'])->name('export');
        });

        // Surat Panggilan Orang Tua
        Route::prefix('summons')->name('summons.')->group(function () {
            Route::get('/', [SummonsController::class, 'index'])->name('index');
            Route::get('/create', [SummonsController::class, 'create'])->name('create');
            Route::post('/store', [SummonsController::class, 'store'])->name('store');
            Route::get('/{id}', [SummonsController::class, 'show'])->name('show');
            Route::get('/{id}/print', [SummonsController::class, 'print'])->name('print');
            Route::put('/{id}/result', [SummonsController::class, 'updateResult'])->name('update_result');
        });

        // Pemutihan / Pengurangan Poin
        Route::prefix('restorations')->name('restorations.')->group(function () {
            Route::get('/', [RestorationController::class, 'index'])->name('index');
            Route::get('/create', [RestorationController::class, 'create'])->name('create');
            Route::post('/store', [RestorationController::class, 'store'])->name('store');
            Route::delete('/{id}', [RestorationController::class, 'destroy'])->name('destroy');
        });

        // Layanan Bimbingan Konseling (BK)
        Route::prefix('counseling')->name('counseling.')->group(function () {
            Route::get('/', [CounselingController::class, 'index'])->name('index');
            Route::get('/create', [CounselingController::class, 'create'])->name('create');
            Route::post('/store', [CounselingController::class, 'store'])->name('store');
            Route::get('/export/excel', [CounselingController::class, 'exportExcel'])->name('export');
            Route::get('/{id}', [CounselingController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [CounselingController::class, 'edit'])->name('edit');
            Route::put('/{id}', [CounselingController::class, 'update'])->name('update');
            Route::delete('/{id}', [CounselingController::class, 'destroy'])->name('destroy');
        });
    });

    // Master Data Routes (Admin Only)
    Route::middleware('role:admin')->prefix('master')->name('master.')->group(function () {
        // Siswa
        Route::get('/students', [MasterDataController::class, 'students'])->name('students');
        Route::get('/students/create', [MasterDataController::class, 'studentCreate'])->name('students.create');
        Route::post('/students/store', [MasterDataController::class, 'studentStore'])->name('students.store');
        Route::get('/students/{id}', [MasterDataController::class, 'studentShow'])->name('students.show');
        Route::get('/students/{id}/edit', [MasterDataController::class, 'studentEdit'])->name('students.edit');
        Route::put('/students/{id}', [MasterDataController::class, 'studentUpdate'])->name('students.update');
        Route::delete('/students/{id}', [MasterDataController::class, 'studentDestroy'])->name('students.destroy');
        Route::get('/students-import/template', [MasterDataController::class, 'studentImportTemplate'])->name('students.template');
        Route::post('/students-import/process', [MasterDataController::class, 'studentImportProcess'])->name('students.import');

        // Kelas
        Route::get('/classes', [MasterDataController::class, 'classes'])->name('classes');
        Route::post('/classes/store', [MasterDataController::class, 'classStore'])->name('classes.store');
        Route::put('/classes/{id}', [MasterDataController::class, 'classUpdate'])->name('classes.update');
        Route::delete('/classes/{id}', [MasterDataController::class, 'classDestroy'])->name('classes.destroy');

        // Jenis Pelanggaran & Poin
        Route::get('/violation-types', [MasterDataController::class, 'violationTypes'])->name('violation_types');
        Route::post('/violation-types/store', [MasterDataController::class, 'violationTypeStore'])->name('violation_types.store');
        Route::put('/violation-types/{id}', [MasterDataController::class, 'violationTypeUpdate'])->name('violation_types.update');
        Route::delete('/violation-types/{id}', [MasterDataController::class, 'violationTypeDestroy'])->name('violation_types.destroy');

        // Aturan Sanksi & Thresholds
        Route::get('/thresholds', [MasterDataController::class, 'sanctionThresholds'])->name('thresholds');
        Route::put('/thresholds/{id}', [MasterDataController::class, 'sanctionThresholdUpdate'])->name('thresholds.update');

        // Pengguna / Guru
        Route::get('/users', [MasterDataController::class, 'users'])->name('users');
        Route::post('/users/store', [MasterDataController::class, 'userStore'])->name('users.store');
        Route::put('/users/{id}', [MasterDataController::class, 'userUpdate'])->name('users.update');

        // Hari Libur
        Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays');
        Route::post('/holidays/store', [HolidayController::class, 'store'])->name('holidays.store');
        Route::put('/holidays/{id}', [HolidayController::class, 'update'])->name('holidays.update');
        Route::delete('/holidays/{id}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

        // Backup & Restore Database
        Route::get('/backup', [BackupController::class, 'index'])->name('backup');
        Route::post('/backup/create', [BackupController::class, 'create'])->name('backup.create');
        Route::get('/backup/download/{filename}', [BackupController::class, 'download'])->name('backup.download');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
        Route::delete('/backup/{filename}', [BackupController::class, 'destroy'])->name('backup.destroy');

        // Pengaturan Sekolah
        Route::get('/settings', [MasterDataController::class, 'settings'])->name('settings');
        Route::put('/settings', [MasterDataController::class, 'settingsUpdate'])->name('settings.update');
    });
});
