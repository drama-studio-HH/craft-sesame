<?php

use Illuminate\Support\Facades\Route;
use thedrama\craftsesame\controllers\SesameController;
use thedrama\craftsesame\middleware\RedirectIfLoggedIn;

// the link from the login mail: shows the button that logs the user in
// (a GET request alone must not log anyone in, since mail scanners open links)
Route::get('sesame/{token}', [SesameController::class, 'show'])
    ->where('token', '[A-Za-z0-9_-]{32}')
    ->middleware(RedirectIfLoggedIn::class)
    ->name('sesame.token');
