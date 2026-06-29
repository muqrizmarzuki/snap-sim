<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SendRequestController;
use App\Http\Controllers\MerchantProfileController;
use App\Http\Controllers\SavedRequestController;
use App\Http\Controllers\SnapCollectionController;

Route::post('/request', [SendRequestController::class, 'index']);
Route::post('/request/preview', [SendRequestController::class, 'preview']);

Route::get('/snap-collections', [SnapCollectionController::class, 'index']);

Route::get('/merchant-profiles', [MerchantProfileController::class, 'index']);
Route::post('/merchant-profiles', [MerchantProfileController::class, 'store']);
Route::put('/merchant-profiles/{merchantProfile}', [MerchantProfileController::class, 'update']);
Route::delete('/merchant-profiles/{merchantProfile}', [MerchantProfileController::class, 'destroy']);

Route::get('/saved-requests', [SavedRequestController::class, 'index']);
Route::post('/saved-requests', [SavedRequestController::class, 'store']);
Route::put('/saved-requests/{savedRequest}', [SavedRequestController::class, 'update']);
Route::delete('/saved-requests/{savedRequest}', [SavedRequestController::class, 'destroy']);
