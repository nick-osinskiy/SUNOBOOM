<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $showApproved ? 'Одобренные пользователи' : ($managingUsers ? 'Пользователи' : 'Заявки на доступ') }} · SUNOBOOM</title>
<link rel="stylesheet" href="{{ route('admin.workspace-style', absolute: false) }}">
<style>@include('access-style')</style>
</head>
<body>
<main class="wide">
  @include('admin-navigation', ['activeSection' => 'requests'])
  <h1>{{ $showApproved ? 'Одобренные пользователи' : ($managingUsers ? 'Пользователи' : 'Заявки на доступ') }}</h1>
  @include('admin-users-nav')
  @include($showApproved ? 'admin-approved-users' : ($managingUsers ? 'admin-grant-role' : 'admin-requests-card'))
</main>
<script defer src="{{ route('admin.main-menu-script', absolute: false) }}"></script>
</body>
</html>
