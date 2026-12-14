<?php

namespace App\Support;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

final class AccessMailTransport
{
    public static function send(string $recipient, string $subject, string $body, int $requestId, string $kind): string
    {
        if (config('mail.default') !== 'smtp' || ! config('mail.mailers.smtp.host')
            || ! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            return 'not_configured';
        }

        try {
            $mailer = Mail::mailer('smtp');
            $transport = $mailer->getSymfonyTransport();
            if ($transport instanceof EsmtpTransport && ! app()->environment(['local', 'testing'])) {
                $transport->setRequireTls(true);
            }
            $receipt = $mailer->raw($body, fn (Message $message) => $message->to($recipient)->subject($subject));
            return $receipt ? 'sent' : 'failed';
        } catch (Throwable $error) {
            Log::warning('SUNOBOOM access mail failed', [
                'request_id' => $requestId,
                'kind' => $kind,
                'error_type' => $error::class,
            ]);
            return 'failed';
        }
    }
}
