<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/SUNOBOOM/'));

Route::get('/login', function (Request $request) {
    if ($request->user()) {
        return redirect('/SUNOBOOM/');
    }

    return response()->view('login')->header('Cache-Control', 'private, no-store');
})->name('login');

Route::post('/login', function (Request $request) {
    if ($request->user()) {
        return redirect('/SUNOBOOM/');
    }

    $data = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:72']);
    $email = strtolower($data['email']);
    $ipKey = 'sunoboom:login:ip:'.hash('sha256', (string) $request->ip());
    $userKey = 'sunoboom:login:user:'.hash('sha256', $email.'|'.$request->ip());
    if (RateLimiter::tooManyAttempts($userKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
        return response()->view('login', [
            'message' => 'Слишком много попыток. Подожди минуту и попробуй снова.',
            'email' => $email,
        ], 429)->header('Cache-Control', 'private, no-store');
    }
    if (! Auth::attempt(['email' => $email, 'password' => $data['password']])) {
        RateLimiter::hit($userKey, 60);
        RateLimiter::hit($ipKey, 60);
        return back()->withErrors(['email' => 'Не удалось войти. Проверь почту и пароль.'])->withInput(['email' => $email]);
    }

    RateLimiter::clear($userKey);
    $request->session()->regenerate();
    return redirect('/SUNOBOOM/');
})->name('login.submit');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return ($request->expectsJson() ? response()->noContent() : redirect()->route('login', status: 303))
        ->header('Cache-Control', 'private, no-store');
})->middleware('auth')->name('logout');

Route::get('/SUNOBOOM/{asset?}', function (Request $request, ?string $asset = null) {
    $root = realpath(storage_path('app/frontend'));
    abort_if($root === false, 503);

    $asset = $asset === null || $asset === '' ? 'index.html' : $asset;
    $types = [
        'html' => 'text/html; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8', 'json' => 'application/json',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'webp' => 'image/webp',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'ico' => 'image/x-icon', 'woff2' => 'font/woff2', 'woff' => 'font/woff',
        'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav',
    ];
    $ext = strtolower(pathinfo($asset, PATHINFO_EXTENSION));
    abort_unless(isset($types[$ext]) && ! preg_match('~(?:^|/)\.~', $asset), 404);
    $file = realpath($root.'/'.$asset);
    abort_unless($file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

    $headers = [
        'Content-Type' => $types[$ext],
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
    ];
    if ($asset === 'index.html') {
        $html = file_get_contents($file);
        abort_if($html === false, 503);
        $control = view('logout')->render().view('workspace-version')->render().view('workspace-help')->render();
        if ($request->user()->is_admin) {
            $control .= '<link rel="stylesheet" href="'.e(route('admin.workspace-style', absolute: false)).'">'
                .'<script defer src="'.e(route('admin.main-menu-script', absolute: false)).'"></script>';
        }
        $scope = substr(hash_hmac('sha256', (string) $request->user()->getAuthIdentifier(), config('app.key')), 0, 32);
        $head = '<base href="/SUNOBOOM/"><script>globalThis.SUNOBOOM_STORAGE_SCOPE="'. $scope .'";</script>';
        $html = preg_replace_callback('~<head(?:\s[^>]*)?>~i', fn ($match) => $match[0].$head, $html, 1);
        $html = preg_replace_callback('~</body>~i', fn () => $control.'</body>', $html, 1);
        return response($html, 200, $headers);
    }
    $response = response()->file($file, $headers);
    $response->headers->set('Cache-Control', 'private, no-store');
    return $response;
})->where('asset', '.*')->middleware('auth');

require __DIR__.'/access.php';
