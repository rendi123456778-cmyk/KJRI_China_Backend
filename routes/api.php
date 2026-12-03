<?php

use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\MyProfileController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AdminReportController;
use Illuminate\Support\Facades\Route;

// public routes 
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Grup buat yang sudah login
Route::middleware('auth:sanctum')->group(function () {
    // Mendapatkan data user yang sedang login
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/my-profile', [MyProfileController::class, 'show']);
    Route::put('/my-profile', [MyProfileController::class, 'update']);
    Route::get('/my-profile/visa-document', [MyProfileController::class, 'downloadVisaDocument']);
    Route::get('/my-profile/passport-document', [MyProfileController::class, 'downloadPassportDocument']);
    Route::get('/map/cities', [MapController::class, 'citySummary']);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);
    // Group route khusus admin
    Route::prefix('admin')->group(function () {
        // Menampilkan daftar profil WNI
        Route::get('/profiles', [ProfileController::class, 'index']);
        // Mengekspor data WNI ke CSV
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
