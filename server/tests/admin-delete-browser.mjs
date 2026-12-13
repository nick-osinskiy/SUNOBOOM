import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.SUNOBOOM_TEST_URL;
const email = process.env.SUNOBOOM_ADMIN_EMAIL;
const password = process.env.SUNOBOOM_ADMIN_PASSWORD;
assert(origin && email && password, 'Set SUNOBOOM_TEST_URL and SUNOBOOM_ADMIN_*.');
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
try {
  const tab = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const applicant = 'admin-delete-browser@example.invalid';
  await tab.goto(origin + '/access-request');
  const csrf = await tab.locator('input[name="_token"]').inputValue();
  const created = await tab.request.post(origin + '/access-request', { form: { _token: csrf, email: applicant } });
  assert.equal(created.status(), 200);

  await tab.goto(origin + '/login');
  await tab.getByLabel('Электронная почта').fill(email);
  await tab.getByLabel('Пароль').fill(password);
  await tab.getByRole('button', { name: 'Войти', exact: true }).click();
  await tab.waitForURL(url => /^\/SUNOBOOM\/?$/.test(url.pathname));
  await tab.getByRole('button', { name: 'Панель администратора', exact: true }).click();
  const workspace = tab.locator('[data-sb-embedded-admin]');
  const card = workspace.locator('article').filter({ hasText: applicant });
  await card.getByText('Удалить заявку', { exact: true }).click();
  await card.getByRole('button', { name: 'Удалить из базы' }).click();
  assert.equal(await card.count(), 1);
  await card.getByRole('checkbox', { name: 'Подтверждаю удаление' }).check();
  await card.getByRole('button', { name: 'Удалить из базы' }).click();
  await workspace.getByRole('status').filter({ hasText: 'Заявка удалена из базы.' }).waitFor();
  assert.equal(await card.count(), 0);
  assert.match(new URL(tab.url()).pathname, /^\/SUNOBOOM\/?$/);

  await tab.getByRole('button', { name: 'Выйти', exact: true }).click();
  await tab.waitForURL(url => url.pathname === '/login');
  await tab.goto(origin + '/admin/access-requests');
  assert.equal(new URL(tab.url()).pathname, '/login');
  console.log('OK: inline admin deletion with confirmation, logout from admin workspace');
} finally {
  await browser.close();
}
