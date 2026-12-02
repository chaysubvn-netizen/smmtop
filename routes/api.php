<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiController;

Route::prefix('v2')->group(function () {
    Route::match(['GET', 'POST'], '/', [ApiController::class, 'handle'])->name('api.v2');
});

// Endpoint /api/product tương thích chuẩn tài liệu API bán sản phẩm
Route::match(['GET', 'POST'], '/product', [ApiController::class, 'handle'])->name('api.product');

// Công cụ lấy UID (Facebook, TikTok, Instagram...)
Route::match(['GET', 'POST'], '/tool/get-uid', [\App\Http\Controllers\Tool\MainToolController::class, 'GetUID'])->name('api.tool.get-uid');


