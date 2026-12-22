<?php

namespace thedrama\craftsesame\models;

use CraftCms\Cms\User\Elements\User;

/**
 * Whether an email address may request a login link, and its user if one exists.
 */
final readonly class LoginRequestResponse
{
    public function __construct(
        public bool $success = false,
        public ?User $user = null,
    ) {
    }
}
