<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{PdfController, SearchController, AuthController};

// --- RUTAS PÚBLICAS (No requieren Login) ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/products/search', [SearchController::class, 'search']);
Route::post('/pdfs/search', [PdfController::class, 'search']);
Route::get('/products/recommendations', [SearchController::class, 'recommendations']);
Route::get('/pdfs/recommendations', [PdfController::class, 'recommendations']);

// --- RUTAS PRIVADAS (Requieren Token Passport) ---
Route::middleware('auth:api')->group(function () {
    Route::post('/products/track', [SearchController::class, 'track']);
    Route::post('/pdfs/track', [PdfController::class, 'track']);
    Route::post('/pdfs/upload', [PdfController::class, 'upload']);
});
