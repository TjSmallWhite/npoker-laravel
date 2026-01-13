<?php

use App\Http\Controllers\Api\GameController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GameRoomController;
use App\Http\Controllers\Api\ProfileController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// 公开接口
Route::post('/login', [AuthController::class, 'login']);

// 需要登录的接口 (Sanctum 保护)
Route::middleware('auth:sanctum')->group(function () {

    // 用户相关
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // 游戏大厅
    Route::get('/rooms', [GameRoomController::class, 'index']);
    Route::get('/rooms/{id}', [GameRoomController::class, 'show']);

    // 个人中心
    Route::get('/history', [ProfileController::class, 'history']);
    Route::get('/wallet/transactions', [ProfileController::class, 'transactions']);


    Route::get('/rooms/{id}/state', [GameController::class, 'gameState']);
    Route::post('/rooms/{id}/sit', [GameController::class, 'sit']);
});
