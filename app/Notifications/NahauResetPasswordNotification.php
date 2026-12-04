<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class NahauResetPasswordNotification extends BaseResetPassword
{
    public ?string $returnTo;

    public function __construct(string $token, ?string $returnTo = null)
    {
        parent::__construct($token);
        $this->returnTo = $returnTo;
    }

    public function toMail($notifiable)
    {
        $params = [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ];

        if ($this->returnTo) {
            $params['return_to'] = $this->returnTo;
        }

        $resetUrl = url(route('password.reset', $params, false));
        $expiresIn = (int) config('auth.passwords.maanusers.expire', 60);

        $configuredFrom = (string) config('mail.from.address', '');
        $smtpUser = (string) config('mail.mailers.smtp.username', '');
        $fromAddress = ($configuredFrom !== '' && $configuredFrom !== 'hello@example.com')
            ? $configuredFrom
            : ($smtpUser !== '' ? $smtpUser : 'habari@nahau.africa');
        $fromName = (string) (config('mail.from.name') ?: 'Nahau Africa');

        return (new MailMessage)
            ->from($fromAddress, $fromName)
            ->subject('Reset Your Nahau Africa Password')
            ->view(['mail.password-reset', 'mail.password-reset-text'], [
                'firstName' => $notifiable->first_name ?? 'there',
                'resetUrl' => $resetUrl,
                'expiresIn' => $expiresIn,
            ]);
    }
}
