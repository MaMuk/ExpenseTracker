<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\SystemController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/ping', [SystemController::class, 'ping']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Receipt CRUD
    Route::get('/receipts', [ReceiptController::class, 'index']);
    Route::post('/receipts', [ReceiptController::class, 'store']);
    Route::get('/receipts/{receipt}', [ReceiptController::class, 'show']);
    Route::put('/receipts/{receipt}', [ReceiptController::class, 'update']);
    Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy']);
    Route::get('/receipts/{receipt}/image', [ReceiptController::class, 'image']);
    Route::post('/receipts/{receipt}/ocr', [ReceiptController::class, 'ocrProcessReceipt']);
});
