<?php

namespace thedrama\craftsesame\events;

use CraftCms\Cms\User\Elements\User;

/**
 * Dispatched after a user was logged in with a login link.
 * Listeners can set `$success` to false to reject the login; the user is then logged out again.
 */
class LoginEvent
{
    public function __construct(
        public ?User $user = null,
        public bool $success = false,
    ) {
    }
}
