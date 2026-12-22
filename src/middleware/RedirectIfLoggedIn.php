<?php

namespace thedrama\craftsesame\middleware;

use Closure;
use Illuminate\Http\Request;
use thedrama\craftsesame\Sesame;
use function CraftCms\Cms\currentUser;
use function CraftCms\Cms\t;

/**
 * Sends users who are already logged in to the redirect URL instead of handling a login request.
 */
class RedirectIfLoggedIn
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (currentUser() === null) {
            return $next($request);
        }

        session()->flash('alreadyLoggedIn', t('You are already logged in.', category: 'sesame'));

        return redirect(Sesame::getInstance()->getSettingsService()->getRedirectUrl());
    }
}
