<?php

use App\Http\Controllers\TelegramController;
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

// Telegram Bot Alert Routes
Route::prefix('telegram')->name('telegram.')->group(function () {
    // Send custom alert
    Route::post('/send-alert', [TelegramController::class, 'sendAlert'])->name('send.alert');

    // Send quick alert with title
    Route::post('/send-quick-alert', [TelegramController::class, 'sendQuickAlert'])->name('send.quick.alert');

    // Bot management
    Route::get('/bot-info', [TelegramController::class, 'getBotInfo'])->name('bot.info');
    Route::get('/test-connection', [TelegramController::class, 'testConnection'])->name('test.connection');
    Route::get('/chat-info', [TelegramController::class, 'getChatInfo'])->name('chat.info');

    // Alert history and statistics
    Route::get('/alerts', [TelegramController::class, 'getAlertHistory'])->name('alerts.history');
    Route::get('/statistics', [TelegramController::class, 'getStatistics'])->name('statistics');
});
