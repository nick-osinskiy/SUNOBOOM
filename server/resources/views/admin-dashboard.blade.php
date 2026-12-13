<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Панель администратора · SUNOBOOM</title>
<style>@include('access-style')</style>
</head>
<body>
<main class="wide">
  @include('admin-navigation', ['activeSection' => 'dashboard'])
  <h1>Панель администратора</h1>
  <p>Управление заявками на доступ к лаборатории SUNOBOOM.</p>
  <section aria-labelledby="admin-requests-title" class="admin-module">
    <h2 id="admin-requests-title">Заявки на доступ</h2>
    <div class="admin-counts">
      <a href="{{ route('admin.access-requests', absolute: false) }}">
        <strong>{{ $newCount }}</strong>
        <span>Новые заявки</span>
      </a>
      <a href="{{ route('admin.access-requests', ['status' => 'reviewed'], absolute: false) }}">
        <strong>{{ $reviewedCount }}</strong>
        <span>В истории</span>
      </a>
    </div>
    <p>Здесь можно принять решение, указать причину и вернуться к нему позже.</p>
    <a class="admin-primary" href="{{ route('admin.access-requests', absolute: false) }}">Открыть заявки</a>
  </section>
</main>
</body>
</html>
