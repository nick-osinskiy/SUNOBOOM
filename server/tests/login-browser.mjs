import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.SUNOBOOM_TEST_URL;
const email = process.env.SUNOBOOM_TEST_EMAIL;
const password = process.env.SUNOBOOM_TEST_PASSWORD;
const secondEmail = process.env.SUNOBOOM_TEST_SECOND_EMAIL;
const secondPassword = process.env.SUNOBOOM_TEST_SECOND_PASSWORD;
assert(origin && email && password && secondEmail && secondPassword, 'Set SUNOBOOM_TEST_* for two test accounts.');
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
try {
  const tab = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const app = '/SUNOBOOM/';
  const js = app + 'core/application-core.js';
  const get = (path) => tab.request.get(origin + path, { maxRedirects: 0 });
  const redirectPath = (response) => new URL(response.headers().location, origin).pathname;
  for (const path of [app, app + 'index.html', js]) {
    const response = await get(path);
    assert.equal(response.status(), 302);
    assert.equal(redirectPath(response), '/login');
  }
  const login = async (address, pass) => {
    await tab.getByLabel('Электронная почта').fill(address);
    await tab.getByLabel('Пароль').fill(pass);
    await tab.getByRole('button', { name: 'Войти', exact: true }).click();
  };
  await tab.goto(origin + app);
  assert.equal(new URL(tab.url()).pathname, '/login');
  const passwordLabel = tab.locator('label[for="password"]');
  const emailField = tab.getByLabel('Электронная почта');
  const passwordField = tab.getByLabel('Пароль');
  const emailBox = await emailField.boundingBox();
  const passwordBox = await passwordField.boundingBox();
  const labelBox = await passwordLabel.boundingBox();
  assert.equal(Math.round(labelBox.y - emailBox.y - emailBox.height), 7);
  const buttonBox = await tab.getByRole('button', { name: 'Войти', exact: true }).boundingBox();
  assert.equal(emailBox.height, 44);
  assert.equal(passwordBox.height, 44);
  assert.equal(Math.round(buttonBox.y - passwordBox.y - passwordBox.height), 40);
  assert.ok(buttonBox.height >= 48);
  const texturePath = '/assets/login-midnight-fabric.webp';
  const texture = await get(texturePath);
  assert.equal(texture.status(), 200);
  assert.match(texture.headers()['content-type'], /^image\/webp(?:;|$)/);
  assert.match(await tab.locator('body').evaluate((body) => getComputedStyle(body).backgroundImage), /login-midnight-fabric\.webp/);
  const accessUrl = new URL(await tab.getByRole('link', { name: 'Запросить доступ' }).getAttribute('href'), origin).href;
  for (const hasTouch of [false, true]) {
    const access = await browser.newPage({ viewport: { width: hasTouch ? 320 : 512, height: 742 }, isMobile: hasTouch, hasTouch });
    await access.goto(accessUrl);
    await access.getByRole('heading', { name: 'Запросить доступ' }).waitFor();
    assert.match(await access.locator('body').evaluate((body) => getComputedStyle(body).backgroundImage), /login-midnight-fabric/);
    const ae = await access.getByLabel('Электронная почта').boundingBox();
    const ap = await access.getByLabel('Пароль').boundingBox();
    const pl = await access.locator('label[for="password"]').boundingBox();
    const am = await access.getByRole('textbox', { name: /Сообщение/ }).boundingBox();
    const ab = await access.getByRole('button', { name: 'Отправить заявку' }).boundingBox();
    assert.equal(ae.height, hasTouch ? 44 : 40);
    assert.equal(ap.height, ae.height);
    assert.equal(Math.round(pl.y - ae.y - ae.height), 7);
    assert.ok(am.height >= 92);
    assert.equal(Math.round(ab.y - am.y - am.height), 40);
    assert.equal(await access.locator('body').evaluate((body) => body.scrollWidth), hasTouch ? 320 : 512);
    if (process.env.SUNOBOOM_FORM_PREVIEW) {
      await access.screenshot({ path: process.env.SUNOBOOM_FORM_PREVIEW + (hasTouch ? '-mobile.png' : '-desktop.png'), fullPage: true });
    }
    assert.equal(await access.getByLabel('Пароль').getAttribute('minlength'), '8');
    assert.match(await access.locator('#password-hint').innerText(), /От 8 символов/);
    if (!hasTouch) {
      const form = access.locator('form');
      const csrf = await form.locator('input[name="_token"]').getAttribute('value');
      const tooShort = await access.request.post(accessUrl, {
        headers: { Accept: 'application/json' },
        form: { _token: csrf, email: 'length-check@example.invalid', password: 'Moon!7z' },
      });
      assert.equal(tooShort.status(), 422);
      assert.match((await tooShort.json()).errors.password[0], /не меньше 8 символов/);
      const f = access.getByLabel('Пароль');
      for (const password of ['moon!zzz', 'MOON!ZZZ', 'MoonZzzz']) {
        await f.fill(password);
        assert.equal(await f.evaluate((input) => input.validity.patternMismatch), true);
        const bad = await access.request.post(accessUrl, {
          headers: { Accept: 'application/json' },
          form: { _token: csrf, email: 'length-check@example.invalid', password },
        });
        assert.equal(bad.status(), 422);
        assert.match((await bad.json()).errors.password[0], /строчную букву, заглавную букву и спецсимвол/);
      }
      await access.getByLabel('Электронная почта').fill('length-check@example.invalid');
      await f.fill('Moon!zzQ');
      assert.equal(await f.evaluate((input) => input.checkValidity()), true);
      await f.fill('Лунный!Я');
      assert.equal(await f.evaluate((input) => input.checkValidity()), true);
      await access.getByRole('button', { name: 'Отправить заявку' }).click();
      await access.getByRole('status').filter({ hasText: 'Заявка отправлена' }).waitFor();
    }
    await access.getByRole('link', { name: 'Вернуться ко входу' }).click();
    await access.waitForURL('**/login');
    await access.close();
  }
  assert.equal(await tab.getByRole('link', { name: /регистр/i }).count(), 0);
  assert.equal((await get('/register')).status(), 404);
  await login(email, 'incorrect-password-test');
  await tab.getByRole('alert').filter({ hasText: 'Не удалось войти' }).waitFor();
  await login(email, password);
  await tab.waitForURL(/\/SUNOBOOM(?:\/|#|$)/);
  await tab.waitForFunction(() => !!window.SUNOBOOM_CORE?.workspace);
  assert.match(await tab.title(), /SUNOBOOM/);
  const firstScope = await tab.evaluate(() => window.SUNOBOOM_STORAGE_SCOPE);
  assert.match(firstScope, /^[a-f0-9]{32}$/);
  const asset = await get(js);
  assert.equal(asset.status(), 200);
  assert.match(asset.headers()['content-type'], /javascript/);
  assert.match(asset.headers()['cache-control'], /no-store/);
  assert.equal((await get('/.env')).status(), 404);
  const noToken = await tab.request.post(origin + '/logout', { maxRedirects: 0 });
  assert.ok([403, 419].includes(noToken.status()));
  // A network or server failure must not make the logout button disappear.
  const logout = tab.getByRole('button', { name: 'Выйти', exact: true });
  assert.equal(await logout.evaluate(button => button.textContent.trim()), '');
  const profile = tab.getByRole('button', { name: 'Открыть личный кабинет' });
  assert.equal(await profile.evaluate(button => button.nextElementSibling?.id), 'sb-server-logout');
  const iconBox = await logout.boundingBox();
  assert.ok(iconBox && iconBox.x >= 0 && iconBox.x + iconBox.width <= 390);
  const footerVersion = tab.getByRole('button', { name: /^Версия SUNOBOOM .*историю обновлений/ });
  const checkVersion = async (position) => {
    await footerVersion.waitFor();
    const number = await footerVersion.textContent();
    assert.equal(number, 'v1.20a');
    assert.ok((await tab.title()).startsWith('SUNOBOOM ' + number.slice(1)));
    assert.equal(await tab.locator('.side-bottom:visible').count(), 0);
    assert.equal(await tab.locator('.top .sb-version-trigger:visible').count(), 0);
    assert.equal(await footerVersion.evaluate((button, selector) => !!button.closest(selector), position), true);
    if (position === 'aside.side') {
      const button = await footerVersion.boundingBox();
      const sidebar = await tab.locator(position).boundingBox();
      assert.ok(Math.abs(button.x + button.width / 2 - sidebar.x - sidebar.width / 2) < 2);
    }
  };
  await checkVersion('main.main');
  await tab.setViewportSize({ width: 1280, height: 900 });
  await checkVersion('aside.side');
  await footerVersion.click();
  const history = tab.getByRole('dialog', { name: /История версий/i });
  await history.waitFor();
  await history.getByRole('heading', { name: 'Мажорная версия 1', exact: true }).waitFor();
  await history.getByRole('heading', { name: 'Мажорная версия 0', exact: true }).waitFor();
  await history.getByRole('tab', { name: 'Минорные версии', exact: true }).click();
  await history.getByText('Первый закрытый альфа-выпуск', { exact: false }).waitFor();
  await history.getByText('Случайные уникальные пятизначные номера заявок', { exact: false }).waitFor();
  await history.getByRole('button', { name: /Закрыть историю версий/i }).click();
  await tab.locator('aside [data-nav="catalog"]').click();
  await checkVersion('aside.side');
  await tab.setViewportSize({ width: 390, height: 844 });
  await checkVersion('main.main');
  await tab.route(origin + '/logout', route => route.fulfill({ status: 503 }));
  await logout.click();
  await tab.getByRole('alert').filter({ hasText: 'Выход не подтверждён' }).waitFor();
  assert.equal(await logout.isEnabled(), true);
  assert.equal((await get(js)).status(), 200);
  await tab.unroute(origin + '/logout');
  const accepted = tab.waitForResponse(response => response.url() === origin + '/logout');
  await logout.click();
  assert.equal((await accepted).status(), 204);
  await tab.waitForURL(new RegExp('/login$'));
  assert.equal(redirectPath(await get(js)), '/login');
  await login(secondEmail, secondPassword);
  await tab.waitForURL(/\/SUNOBOOM(?:\/|#|$)/);
  assert.notEqual(await tab.evaluate(() => window.SUNOBOOM_STORAGE_SCOPE), firstScope);
  console.log('OK: protected app/assets, no registration, login errors, CSRF, logout, and separate browser storage');
} finally {
  await browser.close();
}
