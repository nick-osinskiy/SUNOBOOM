<?php

namespace App\Support;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

final class DecisionMail
{
    public static function statusText(?string $status): string
    {
        return match ($status) {
            'sent' => 'Письмо принято почтовым сервером.',
            'not_configured' => 'Письмо не отправлено: SMTP не настроен.',
            'failed' => 'Не удалось подтвердить отправку письма.',
            'pending', 'sending' => 'Отправка ещё не подтверждена.',
            default => 'Письмо не отправлялось.',
        };
    }

    public static function send(int $id, int $version): ?string
    {
        $row = DB::table('access_requests')->find($id);
        if (! $row || (int) $row->decision_version !== $version || $row->decision_reason === null || ! in_array($row->decision, ['approved', 'rejected'], true)) {
            return null;
        }

        // Claim exactly one attempt. Simultaneous requests cannot send the same decision twice.
        $claimed = DB::table('access_requests')->where('id', $id)
            ->where('decision_version', $version)
            ->whereIn('notification_status', ['pending', 'failed', 'not_configured'])
            ->update(['notification_status' => 'sending']);
        if ($claimed !== 1) {
            return DB::table('access_requests')->where('id', $id)->where('decision_version', $version)->value('notification_status');
        }

        $status = 'not_configured';
        if (config('mail.default') === 'smtp' && config('mail.mailers.smtp.host')
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            try {
                $mailer = Mail::mailer('smtp');
                $transport = $mailer->getSymfonyTransport();
                if ($transport instanceof EsmtpTransport && ! app()->environment(['local', 'testing'])) {
                    $transport->setRequireTls(true);
                }
                $approved = $row->decision === 'approved';
                $subject = $approved ? 'SUNOBOOM: заявка одобрена' : 'SUNOBOOM: заявка отклонена';
                if ($version > 1) {
                    $subject = 'SUNOBOOM: решение по заявке изменено';
                }
                $body = ($approved ? 'Твоя заявка на доступ к SUNOBOOM одобрена.' : 'Твоя заявка на доступ к SUNOBOOM отклонена.')
                    .($version > 1 ? " Это решение заменяет предыдущее." : '')
                    ."\n\nПричина: ".$row->decision_reason
                    .($approved ? "\n\nАдминистратор отдельно сообщит, как войти." : '');
                $receipt = $mailer->raw($body, fn (Message $message) => $message->to($row->email)->subject($subject));
                $status = $receipt ? 'sent' : 'failed';
            } catch (Throwable $error) {
                $status = 'failed';
                Log::warning('SUNOBOOM access-decision notice failed', [
                    'request_id' => $id,
                    'error_type' => $error::class,
                ]);
            }
        }
        DB::table('access_requests')->where('id', $id)->where('decision_version', $version)->update(['notification_status' => $status]);

        return $status;
    }
}
