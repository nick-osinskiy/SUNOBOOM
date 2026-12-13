<?php

use App\Support\DecisionMail;
use App\Support\NewAccessRequestMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// This single image is already public in the GitHub Pages version.
Route::get('/brand/logo.png', function () {
    $path = storage_path('app/frontend/brand-logo.png');
    abort_unless(is_file($path), 404);

    return response()->file($path, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff'])
        ->setPublic()->setMaxAge(3600);
})->name('brand.logo');

Route::get('/access-request', function (Request $request) {
    return $request->user()
        ? redirect('/SUNOBOOM/')
        : response()->view('access-request')->header('Cache-Control', 'private, no-store');
})->name('access-request');

Route::post('/access-request', function (Request $request) {
    if ($request->user()) {
        return redirect('/SUNOBOOM/');
    }

    $data = $request->validate([
        'email' => ['required', 'string', 'email', 'max:254'],
        'password' => ['required', 'string', 'min:12', 'max:72', function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('Пароль слишком длинный или содержит недопустимый символ.');
            }
        }],
        'message' => ['nullable', 'string', 'max:500'],
    ], [
        'email.required' => 'Укажи почту, по которой с тобой можно связаться.',
        'email.email' => 'Проверь адрес электронной почты.',
        'password.required' => 'Придумай пароль для входа.',
        'password.min' => 'Пароль должен содержать не меньше 12 символов.',
        'password.max' => 'Пароль слишком длинный.',
        'email.max' => 'Адрес почты слишком длинный.',
        'name.max' => 'Имя должно быть не длиннее 100 символов.',
        'message.max' => 'Сообщение должно быть не длиннее 500 символов.',
    ]);

    // One request per address; never disclose whether the email is already known.
    $email = strtolower($data['email']);
    $created = DB::table('access_requests')->insertOrIgnore([
        'email' => $email,
        'requested_password_hash' => Hash::make($data['password']),
        'message' => $data['message'] ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($created === 1) {
        NewAccessRequestMail::sendForNewAddress($email);
    }

    return to_route('access-request')->with('access_request_sent', true);
})->middleware('throttle:6,10')->name('access-request.submit');

// The link proves mailbox access; typing the original password also prevents
// someone who filed a request using another person's address from using it.
Route::match(['GET', 'POST'], '/activate-access/{entry}/{version}', function (Request $request, int $entry, int $version) {
    if ($request->user()) {
        return redirect('/SUNOBOOM/');
    }

    $eligible = fn () => DB::table('access_requests')->where('id', $entry)
        ->where('decision_version', $version)->where('decision', 'approved')->whereNotNull('requested_password_hash');
    $row = $eligible()->first();
    abort_unless($row, 404, 'Ссылка больше не действует.');

    $render = fn (?string $message = null, int $status = 200) => response()->view('activate-access', compact('message'), $status, [
        'Cache-Control' => 'private, no-store',
        'Referrer-Policy' => 'no-referrer',
    ]);
    if ($request->isMethod('get')) {
        return $render();
    }

    $password = $request->input('password');
    if (! is_string($password) || strlen($password) > 72 || str_contains($password, "\0") || ! Hash::check($password, $row->requested_password_hash)) {
        return $render('Пароль не совпадает с паролем из заявки.', 422);
    }

    $activated = DB::transaction(function () use ($eligible, $row): bool {
        // Claim this exact approved version only once, and never replace an existing account.
        if ($eligible()->where('requested_password_hash', $row->requested_password_hash)->update(['requested_password_hash' => null]) !== 1) {
            return false;
        }
        return DB::table('users')->insertOrIgnore(['email' => $row->email, 'password' => $row->requested_password_hash]) === 1;
    }, 3);
    // An already-existing account keeps its original password and role.
    return to_route('login')->with('access_activated', $activated);
})->whereNumber(['entry', 'version'])->middleware(['signed:relative', 'throttle:12,5,access-activation:'])->name('access.activate');

Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::get('/main-menu.js', function (Request $request) {
        abort_unless($request->user()->is_admin, 403);

        $response = response()->file(resource_path('scripts/admin-menu.js'), [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    })->name('admin.main-menu-script');

    Route::get('/workspace.css', function (Request $request) {
        abort_unless($request->user()->is_admin, 403);

        $response = response()->file(resource_path('scripts/admin-workspace.css'), [
            'Content-Type' => 'text/css; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    })->name('admin.workspace-style');

    Route::get('/', function (Request $request) {
        abort_unless($request->user()->is_admin, 403);

        $counts = DB::table('access_requests')
            ->selectRaw('COUNT(*) AS total, COUNT(reviewed_at) AS reviewed')->first();

        return response()->view('admin-dashboard', [
            'newCount' => (int) $counts->total - (int) $counts->reviewed,
            'reviewedCount' => (int) $counts->reviewed,
        ])->header('Cache-Control', 'private, no-store');
    })->name('admin.dashboard');

    Route::get('/access-requests', function (Request $request) {
        abort_unless($request->user()->is_admin, 403);

        $inWorkspace = $request->header('X-Sunoboom-Workspace') === 'admin';
        $status = $request->query('status');
        if ($inWorkspace && $status === 'auto') {
            $hasNew = DB::table('access_requests')->whereNull('reviewed_at')->exists();
            $hasHistory = DB::table('access_requests')->whereNotNull('reviewed_at')->exists();
            $status = ! $hasNew && $hasHistory ? 'reviewed' : 'new';
        }
        $reviewed = $status === 'reviewed';
        $query = DB::table('access_requests');
        $reviewed ? $query->whereNotNull('reviewed_at') : $query->whereNull('reviewed_at');

        $entries = $query->latest($reviewed ? 'reviewed_at' : 'created_at')->orderByDesc('id')->simplePaginate(20)->withQueryString();
        $history = $reviewed ? DB::table('access_request_decision_history')
            ->whereIn('access_request_id', $entries->getCollection()->pluck('id'))
            ->orderByDesc('id')->get()->groupBy('access_request_id') : collect();

        $view = $inWorkspace ? 'admin-workspace-requests' : 'admin-requests';
        return response()->view($view, compact('reviewed', 'entries', 'history'))
            ->header('Vary', 'X-Sunoboom-Workspace')->header('Cache-Control', 'private, no-store');
    })->name('admin.access-requests');

    Route::post('/access-requests/{entry}/review', function (Request $request, int $entry) {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'decision.required' => 'Выбери действие: «Одобрить» или «Отклонить».',
            'decision.in' => 'Неизвестное решение.',
            'reason.required' => 'Укажи причину решения.',
            'reason.max' => 'Причина должна быть не длиннее 1000 символов.',
        ]);
        $updated = DB::table('access_requests')->where('id', $entry)->whereNull('reviewed_at')->update([
            'decision' => $data['decision'],
            'decision_reason' => $data['reason'],
            'decision_version' => 1,
            'notification_status' => 'pending',
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            abort_unless(DB::table('access_requests')->where('id', $entry)->exists(), 404);
            return to_route('admin.access-requests')->with('admin_status', 'По этой заявке уже принято решение.');
        }

        $usesActivation = DB::table('access_requests')->where('id', $entry)->whereNotNull('requested_password_hash')->exists();
        $message = $data['decision'] === 'approved'
            ? ($usesActivation ? 'Заявка одобрена. Аккаунт появится после активации по почте.' : 'Заявка одобрена. Чтобы выдать доступ, создай аккаунт.')
            : 'Заявка отклонена. Аккаунт не создан.';
        $status = DecisionMail::send($entry, 1);
        return to_route('admin.access-requests')->with('admin_status', $message.' '.DecisionMail::statusText($status));
    })->whereNumber('entry')->name('admin.access-requests.review');

    Route::post('/access-requests/{entry}/revise', function (Request $request, int $entry) {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'max:1000'],
            'version' => ['required', 'integer', 'min:0'],
        ], ['reason.required' => 'Укажи причину нового решения.']);
        $version = (int) $data['version'];
        $nextVersion = max(2, $version + 1);

        $updated = DB::transaction(function () use ($entry, $data, $version, $nextVersion): bool {
            $previous = DB::table('access_requests')->where('id', $entry)->lockForUpdate()->first();
            abort_unless($previous, 404);
            if ($previous->reviewed_at === null || (int) $previous->decision_version !== $version
                || $previous->decision === $data['decision'] || $previous->notification_status === 'sending') {
                return false;
            }

            $count = DB::table('access_requests')->where('id', $entry)->where('decision_version', $version)
                ->where(fn ($query) => $query->whereNull('notification_status')->orWhere('notification_status', '!=', 'sending'))
                ->update([
                    'decision' => $data['decision'],
                    'decision_reason' => $data['reason'],
                    'decision_version' => $nextVersion,
                    'notification_status' => 'pending',
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);
            if ($count !== 1) {
                return false;
            }

            DB::table('access_request_decision_history')->insert([
                'access_request_id' => $entry,
                'decision' => $previous->decision,
                'reason' => $previous->decision_reason,
                'notification_status' => $previous->notification_status,
                'decided_at' => $previous->reviewed_at,
            ]);
            return true;
        }, 3);

        $history = to_route('admin.access-requests', ['status' => 'reviewed']);
        if (! $updated) {
            return $history->with('admin_status', 'Решение не изменено. Обнови страницу и проверь статус заявки.');
        }

        $status = DecisionMail::send($entry, $nextVersion);
        return $history->with('admin_status', 'Решение изменено. '.DecisionMail::statusText($status));
    })->whereNumber('entry')->name('admin.access-requests.revise');

    Route::post('/access-requests/{entry}/delete', function (Request $request, int $entry) {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate([
            'confirm' => ['accepted'],
            'tab' => ['required', 'in:new,reviewed'],
        ], ['confirm.accepted' => 'Подтверди удаление заявки.']);

        // The foreign key deletes decision history with this row; no account is affected.
        $deleted = DB::table('access_requests')->where('id', $entry)->delete();
        return to_route('admin.access-requests', $data['tab'] === 'reviewed' ? ['status' => 'reviewed'] : [])
            ->with('admin_status', $deleted ? 'Заявка удалена из базы.' : 'Заявка уже удалена.');
    })->whereNumber('entry')->name('admin.access-requests.delete');

    Route::post('/access-requests/{entry}/resend', function (Request $request, int $entry) {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $status = DecisionMail::send($entry, (int) $data['version']);
        return to_route('admin.access-requests', ['status' => 'reviewed'])
            ->with('admin_status', DecisionMail::statusText($status));
    })->middleware('throttle:6,1')->whereNumber('entry')->name('admin.access-requests.resend');
});
