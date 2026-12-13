import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.SUNOBOOM_TEST_URL;
const email = process.env.SUNOBOOM_ADMIN_EMAIL;
const password = process.env.SUNOBOOM_ADMIN_PASSWORD;
assert(origin && email && password, 'Set SUNOBOOM_TEST_URL and SUNOBOOM_ADMIN_*.');
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
try {
  const width = Number(process.env.SUNOBOOM_TEST_WIDTH || 1280);
  const tab = await browser.newPage({ viewport: { width, height: 900 }, isMobile: width < 700 });
  const applicant = `admin-delete-browser-${width}@example.invalid`;
  await tab.goto(origin + '/access-request');
  assert.equal(await tab.locator('input[name="name"]').count(), 0);
  await tab.getByLabel('Электронная почта').fill(applicant);
  await tab.getByLabel('Пароль', { exact: true }).fill('demo-Applicant-924!');
  await tab.getByRole('button', { name: 'Отправить заявку' }).click();
  await tab.getByRole('status').filter({ hasText: 'Заявка отправлена' }).waitFor();

  await tab.goto(origin + '/login');
  await tab.getByLabel('Электронная почта').fill(email);
  await tab.getByLabel('Пароль').fill(password);
  await tab.getByRole('button', { name: 'Войти', exact: true }).click();
  await tab.waitForURL(url => /^\/SUNOBOOM\/?$/.test(url.pathname));
  await tab.getByRole('button', { name: 'Панель администратора', exact: true }).click();
  const workspace = tab.locator('[data-sb-embedded-admin]');
  const table = workspace.getByRole('table', { name: 'Новые заявки' });
  const tableBox = await table.boundingBox();
  assert.ok(tableBox && tableBox.x >= 0 && tableBox.x + tableBox.width <= width);
  const card = table.locator('[data-request-entry]').filter({ hasText: applicant });
  const approve = card.getByRole('button', { name: 'Одобрить', exact: true });
  assert.equal(await approve.getAttribute('title'), 'Одобрить');
  assert.equal(await approve.evaluate(button => button.textContent.trim()), '');
  await approve.click();
  await card.getByLabel('Причина решения').fill('Черновик без отправки');
  await card.getByRole('button', { name: 'Отмена', exact: true }).click();
  assert.equal(await approve.getAttribute('aria-expanded'), 'false');
  const details = card.getByRole('button', { name: 'Подробности заявки' });
  await details.click();
  await card.getByText('Без сообщения').waitFor();
  const remove = card.getByRole('button', { name: 'Удалить заявку', exact: true });
  assert.equal(await remove.getAttribute('title'), 'Удалить заявку');
  await remove.click();
  await card.getByRole('button', { name: 'Удалить из базы' }).click();
  assert.equal(await card.count(), 1);
  await card.getByRole('checkbox', { name: 'Подтверждаю удаление' }).check();
  await card.getByRole('button', { name: 'Удалить из базы' }).click();
  await workspace.getByRole('status').filter({ hasText: 'Заявка удалена из базы.' }).waitFor();
  assert.equal(await card.count(), 0);
  assert.match(new URL(tab.url()).pathname, /^\/SUNOBOOM\/?$/);

  const profile = tab.getByRole('button', { name: 'Открыть личный кабинет' });
  assert.equal(await profile.evaluate(button => button.nextElementSibling?.id), 'sb-server-logout');
  const logout = tab.getByRole('button', { name: 'Выйти', exact: true });
  const iconBox = await logout.boundingBox();
  assert.ok(iconBox && iconBox.x >= 0 && iconBox.x + iconBox.width <= width);
  await logout.click();
  await tab.waitForURL(url => url.pathname === '/login');
  await tab.goto(origin + '/admin/access-requests');
  assert.equal(new URL(tab.url()).pathname, '/login');
  console.log('OK: inline admin deletion with confirmation, logout from admin workspace');
} finally {
  await browser.close();
}
