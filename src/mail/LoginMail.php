<?php

namespace thedrama\craftsesame\mail;

use CraftCms\Cms\Email\Mailables\CraftMailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The mail with the login link. Sent with the project's email settings (from address, mailer) for the current site.
 */
class LoginMail extends CraftMailable
{
    public function __construct(
        public string $body,
        string $subject,
    ) {
        $this->subject = $subject;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subject);
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->body);
    }
}
