<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        'name' => ['nullable', 'string', 'max:100'],
        'message' => ['nullable', 'string', 'max:500'],
    ], [
        'email.required' => 'Укажи почту, по которой с тобой можно связаться.',
        'email.email' => 'Проверь адрес электронной почты.',
        'email.max' => 'Адрес почты слишком длинный.',
        'name.max' => 'Имя должно быть не длиннее 100 символов.',
        'message.max' => 'Сообщение должно быть не длиннее 500 символов.',
    ]);

    // One request per address; never disclose whether the email is already known.
    DB::table('access_requests')->insertOrIgnore([
        'email' => strtolower($data['email']),
        'name' => $data['name'] ?? null,
        'message' => $data['message'] ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return to_route('access-request')->with('access_request_sent', true);
})->middleware('throttle:6,10')->name('access-request.submit');

Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::get('/access-requests', function (Request $request) {
        abort_unless($request->user()->is_admin, 403);

        $reviewed = $request->query('status') === 'reviewed';
        $query = DB::table('access_requests');
        $reviewed ? $query->whereNotNull('reviewed_at') : $query->whereNull('reviewed_at');

        return response()->view('admin-requests', [
            'reviewed' => $reviewed,
            'entries' => $query->latest($reviewed ? 'reviewed_at' : 'created_at')->orderByDesc('id')->simplePaginate(20)->withQueryString(),
        ])->header('Cache-Control', 'private, no-store');
    })->name('admin.access-requests');

    Route::post('/access-requests/{entry}/review', function (Request $request, int $entry) {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']], [
            'decision.required' => 'Выбери действие: «Одобрить» или «Отклонить».',
            'decision.in' => 'Неизвестное решение.',
        ]);
        $updated = DB::table('access_requests')->where('id', $entry)->whereNull('reviewed_at')->update([
            'decision' => $data['decision'],
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            abort_unless(DB::table('access_requests')->where('id', $entry)->exists(), 404);
            return to_route('admin.access-requests')->with('admin_status', 'По этой заявке уже принято решение.');
        }

        $message = $data['decision'] === 'approved'
            ? 'Заявка одобрена. Чтобы выдать доступ, создай аккаунт.'
            : 'Заявка отклонена. Аккаунт не создан.';
        return to_route('admin.access-requests')->with('admin_status', $message);
    })->whereNumber('entry')->name('admin.access-requests.review');
});
