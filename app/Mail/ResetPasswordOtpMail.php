<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;

    public string $name;

    public int $expiry = 2;

    public function __construct(string $otp, string $name, int $expiry = 2)
    {
        $this->otp = $otp;
        $this->name = $name;
        $this->expiry = $expiry;
    }

    public function build(): static
    {
        return $this->subject('Reset Password')
            ->view('emails.reset-password-otp');
    }
}
