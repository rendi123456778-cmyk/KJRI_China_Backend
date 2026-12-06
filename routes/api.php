<?php

use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\MyProfileController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AdminReportController;
use Illuminate\Support\Facades\Route;

// route umum buat bikin akun dan masuk, dikasih batas request biar gak diserbu.
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// semua route di dalam grup ini wajib bawa token login yang masih berlaku.
Route::middleware('auth:sanctum')->group(function () {
    // ambil data akun yang tokennya sedang dipakai.
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/my-profile', [MyProfileController::class, 'show']);
    Route::put('/my-profile', [MyProfileController::class, 'update']);
    Route::get('/my-profile/visa-document', [MyProfileController::class, 'downloadVisaDocument']);
    Route::get('/my-profile/passport-document', [MyProfileController::class, 'downloadPassportDocument']);
    Route::get('/map/cities', [MapController::class, 'citySummary']);

    // logout menghapus token yang lagi dipakai.
    Route::post('/logout', [AuthController::class, 'logout']);
    // route sensitif di bawah ini cuma boleh dibuka akun admin.
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // ambil daftar profil untuk dikelola admin.
        Route::get('/profiles', [ProfileController::class, 'index']);
        // unduh rekap profil dalam bentuk csv.
        Route::get('/profiles/export', [ProfileController::class, 'export']);
        Route::get('/profiles/{profile}', [ProfileController::class, 'show']);
        Route::put('/profiles/{profile}', [ProfileController::class, 'update']);
        Route::post('/profiles', [ProfileController::class, 'store']);
        Route::delete('/profiles/{profile}', [ProfileController::class, 'destroy']);
        Route::get('/profiles/{profile}/visa-document', [ProfileController::class, 'downloadVisaDocument']);
        Route::delete('/profiles/{profile}/visa-document', [ProfileController::class, 'deleteVisaDocument']);
        Route::get('/profiles/{profile}/passport-document', [ProfileController::class, 'downloadPassportDocument']);
        Route::delete('/profiles/{profile}/passport-document', [ProfileController::class, 'deletePassportDocument']);
        Route::get('/cities/{city}/pins', [MapController::class, 'homePins']);
        Route::get('/dashboard/summary', [AdminDashboardController::class, 'summary']);
        Route::get('/visa-expiring', [AdminDashboardController::class, 'visaExpiring']);
        Route::get('/reports/grouped', [AdminReportController::class, 'grouped']);
        Route::get('/reports/grouped/export', [AdminReportController::class, 'exportGrouped']);
    });
});
