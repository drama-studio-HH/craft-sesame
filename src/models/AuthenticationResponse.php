<?php

namespace thedrama\craftsesame\models;

/**
 * Whether a login link can be used, with the reasons if not.
 */
final readonly class AuthenticationResponse
{
    /** @param array<array{message: string}> $errors */
    public function __construct(
        public bool $success = false,
        public array $errors = [],
        public ?string $redirectUrl = null,
    ) {
    }
}
