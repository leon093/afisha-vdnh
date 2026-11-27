<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DocsController;
use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Public JSON API of the VDNH events poster.
|
*/

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/events', [EventController::class, 'index'])->name('api.events.index');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('api.events.show');

    Route::get('/categories', [CategoryController::class, 'index'])->name('api.categories.index');

    Route::get('/openapi.json', DocsController::class)->name('api.docs');
});
