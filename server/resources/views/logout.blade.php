<style>
#sb-server-logout{position:relative;flex:none;margin:0}
#sb-server-logout[hidden],#sb-server-logout [hidden]{display:none}
#sb-server-logout button:disabled{opacity:.65;cursor:wait}
#sb-server-logout [data-logout-error]{position:absolute;top:calc(100% + 8px);right:0;z-index:60;width:min(240px,80vw);margin:0;padding:10px 12px;border:1px solid var(--stroke,#715d78);border-radius:10px;background:var(--panel2,#291a2e);color:var(--text,#fff6fc);font-size:.875rem;white-space:normal}
@media(max-width:410px){
  html[data-sb-closed-app] .top .brand-mobile .sb-logo-lockup .sb-mobile-logo{width:min(110px,28vw);max-width:min(110px,28vw)}
}
</style>
<form id="sb-server-logout" method="post" action="{{ route('logout', absolute: false) }}" hidden>
  @csrf
  <button type="submit" class="sb-notice-bell" title="Выйти" aria-label="Выйти">
    <span class="sb-notice-bell-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M16 17l5-5-5-5m5 5H9m0-8H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/></svg>
    </span>
  </button>
  <p data-logout-error role="alert" hidden></p>
</form>
<script>
(() => {
  const form = document.getElementById('sb-server-logout');
  const button = form.querySelector('button');
  const notice = form.querySelector('[data-logout-error]');
  let submitting = false;

  function mountLogout() {
    const profile = document.querySelector('.top .top-right > .account-shortcut');
    if (!profile) return;
    if (profile.nextElementSibling !== form) profile.after(form);
    form.hidden = false;
  }

  document.documentElement.dataset.sbClosedApp = '';
  window.addEventListener('sunoboom:shell-rendered', mountLogout);
  document.addEventListener('DOMContentLoaded', mountLogout, { once: true });
  const app = document.getElementById('app');
  // Also remount if the legacy renderer replaces the header.
  if (app) new MutationObserver(mountLogout).observe(app, { childList: true, subtree: true });
  mountLogout();

  form.addEventListener('submit', async event => {
    event.preventDefault();
    event.stopPropagation();
    if (submitting) return;
    submitting = true;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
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
    button.removeAttribute('aria-busy');
  });

  window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
  });
})();
</script>
