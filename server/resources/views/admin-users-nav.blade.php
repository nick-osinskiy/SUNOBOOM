<nav class="admin-bar" aria-label="Разделы панели администратора">
  <a href="{{ route('admin.access-requests', absolute: false) }}" @if (!$managingUsers && !$showApproved) aria-current="page" @endif>Заявки</a>
  <a href="{{ route('admin.access-requests', ['section' => 'approved-users'], absolute: false) }}" @if ($showApproved) aria-current="page" @endif>Одобренные пользователи</a>
  <a href="{{ route('admin.access-requests', ['section' => 'users'], absolute: false) }}" @if ($managingUsers) aria-current="page" @endif>Пользователи</a>
</nav>
