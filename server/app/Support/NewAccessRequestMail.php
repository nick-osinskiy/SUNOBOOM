<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class NewAccessRequestMail
{
    public static function sendForNewAddress(string $email): void
    {
        $entry = DB::table('access_requests')->where('email', $email)->first();
        if (! $entry) {
            return;
        }

        $recipient = self::administrator();
        $status = 'no_admin_address';
        if ($recipient !== null) {
            $url = rtrim((string) config('app.url'), '/').route('admin.access-requests', absolute: false);
            $body = "В SUNOBOOM поступила новая заявка на доступ.\n\n"
                ."Номер заявки: {$entry->public_number}\n"
                ."Почта заявителя: {$entry->email}\n"
                .($entry->name !== null ? "Имя: {$entry->name}\n" : '')
                .($entry->message !== null ? "\nСообщение заявителя:\n{$entry->message}\n" : '')
                ."\nОткрыть заявки в панели администратора:\n".$url;
            $status = AccessMailTransport::send($recipient, 'SUNOBOOM: новая заявка на доступ', $body, (int) $entry->id, 'new_request');
        }

        DB::table('access_requests')->where('id', $entry->id)->update(['admin_notice_status' => $status]);
    }

    private static function administrator(): ?string
    {
        $admins = User::query()->where('is_admin', true);
        $configured = strtolower(trim((string) config('mail.access_request_notify_address')));
        if ($configured !== '') {
            return (clone $admins)->where('email', $configured)->value('email');
        }

        $sender = strtolower(trim((string) config('mail.from.address')));
        if ($sender !== '' && (clone $admins)->where('email', $sender)->exists()) {
            return $sender;
        }

        $owner = (clone $admins)->where('is_owner', true)->limit(2)->pluck('email');
        if ($owner->count() === 1) {
            return $owner->first();
        }

        // Never guess a recipient if there is more than one eligible account.
        $candidates = $admins->limit(2)->pluck('email');
        return $candidates->count() === 1 ? $candidates->first() : null;
    }
}
