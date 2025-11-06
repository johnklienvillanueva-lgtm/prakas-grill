<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class LoginNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ?string $ipAddress = null,
        public ?Carbon $loggedInAt = null,
    ) {
        $this->ipAddress = $ipAddress ?: 'Unknown';
        $this->loggedInAt = $loggedInAt ?: Carbon::now();
    }

    public function build(): static
    {
        return $this->subject('Successful login to Prakas Grill POS')
            ->view('emails.login-notification')
            ->with([
                'user' => $this->user,
                'ipAddress' => $this->ipAddress,
                'loggedInAt' => $this->loggedInAt,
            ]);
    }
}
