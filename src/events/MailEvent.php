<?php

namespace thedrama\craftsesame\events;

use thedrama\craftsesame\mail\LoginMail;

/**
 * Dispatched before the login mail is sent. Listeners can change `$mail`, e.g. its subject or recipients.
 */
class MailEvent
{
    public function __construct(
        public LoginMail $mail,
    ) {
    }
}
