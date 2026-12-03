<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Email;

class EmailVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $firstName;
    public string $code;
    public int $expiresInMinutes;

    public function __construct(string $firstName, string $code, int $expiresInMinutes = 10)
    {
        $this->firstName = $firstName;
        $this->code = $code;
        $this->expiresInMinutes = $expiresInMinutes;
    }

    public function build(): self
    {
        $configuredFrom = (string) config('mail.from.address', '');
        $smtpUser = (string) config('mail.mailers.smtp.username', '');

        // Ensure Gmail SMTP never rejects or flags mismatched/default example.com From headers.
        $fromAddress = ($configuredFrom !== '' && $configuredFrom !== 'hello@example.com')
            ? $configuredFrom
            : ($smtpUser !== '' ? $smtpUser : 'habari@nahau.africa');

        $fromName = (string) (config('mail.from.name') ?: 'Nahau Africa');

        return $this->subject($this->code . ' is your Nahau Africa verification code')
            ->from($fromAddress, $fromName)
            ->view('mail.verification-code')
            ->text('mail.verification-code-text')
            ->with([
                'firstName' => $this->firstName,
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ])
            ->withSymfonyMessage(function (Email $message) {
                $message->getHeaders()->addTextHeader('X-Auto-Response-Suppress', 'OOF, AutoReply');
            });
    }
}
