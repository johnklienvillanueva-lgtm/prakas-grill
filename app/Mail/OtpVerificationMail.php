<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class OtpVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public Carbon $expiresAt,
        public string $purpose = 'verification',
    ) {
    }

    public function build(): static
    {
        $subject = $this->purpose === 'reset'
            ? 'Password reset verification code'
            : 'Your Prakas Grill verification code';

        return $this->subject($subject)
            ->view('emails.otp-verification')
            ->with([
                'code' => $this->code,
                'expiresAt' => $this->expiresAt,
                'purpose' => $this->purpose,
            ]);
    }
}
