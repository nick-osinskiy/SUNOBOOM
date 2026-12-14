<?php

use App\Http\Middleware\EnsureAdministrator;
use App\Models\User;
use App\Support\AccessRequestFilters;
use App\Support\AccessRequestHistory;
use App\Support\AccessRequestNumbers;
use App\Support\DecisionMail;
use App\Support\NewAccessRequestMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
        'password' => ['bail', 'required', 'string', 'min:8', 'max:72', function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('Пароль слишком длинный или содержит недопустимый символ.');
                return;
            }
            if (is_string($value) && (
                ! preg_match('/\p{Ll}/u', $value)
                || ! preg_match('/\p{Lu}/u', $value)
                || ! preg_match('/[\p{P}\p{S}]/u', $value)
            )) {
                $fail('Добавь в пароль строчную букву, заглавную букву и спецсимвол, например ! или ?.');
            }
        }],
        'message' => ['nullable', 'string', 'max:500'],
    ], [
        'email.required' => 'Укажи почту, по которой с тобой можно связаться.',
        'email.email' => 'Проверь адрес электронной почты.',
        'password.required' => 'Придумай пароль для входа.',
        'password.min' => 'Пароль должен содержать не меньше 8 символов.',
        'password.max' => 'Пароль слишком длинный.',
        'email.max' => 'Адрес почты слишком длинный.',
        'name.max' => 'Имя должно быть не длиннее 100 символов.',
        'message.max' => 'Сообщение должно быть не длиннее 500 символов.',
    ]);

    // One request per address; never disclose whether the email is already known.
    $email = strtolower($data['email']);
    $hash = Hash::make($data['password']);
    $created = DB::transaction(function () use ($email, $hash, $data): int {
        $number = AccessRequestNumbers::reserve();
        $created = DB::table('access_requests')->insertOrIgnore([
            'email' => $email,
            'public_number' => $number,
            'requested_password_hash' => $hash,
            'message' => $data['message'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($created !== 1) {
            // An address that already has a request must not consume a second number.
            DB::table('access_request_numbers')->where('number', $number)->delete();
        }
        return $created;
    }, 3);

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

Route::middleware(['auth', EnsureAdministrator::class])->prefix('admin')->group(function (): void {
    Route::get('/main-menu.js', function () {
        return response()->file(resource_path('scripts/admin-menu.js'), [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->name('admin.main-menu-script');

    Route::get('/workspace.css', function () {
        return response()->file(resource_path('scripts/admin-workspace.css'), [
            'Content-Type' => 'text/css; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->name('admin.workspace-style');

    Route::get('/', function () {
        $counts = DB::table('access_requests')
            ->selectRaw('COUNT(*) AS total, COUNT(reviewed_at) AS reviewed')->first();

        return response()->view('admin-dashboard', [
            'newCount' => (int) $counts->total - (int) $counts->reviewed,
            'reviewedCount' => (int) $counts->reviewed,
        ]);
    })->name('admin.dashboard');

    Route::get('/access-requests', function (Request $request) {
        $inWorkspace = $request->header('X-Sunoboom-Workspace') === 'admin';
        $view = $inWorkspace ? 'admin-workspace-requests' : 'admin-requests';
        $managingUsers = $request->query('section') === 'users';
        $showApproved = $request->query('section') === 'approved-users';
        $showHistory = $request->query('section') === 'history';
        if ($showHistory) {
            $historyFilters = AccessRequestFilters::parameters($request, false);
            $events = AccessRequestHistory::page($historyFilters);
            return response()->view($view, compact('managingUsers', 'showApproved', 'showHistory', 'events', 'historyFilters'))
                ->header('Vary', 'X-Sunoboom-Workspace');
        }
        if ($showApproved) {
            $approvedFilters = AccessRequestFilters::parameters($request, false);
            $query = DB::table('access_requests')->where('decision', 'approved')->whereNotNull('reviewed_at');
            AccessRequestFilters::apply($query, $approvedFilters);
            $approvedUsers = $query->select('email', 'name', 'public_number')
                ->selectRaw('CASE WHEN EXISTS (SELECT 1 FROM users WHERE users.email = access_requests.email) THEN 1 ELSE 0 END AS has_account')
                ->selectRaw('CASE WHEN EXISTS (SELECT 1 FROM users WHERE users.email = access_requests.email AND users.is_admin = ?) THEN 1 ELSE 0 END AS has_admin', [true])
                ->selectRaw('CASE WHEN requested_password_hash IS NULL THEN 0 ELSE 1 END AS can_activate')
                ->orderByDesc('reviewed_at')->orderByDesc('id')->paginate(20)
                ->appends(['section' => 'approved-users'] + $approvedFilters);
            return response()->view($view, compact('managingUsers', 'showApproved', 'showHistory', 'approvedUsers', 'approvedFilters'))
                ->header('Vary', 'X-Sunoboom-Workspace');
        }
        if ($managingUsers) {
            return response()->view($view, compact('managingUsers', 'showApproved', 'showHistory'))->header('Vary', 'X-Sunoboom-Workspace');
        }
        $status = $request->query('status');
        if ($inWorkspace && $status === 'auto') {
            $hasNew = DB::table('access_requests')->whereNull('reviewed_at')->exists();
            $hasHistory = DB::table('access_requests')->whereNotNull('reviewed_at')->exists();
            $status = ! $hasNew && $hasHistory ? 'reviewed' : 'new';
        }
        $reviewed = $status === 'reviewed';
        $query = DB::table('access_requests');
        $reviewed ? $query->whereNotNull('reviewed_at') : $query->whereNull('reviewed_at');

        $filters = AccessRequestFilters::parameters($request, $reviewed);
        AccessRequestFilters::apply($query, $filters);
        $entries = $query->latest($reviewed ? 'reviewed_at' : 'created_at')->orderByDesc('id')
            ->simplePaginate(20)->appends($filters);
        $history = $reviewed ? DB::table('access_request_decision_history')
            ->whereIn('access_request_id', $entries->getCollection()->pluck('id'))
            ->orderByDesc('id')->get()->groupBy('access_request_id') : collect();

        return response()->view($view, compact('reviewed', 'entries', 'history', 'filters', 'managingUsers', 'showApproved', 'showHistory'))
            ->header('Vary', 'X-Sunoboom-Workspace');
    })->name('admin.access-requests');

    Route::post('/users/grant-admin', function (Request $request) {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'confirm' => ['accepted'],
            'approved_number' => ['nullable', 'integer', 'between:10000,99999'],
        ], [
            'email.required' => 'Укажи почту существующего аккаунта.',
            'email.email' => 'Проверь адрес электронной почты.',
            'confirm.accepted' => 'Подтверди выдачу прав администратора.',
        ]);
        $email = mb_strtolower($data['email']);
        $fromApproved = isset($data['approved_number']);
        $view = ['section' => $fromApproved ? 'approved-users' : 'users'];
        if ($fromApproved) {
            $view += AccessRequestFilters::parameters($request, false);
            $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
            if ($page !== false) {
                $view['page'] = $page;
            }
        }
        $return = to_route('admin.access-requests', $view);
        if ($fromApproved && !DB::table('access_requests')->where('email', $email)
            ->where('public_number', $data['approved_number'])->where('decision', 'approved')
            ->whereNotNull('reviewed_at')->exists()) {
            return $return->withErrors(['email' => 'Одобренная заявка не найдена. Права не изменены.']);
        }
        $target = User::query()->where('email', $email)->first(['id', 'is_admin']);
        if (! $target) {
            return $return->withErrors(['email' => 'Аккаунт с такой почтой не найден.'])->withInput(['email' => $data['email']]);
        }
        $granted = User::query()->whereKey($target->id)->where('is_admin', false)->update(['is_admin' => true]);
        if ($granted === 1) {
            Log::notice('SUNOBOOM administrator role granted', ['admin_id' => $request->user()->id, 'account_id' => $target->id]);
        }
        return $return->with('admin_status', $granted === 1 ? 'Права администратора выданы.' : 'У этого пользователя уже есть права администратора.');
    })->middleware('throttle:8,1,role-grant:')->name('admin.users.grant-admin');

    Route::post('/access-requests/{entry}/review', function (Request $request, int $entry) {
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
            return to_route('admin.access-requests', AccessRequestFilters::parameters($request, false))->with('admin_status', 'По этой заявке уже принято решение.');
        }

        $usesActivation = DB::table('access_requests')->where('id', $entry)->whereNotNull('requested_password_hash')->exists();
        $message = $data['decision'] === 'approved'
            ? ($usesActivation ? 'Заявка одобрена. Аккаунт появится после активации по почте.' : 'Заявка одобрена. Чтобы выдать доступ, создай аккаунт.')
            : 'Заявка отклонена. Аккаунт не создан.';
        $status = DecisionMail::send($entry, 1);
        return to_route('admin.access-requests', AccessRequestFilters::parameters($request, false))->with('admin_status', $message.' '.DecisionMail::statusText($status));
    })->whereNumber('entry')->name('admin.access-requests.review');

    Route::post('/access-requests/{entry}/revise', function (Request $request, int $entry) {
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

        $history = to_route('admin.access-requests', AccessRequestFilters::parameters($request, true));
        if (! $updated) {
            return $history->with('admin_status', 'Решение не изменено. Обнови страницу и проверь статус заявки.');
        }

        $status = DecisionMail::send($entry, $nextVersion);
        return $history->with('admin_status', 'Решение изменено. '.DecisionMail::statusText($status));
    })->whereNumber('entry')->name('admin.access-requests.revise');

    Route::post('/access-requests/{entry}/note', function (Request $request, int $entry) {
        $data = $request->validate(['admin_note' => ['present', 'nullable', 'string', 'max:2000']], [
            'admin_note.max' => 'Заметка должна быть не длиннее 2000 символов.',
        ]);

        $note = $data['admin_note'];
        $reviewed = DB::transaction(function () use ($entry, $note): bool {
            $row = DB::table('access_requests')->where('id', $entry)->lockForUpdate()->first(['reviewed_at']);
            abort_unless($row, 404);

            // Do not edit the application, its decision, or any email notification.
            DB::table('access_requests')->where('id', $entry)->update(['admin_note' => $note]);
            return $row->reviewed_at !== null;
        }, 3);

        $view = AccessRequestFilters::parameters($request, $reviewed);
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
        if ($page !== false) {
            $view['page'] = $page;
        }
        return to_route('admin.access-requests', $view)->with([
            'admin_details_entry' => $entry,
            'admin_status' => $note === null ? 'Заметка удалена.' : 'Заметка сохранена.',
        ]);
    })->whereNumber('entry')->name('admin.access-requests.note');

    Route::post('/access-requests/{entry}/delete', function (Request $request, int $entry) {
        $data = $request->validate([
            'confirm' => ['accepted'],
            'tab' => ['required', 'in:new,reviewed'],
        ], ['confirm.accepted' => 'Подтверди удаление заявки.']);

        // The foreign key deletes decision history with this row; no account is affected.
        $deleted = DB::table('access_requests')->where('id', $entry)->delete();
        return to_route('admin.access-requests', AccessRequestFilters::parameters($request, $data['tab'] === 'reviewed'))
            ->with('admin_status', $deleted ? 'Заявка удалена из базы.' : 'Заявка уже удалена.');
    })->whereNumber('entry')->name('admin.access-requests.delete');

    Route::post('/access-requests/{entry}/resend', function (Request $request, int $entry) {
        $data = $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $status = DecisionMail::send($entry, (int) $data['version']);
        return to_route('admin.access-requests', AccessRequestFilters::parameters($request, true))
            ->with('admin_status', DecisionMail::statusText($status));
    })->middleware('throttle:6,1')->whereNumber('entry')->name('admin.access-requests.resend');
});
