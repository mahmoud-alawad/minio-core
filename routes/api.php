<?php

use Illuminate\Support\Facades\Route;
use Minio\Http\Controllers\Api\ContentApiController;

/*
|--------------------------------------------------------------------------
| Content API (read-only, JSON)
|--------------------------------------------------------------------------
|
| Public published content for headless front ends. Send a personal token
| ("Authorization: Bearer ...", created in Admin > Security) to also read
| drafts. Disable with CMS_API_ENABLED=false.
|
*/
Route::middleware(['api.token', 'throttle:'.config('cms.api.rate_limit', '60,1')])
    ->prefix(trim((string) config('cms.api.prefix', 'api/cms/v1'), '/'))
    ->name('cms.api.')
    ->group(function () {
        Route::get('pages', [ContentApiController::class, 'pages'])->name('pages.index');
        Route::get('pages/{identifier}', [ContentApiController::class, 'page'])->where('identifier', '.*')->name('pages.show');
        Route::get('menus/{slug}', [ContentApiController::class, 'menu'])->name('menus.show');
        Route::get('media', [ContentApiController::class, 'media'])->name('media.index');
    });
