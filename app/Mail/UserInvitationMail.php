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
        $subject = 'Invitation to Join Nahau Africa — ' . $this->roleName;
        $fromAddress = config('mail.from.address') ?: config('mail.mailers.smtp.username') ?: 'habari@nahau.africa';
        $fromName = config('mail.from.name', 'Nahau Africa');
        $logoPath = public_path('uploads/images/logo/broadcast_logo_footer.png');

        return $this->subject($subject)
            ->from($fromAddress, $fromName)
            ->replyTo($fromAddress, $fromName)
            ->view('mail.user-invitation')
            ->text('mail.user-invitation-text')
            ->with([
                'user' => $this->user,
                'inviteUrl' => $this->inviteUrl,
                'roleName' => $this->roleName,
                'logoPath' => is_file($logoPath) ? $logoPath : null,
            ]);
    }
}
