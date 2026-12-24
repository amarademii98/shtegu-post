<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::view('/gjurmo', 'track')->name('track');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/porosite/{id}', [PageController::class, 'order'])->whereNumber('id');
    Route::get('/porosite/{id}/etiketa', [PageController::class, 'label'])->whereNumber('id');

    Route::get('/etiketat', [PageController::class, 'labels']);

    // Ekranet kthejnë vetëm HTML; të dhënat i merr JavaScript-i nga /api
    foreach (config('pages') as $page => [$title, $roles]) {
        Route::view("/{$page}", "pages.{$page}", ['title' => $title])->middleware('role:'.implode(',', $roles));
    }
});
