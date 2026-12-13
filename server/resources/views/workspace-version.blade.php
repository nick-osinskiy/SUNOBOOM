<style>
html[data-sb-private-version] .app > .side > .side-bottom,
html[data-sb-private-version] .app > .main > .sb-top-panel .top .sb-version-trigger{display:none!important}
.sb-private-version{
  border:0;background:none;color:var(--muted);font:inherit;font-size:.8rem;
  cursor:pointer;padding:8px 0;min-height:36px;box-shadow:none;
}
.sb-private-version:hover{color:var(--text);text-decoration:underline;text-underline-offset:3px}
.sb-private-version:focus-visible{outline:2px solid var(--pink);outline-offset:3px}
.sb-private-version-desktop{align-self:center;margin-top:auto}
.sb-private-version-mobile{display:none;margin:0 auto;min-height:44px}
@media(max-width:700px){.sb-private-version-mobile{display:block}}
</style>
<script>
(() => {
  const shellRoot = document.getElementById('app');
  if (!shellRoot) return;

  function createVersionButton(device) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'sb-version-trigger sb-private-version sb-private-version-' + device;
    button.setAttribute('aria-haspopup', 'dialog');
    button.title = 'История версий SUNOBOOM';
    return button;
  }

  const desktop = createVersionButton('desktop');
  const mobile = createVersionButton('mobile');

  function mountVersion() {
    const origin = shellRoot.querySelector('.app > .main > .sb-top-panel .top .sb-version-trigger');
    const value = origin?.textContent.trim();
    if (!value || !/^v\d+\.\d+(?:a\d*)?$/.test(value)) return;
    const oldCard = shellRoot.querySelector('.app > .side > .side-bottom');
    const footer = shellRoot.querySelector('.app > .main > .footer');
    if (!oldCard || !footer) return;

    for (const button of [desktop, mobile]) {
      if (button.textContent !== value) {
        button.textContent = value;
        button.setAttribute('aria-label', 'Версия SUNOBOOM ' + value.slice(1) + ', открыть историю обновлений');
      }
    }

    if (oldCard.nextElementSibling !== desktop) oldCard.after(desktop);
    if (footer.nextElementSibling !== mobile) footer.after(mobile);
    document.documentElement.dataset.sbPrivateVersion = '';
    const title = document.title.replace(/^SUNOBOOM(?:\s+v?\d+\.\d+(?:a\d*)?)?(?=\s|$)/, 'SUNOBOOM ' + value.slice(1));
    if (document.title !== title) document.title = title;
  }

  window.addEventListener('sunoboom:shell-rendered', mountVersion);
  // Legacy navigation also replaces the shell; do not move any Vue-owned nodes.
  new MutationObserver(mountVersion).observe(shellRoot, {childList: true, subtree: true});
  mountVersion();
})();
</script>
