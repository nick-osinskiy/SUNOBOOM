<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Вход в SUNOBOOM</title>
<style>
  :root{color-scheme:dark;font-family:system-ui,sans-serif;background:#100d17;color:#f9f4ff}
  *{box-sizing:border-box}
  body{min-height:100vh;min-height:100svh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 28% 14%,#3a183b 0,transparent 55%),#100d17}
  main{width:min(100%,420px);padding:clamp(24px,6vw,38px);background:#1c1627;border:1px solid #4b3653;border-radius:24px;box-shadow:0 22px 90px #08050b96}
  .brand{display:flex;align-items:center;gap:10px;font-size:.94rem;font-weight:800;letter-spacing:.1em}
  .mark{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;background:#fa70b0;color:#230c20;letter-spacing:normal;font-size:1.4rem}
  h1{font-size:clamp(1.65rem,6vw,2.1rem);margin:20px 0 8px;line-height:1.12}
  p{margin:0 0 24px;color:#cfbed8;line-height:1.45}
  label{display:block;margin:16px 0 6px;font-weight:650}
  input,button{width:100%;min-height:48px;border-radius:11px;font:inherit}
  input{padding:11px 13px;color:inherit;border:1px solid #715d78;background:#15101f;font-size:16px}
  button{margin-top:22px;border:0;background:#fa70b0;color:#230c20;font-weight:800;cursor:pointer}
  :focus-visible{outline:3px solid #fa8cc0;outline-offset:3px}
  [role=alert]{padding:10px 12px;margin:0;background:#3a1830;border:1px solid #a5507c;border-radius:10px;color:#ffd8e8}
</style>
</head>
<body>
<main>
  <div class="brand"><span class="mark" aria-hidden="true">♪</span> SUNOBOOM</div>
  <h1>Вход в лабораторию</h1>
  <p>Для участников SUNOBOOM. Доступ выдаёт администратор.</p>
  @if (isset($message) || $errors->any())
    <p id="login-error" role="alert">{{ $message ?? $errors->first() }}</p>
  @endif
  <form method="post" action="{{ route('login.submit', absolute: false) }}">
    @csrf
    <label for="email">Электронная почта</label>
    <input id="email" name="email" type="email" value="{{ $email ?? old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" required>
    <label for="password">Пароль</label>
    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
    <button type="submit">Войти</button>
  </form>
</main>
</body>
</html>
