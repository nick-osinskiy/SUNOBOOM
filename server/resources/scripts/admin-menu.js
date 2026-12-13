/* Loaded only from the authenticated admin build. Navigation uses the existing
   Vue and native shell menu hosts without changing the static Pages bundle. */
(() => {
  'use strict';

  // Back/forward restoration must not revive a previously opened standalone inbox
  // after logout or a role change. The app shell has its own restoration check.
  if (location.pathname.startsWith('/admin')) {
    window.addEventListener('pageshow', event => {
      if (event.persisted) window.location.reload();
    });
  }

  const hosts = '[data-sb-vue-sidebar], [data-sb-vue-mobile]';
  const label = 'Панель администратора';

  const inbox = '/admin/access-requests';
  let workspace;
  let activePath;
  let requestId = 0;
  let submitting = false;

  function inboxUrl(value) {
    const url = new URL(value, window.location.origin);
    return url.origin === location.origin && url.pathname === inbox ? url : null;
  }

  function attachWorkspace() {
    if (!workspace || workspace.isConnected) return;
    document.querySelector('main.main [data-sb-vue-page]')?.after(workspace);
  }

  function setMenuSelection(button) {
    if (workspace) {
      button.classList.add('active');
      button.setAttribute('aria-current', 'page');
    } else {
      button.classList.remove('active');
      button.removeAttribute('aria-current');
    }
  }

  function leaveWorkspace() {
    if (!workspace) return;
    workspace.remove();
    workspace = null;
    submitting = false;
    requestId++;
    delete document.documentElement.dataset.sbAdminSection;
    document.querySelectorAll('[data-sb-admin-menu]').forEach(setMenuSelection);
  }

  function showWorkspaceError(message, canRetry) {
    workspace.querySelector('[data-sb-admin-error]')?.remove();
    const notice = document.createElement('p');
    notice.dataset.sbAdminError = '';
    notice.setAttribute('role', 'alert');
    notice.textContent = message;
    if (canRetry) {
      const retry = document.createElement('a');
      retry.href = inbox;
      retry.textContent = 'Обновить заявки';
      notice.append(' ', retry);
    }
    workspace.prepend(notice);
  }

  async function loadWorkspace(url, options = {}) {
    const thisRequest = ++requestId;
    workspace.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, {
        ...options,
        credentials: 'same-origin',
        headers: { 'X-Sunoboom-Workspace': 'admin' },
      });
      if (thisRequest !== requestId || !workspace) return;
      const finalUrl = inboxUrl(response.url);
      if (!response.ok || !finalUrl) {
        showWorkspaceError(response.status === 403 || !finalUrl
          ? 'Не удалось открыть заявки. Проверь, что ты вошёл как администратор.'
          : 'Не удалось обновить заявки. Проверь состояние списка перед повторной отправкой.', true);
        return;
      }
      const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (thisRequest !== requestId || !workspace) return;
      const content = parsed.querySelector('[data-sb-embedded-admin]');
      if (!content) {
        showWorkspaceError('Не удалось загрузить раздел заявок.', true);
        return;
      }
      activePath = finalUrl;
      workspace.replaceChildren(document.importNode(content, true));
      const feedback = workspace.querySelector('[role="status"], [role="alert"]');
      const focus = feedback || workspace.querySelector('h1');
      focus?.setAttribute('tabindex', '-1');
      focus?.focus();
    } catch {
      if (thisRequest === requestId && workspace) {
        showWorkspaceError('Не удалось связаться с сервером. Проверь список перед повтором.', true);
      }
    } finally {
      if (requestId === thisRequest && workspace) workspace.removeAttribute('aria-busy');
    }
  }

  function openWorkspace() {
    if (workspace) {
      workspace.querySelector('h1')?.focus();
      return;
    }
    const contentHost = document.querySelector('main.main [data-sb-vue-page]');
    if (!contentHost) {
      window.location.assign(inbox);
      return;
    }
    workspace = document.createElement('section');
    workspace.className = 'sb-admin-workspace';
    workspace.setAttribute('aria-label', label);
    const loading = document.createElement('p');
    loading.setAttribute('role', 'status');
    loading.textContent = 'Загружаю заявки…';
    workspace.append(loading);
    contentHost.after(workspace);
    document.documentElement.dataset.sbAdminSection = '';
    document.querySelectorAll('[data-sb-admin-menu]').forEach(setMenuSelection);
    void loadWorkspace(inbox + '?status=auto');
  }

  document.addEventListener('click', event => {
    if (!workspace) return;
    const trigger = event.target.closest('button, a');
    if (!trigger) return;
    if (trigger.closest(hosts) && !trigger.hasAttribute('data-sb-admin-menu')) {
      leaveWorkspace();
      return;
    }
    if (!workspace.contains(trigger) || trigger.tagName !== 'A') return;
    const url = inboxUrl(trigger.href);
    if (!url) return;
    event.preventDefault();
    if (!submitting) void loadWorkspace(url);
  }, true);

  document.addEventListener('submit', async event => {
    const form = event.target;
    if (!workspace?.contains(form)) return;
    const action = new URL(form.action, location.origin);
    const filtering = form.hasAttribute('data-sb-request-filters') && inboxUrl(action.href);
    const grantsRole = action.pathname === '/admin/users/grant-admin';
    if (!filtering && (action.origin !== location.origin || (!grantsRole && !/^\/admin\/access-requests\/\d+\/(review|revise|resend|delete|note)$/.test(action.pathname)))) return;
    event.preventDefault();
    if (submitting) return;
    const submitter = event.submitter;
    const payload = new URLSearchParams(new FormData(form));
    submitting = true;
    if (submitter) submitter.disabled = true;
    try {
      if (filtering) {
        for (const [key, value] of payload) if (value.trim()) action.searchParams.set(key, value.trim());
        await loadWorkspace(action);
      } else {
        await loadWorkspace(action, { method: 'POST', body: payload, referrer: activePath?.href });
      }
    } finally {
      if (submitter) submitter.disabled = false;
      submitting = false;
    }
  });

  function mountAdminMenu() {
    attachWorkspace();
    for (const host of document.querySelectorAll(hosts)) {
      if (host.querySelector('[data-sb-admin-menu]')) continue;
      const mobile = host.hasAttribute('data-sb-vue-mobile');
      const button = document.createElement('button');
      button.type = 'button';
      button.dataset.sbAdminMenu = '';
      if (!mobile) button.className = 'nav-button';
      button.setAttribute('aria-label', label);
      button.title = label;

      const icon = document.createElement('span');
      icon.className = 'sb-vue-nav-icon';
      icon.setAttribute('aria-hidden', 'true');
      const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('width', '20');
      svg.setAttribute('height', '20');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '1.7');
      svg.setAttribute('stroke-linecap', 'round');
      svg.setAttribute('stroke-linejoin', 'round');
      const path = document.createElementNS(svg.namespaceURI, 'path');
      path.setAttribute('d', 'M12 22s7-3.4 7-10V5l-7-3-7 3v7c0 6.6 7 10 7 10z M9 12l2 2 4-4');
      svg.append(path);
      icon.append(svg);

      const text = document.createElement('span');
      text.className = 'sb-vue-nav-label';
      text.textContent = mobile ? 'Админ' : label;

      button.append(icon, text);
      button.addEventListener('click', openWorkspace);
      host.append(button);
      setMenuSelection(button);
    }
  }

  window.addEventListener('sunoboom:shell-rendered', mountAdminMenu);
  const adapter = window.SUNOBOOM_SHELL_ADAPTER;
  if (adapter?.installRenderer && !window.SUNOBOOM_SHELL?.active) {
    adapter.installRenderer((renderNative) => {
      const result = renderNative();
      mountAdminMenu();
      return result;
    });
  }
  mountAdminMenu();

  document.addEventListener('click', event => {
    const button = event.target.closest('button');
    const entry = button?.closest('[data-request-entry]');
    if (!entry) return;
    const controls = [...entry.querySelectorAll('button[aria-controls]')];
    const panels = [...entry.querySelectorAll('.sb-request-expanded .decision-form')];
    const row = entry.querySelector('.sb-request-expanded');
    const opener = controls.find(control => control.getAttribute('aria-expanded') === 'true');
    const close = button.hasAttribute('data-close-decision');
    if (!close && !controls.includes(button)) return;

    const panel = close ? button.closest('.decision-form') : document.getElementById(button.getAttribute('aria-controls'));
    if (!panel || !panels.includes(panel)) return;
    const open = !close && button !== opener;

    // Reset an unfinished form when navigating away from it.
    for (const section of panels) {
      if (!section.hidden) {
        section.querySelector('form')?.reset();
        const reason = section.querySelector('textarea');
        if (reason) reason.value = '';
      }
    }
    controls.forEach(control => control.setAttribute('aria-expanded', String(open && control === button)));
    panels.forEach(section => { section.hidden = !open || section !== panel; });
    row.hidden = !open;
    if (!open) {
      (opener || button).focus();
      return;
    }

    const outcome = panel.querySelector('[name="decision"]');
    if (button.dataset.decision && outcome) {
      outcome.value = button.dataset.decision;
      panel.querySelector('h2').textContent = outcome.value === 'approved' ? 'Одобрить заявку' : 'Отклонить заявку';
    } else if (outcome?.tagName === 'SELECT' && outcome.options.length === 2) {
      outcome.selectedIndex = 1;
    }
    (outcome?.tagName === 'SELECT' && !outcome.value ? outcome
      : panel.querySelector('textarea, h2[tabindex]'))?.focus();
  });
})();
