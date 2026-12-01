<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;

    public string $password;

    public function __construct(User $user, string $password)
    {
        $this->user = $user;
        $this->password = $password;
    }

    public function build(): static
    {
        return $this->subject('Welcome to WorkPulse')
            ->view('emails.user-welcome')
            ->with([
                'name' => $this->user->name,
                'code' => $this->user->userDetails?->code,
                'email' => $this->user->email,
                'password' => $this->password,
                'role' => $this->user->role?->name,
            ]);
    }
}
