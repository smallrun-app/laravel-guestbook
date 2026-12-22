<?php

use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [MessageController::class, 'index']);
Route::post('/messages', [MessageController::class, 'store']);
Route::delete('/messages/{message}', [MessageController::class, 'destroy']);

// Without the web middleware, a health check starts no session.
Route::get('/healthz', function () {
    DB::table('messages')->exists();

    return response('ok')->header('Content-Type', 'text/plain');
})->withoutMiddleware('web');
