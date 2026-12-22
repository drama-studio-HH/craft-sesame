<?php

namespace thedrama\craftsesame\events;

/**
 * Dispatched after the login mail's HTML was rendered. Listeners can change `$template`.
 */
class ModifyTemplateEvent
{
    public function __construct(
        public string $template,
        public readonly ?string $token = null,
    ) {
    }
}
