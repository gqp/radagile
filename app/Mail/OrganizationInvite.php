<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Invitation to join an organization; $registered picks the wording and link. */
class OrganizationInvite extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $organizationName,
        public string $role,
        public string $url,
        public bool $registered,
        public bool $inviteOnly = false,
    ) {}

    public function build(): static
    {
        return $this->subject("You've been invited to join {$this->organizationName} on Radagile")
            ->view('emails.organization_invite');
    }
}
