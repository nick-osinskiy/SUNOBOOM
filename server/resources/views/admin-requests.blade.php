<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $showHistory ? 'История заявок' : ($showApproved ? 'Одобренные пользователи' : ($managingUsers ? 'Пользователи' : 'Заявки на доступ')) }} · SUNOBOOM</title>
<link rel="stylesheet" href="{{ route('admin.workspace-style', absolute: false) }}">
<style>@include('access-style')</style>
</head>
<body>
<main class="wide" data-sb-help-standalone data-sb-help-admin-topic="{{ $showHistory ? 'history' : (($showApproved || $managingUsers) ? 'approved' : 'requests') }}">
  @include('admin-navigation', ['activeSection' => 'requests'])
  <h1>{{ $showHistory ? 'История заявок' : ($showApproved ? 'Одобренные пользователи' : ($managingUsers ? 'Пользователи' : 'Заявки на доступ')) }}</h1>
  @include('admin-users-nav')
  @include($showHistory ? 'admin-access-history' : ($showApproved ? 'admin-approved-users' : ($managingUsers ? 'admin-grant-role' : 'admin-requests-card')))
</main>
<script defer src="{{ route('admin.main-menu-script', absolute: false) }}"></script>
@include('workspace-help')
</body>
</html>
