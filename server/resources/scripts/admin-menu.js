/* Loaded only from the authenticated admin build. Navigation uses the existing
   Vue and native shell menu hosts without changing the static Pages bundle. */
(() => {
  'use strict';

  const hosts = '[data-sb-vue-sidebar], [data-sb-vue-mobile]';
  const label = 'Панель администратора';

  function mountAdminMenu() {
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
      button.addEventListener('click', () => window.location.assign('/admin'));
      host.append(button);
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
})();
