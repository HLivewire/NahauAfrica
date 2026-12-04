<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $inviteUrl;
    public string $roleName;

    public function __construct(User $user, string $inviteUrl, string $roleName)
    {
        $this->user = $user;
        $this->inviteUrl = $inviteUrl;
        $this->roleName = $roleName;
    }

    public function build()
    {
        $subject = 'Invitation to Join Nahau Africa: ' . $this->roleName;
        $fromAddress = config('mail.from.address', 'habari@nahau.africa');
        $fromName = config('mail.from.name', 'Nahau Africa');

        return $this->subject($subject)
            ->from($fromAddress, $fromName)
            ->view('mail.user-invitation')
            ->text('mail.user-invitation-text')
            ->with([
                'user' => $this->user,
                'inviteUrl' => $this->inviteUrl,
                'roleName' => $this->roleName,
            ]);
    }
}
