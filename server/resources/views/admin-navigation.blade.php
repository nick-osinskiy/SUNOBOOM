<header class="admin-header">
  @include('access-brand')
  <nav class="admin-nav admin-main-nav" aria-label="Панель администратора">
    <a href="{{ route('admin.dashboard', absolute: false) }}" @if ($activeSection === 'dashboard') aria-current="page" @endif>Обзор</a>
    <a href="{{ route('admin.access-requests', absolute: false) }}" @if ($activeSection === 'requests') aria-current="page" @endif>Заявки</a>
    <a href="/SUNOBOOM/">В лабораторию</a>
  </nav>
</header>
