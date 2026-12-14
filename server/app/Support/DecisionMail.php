<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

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

        $approved = $row->decision === 'approved';
        $subject = $approved ? 'SUNOBOOM: заявка одобрена' : 'SUNOBOOM: заявка отклонена';
        if ($version > 1) {
            $subject = 'SUNOBOOM: решение по заявке изменено';
        }
        $body = ($approved ? 'Твоя заявка на доступ к SUNOBOOM одобрена.' : 'Твоя заявка на доступ к SUNOBOOM отклонена.')
            .($version > 1 ? ' Это решение заменяет предыдущее.' : '')
            ."\n\nНомер заявки: ".$row->public_number
            ."\nПричина: ".$row->decision_reason;
        if ($approved && $row->requested_password_hash !== null) {
            $link = rtrim((string) config('app.url'), '/').URL::temporarySignedRoute('access.activate', now()->addDays(7), [
                'entry' => $id, 'version' => $version,
            ], absolute: false);
            $body .= "\n\nЧтобы активировать аккаунт, открой ссылку в течение 7 дней и введи пароль из заявки:"
                ."\n".$link."\n\nЕсли ты не подавал заявку, проигнорируй это письмо.";
        } elseif ($approved) {
            $body .= "\n\nАдминистратор отдельно сообщит, как войти.";
        }
        $status = AccessMailTransport::send($row->email, $subject, $body, $id, 'decision');
        DB::table('access_requests')->where('id', $id)->where('decision_version', $version)->update(['notification_status' => $status]);

        return $status;
    }
}
