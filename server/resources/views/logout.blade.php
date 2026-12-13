<form method="post" action="{{ route('logout', absolute: false) }}" style="position:fixed;right:12px;bottom:calc(76px + env(safe-area-inset-bottom));z-index:50;margin:0">
  @csrf
  @if (auth()->user()->is_admin)
    <a href="{{ route('admin.dashboard', absolute: false) }}" style="display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border:1px solid #b46b9e;border-radius:12px;color:#fff6fc;background:#291a2e">Панель администратора</a>
  @endif
  <button type="submit" style="min-height:44px;padding:8px 14px;border:1px solid #b46b9e;border-radius:12px;color:#fff6fc;background:#291a2e;cursor:pointer">Выйти</button>
</form>
