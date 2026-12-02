<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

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
        $fromAddress = config('mail.from.address', 'habari@nahau.africa');
        $fromName = config('mail.from.name', 'Nahau Africa');

        return $this->subject('Your Nahau Africa Verification Code: ' . $this->code)
            ->from($fromAddress, $fromName)
            ->view('mail.verification-code')
            ->with([
                'firstName' => $this->firstName,
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ]);
    }
}
