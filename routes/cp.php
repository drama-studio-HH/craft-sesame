<?php

use CraftCms\Cms\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;
use thedrama\craftsesame\controllers\SettingsController;

// Craft adds the control panel prefix and requires a login with control panel access.
// Admins only, but not allowAdminChanges: the settings are stored in the database, not in the project config.
Route::middleware(RequireAdmin::class)->group(function() {
    Route::get('sesame/settings', [SettingsController::class, 'edit'])->name('sesame.settings');
    Route::post('sesame/settings', [SettingsController::class, 'update']);
});
