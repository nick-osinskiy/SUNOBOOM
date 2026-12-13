<form id="sb-server-logout" method="post" action="{{ route('logout', absolute: false) }}" style="position:fixed;right:12px;bottom:calc(76px + env(safe-area-inset-bottom));z-index:50;margin:0">
  @csrf
  <p data-logout-error role="alert" hidden style="padding:8px;color:#fff6fc;background:#291a2e"></p>
  <button type="submit" style="min-height:44px;padding:8px 14px;border:1px solid #b46b9e;border-radius:12px;color:#fff6fc;background:#291a2e;cursor:pointer">Выйти</button>
</form>
<script>
(() => {
  const form = document.getElementById('sb-server-logout');
  const button = form.querySelector('button');
  const notice = form.querySelector('[data-logout-error]');
  let submitting = false;

  form.addEventListener('submit', async event => {
    event.preventDefault();
    event.stopPropagation();
    if (submitting) return;
    submitting = true;
    button.disabled = true;
    button.textContent = 'Выход…';
    notice.hidden = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new URLSearchParams(new FormData(form)),
        headers: {Accept: 'application/json'},
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        signal: AbortSignal.timeout(15000),
      });
      if (response.status === 204 || response.status === 401) {
        window.location.replace('/login');
        return;
      }
      if (response.status === 419) {
        notice.textContent = 'Обнови страницу перед повторным выходом.';
      } else {
        notice.textContent = 'Выход не подтверждён. Попробуй ещё раз.';
      }
    } catch {
      notice.textContent = 'Выход не подтверждён. Попробуй ещё раз.';
    }
    notice.hidden = false;
    submitting = false;
    button.disabled = false;
    button.textContent = 'Выйти';
  });

  window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
  });
})();
</script>
