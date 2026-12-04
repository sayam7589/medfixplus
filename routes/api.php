<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ใน routes/api.php
// ปิดไว้ (2026-12-04): ไม่ได้ใช้งาน และเดิมไม่ต้องล็อกอิน (Red team R19)
// Route::post('/notify', [App\Http\Controllers\NotifyController::class, 'send']);

////////Line
// Route::Line {
//     return $request->user();
// });

