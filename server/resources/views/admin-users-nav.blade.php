@if (auth()->user()->is_owner)
  <nav class="admin-bar" aria-label="Разделы панели администратора">
    <a href="{{ route('admin.access-requests', absolute: false) }}" @unless ($managingUsers) aria-current="page" @endunless>Заявки</a>
    <a href="{{ route('admin.access-requests', ['section' => 'users'], absolute: false) }}" @if ($managingUsers) aria-current="page" @endif>Пользователи</a>
  </nav>
@endif
