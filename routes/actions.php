<?php

use Illuminate\Support\Facades\Route;
use thedrama\craftsesame\controllers\SesameController;
use thedrama\craftsesame\middleware\RedirectIfLoggedIn;

// Craft prefixes these with `actions/sesame/`, so forms keep posting
// `action=sesame/sesame/register` and `action=sesame/sesame/login`
Route::middleware(RedirectIfLoggedIn::class)->group(function() {
    Route::post('sesame/register', [SesameController::class, 'register']);
    Route::post('sesame/login', [SesameController::class, 'login']);
});
