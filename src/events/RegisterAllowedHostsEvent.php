<?php

namespace thedrama\craftsesame\events;

/**
 * Dispatched before an email address is checked against the allowed hosts.
 * Listeners can change `$hosts`; an empty list allows every host.
 */
class RegisterAllowedHostsEvent
{
    /** @param string[] $hosts */
    public function __construct(
        public array $hosts = [],
        public readonly ?string $email = null,
    ) {
    }
}
