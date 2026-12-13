import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.SUNOBOOM_TEST_URL;
const administrator = process.env.SUNOBOOM_ADMIN_EMAIL;
const password = process.env.SUNOBOOM_ADMIN_PASSWORD;
const member = process.env.SUNOBOOM_TEST_EMAIL;
assert(origin && administrator && password && member);
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
try {
  const tab = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await tab.goto(origin + '/login');
  await tab.getByLabel('Электронная почта').fill(administrator);
  await tab.getByLabel('Пароль').fill(password);
  await tab.getByRole('button', { name: 'Войти', exact: true }).click();
  await tab.waitForURL(url => /^\/SUNOBOOM\/?$/.test(url.pathname));
  await tab.getByRole('button', { name: 'Панель администратора', exact: true }).click();
  const workspace = tab.locator('[data-sb-embedded-admin]');
  await workspace.getByRole('link', { name: 'Одобренные пользователи', exact: true }).click();
  await workspace.getByRole('heading', { name: 'Одобренные пользователи', exact: true }).waitFor();
  const approvedNumber = process.env.SUNOBOOM_TEST_APPROVED_NUMBER;
  if (approvedNumber) {
    const approvedQuery = workspace.getByLabel('Поиск по одобренным');
    await approvedQuery.fill(approvedNumber);
    await approvedQuery.press('Enter');
    await workspace.getByText('Найдено: 1').waitFor();
    const table = workspace.getByRole('table', { name: 'Одобренные пользователи' });
    await table.getByRole('button', { name: 'Назначить администратором' }).click();
    await table.getByRole('heading', { name: 'Выдать права администратора?' }).waitFor();
    await table.getByRole('button', { name: 'Отмена' }).click();
    await table.getByRole('button', { name: 'Назначить администратором' }).click();
    await table.getByRole('checkbox', { name: 'Подтверждаю выдачу прав администратора' }).check();
    await table.getByRole('button', { name: 'Выдать права' }).click();
    await workspace.getByRole('status').filter({ hasText: 'Права администратора выданы.' }).waitFor();
    await table.getByRole('cell', { name: 'Администратор', exact: true }).waitFor();
    assert.equal(await approvedQuery.inputValue(), approvedNumber);
    assert.match(new URL(tab.url()).pathname, /^\/SUNOBOOM\/?$/);
    console.log('OK: approved users search and inline administrator grant');
  } else {
    await workspace.getByText('Одобренных пользователей пока нет.').waitFor();
    assert.match(new URL(tab.url()).pathname, /^\/SUNOBOOM\/?$/);
  await workspace.getByRole('link', { name: 'Пользователи', exact: true }).click();
  await workspace.getByRole('heading', { name: 'Пользователи', exact: true }).waitFor();
  await workspace.getByLabel('Почта существующего аккаунта').fill(member);
  await workspace.getByRole('checkbox', { name: 'Подтверждаю выдачу прав администратора' }).check();
  await workspace.getByRole('button', { name: 'Назначить администратором', exact: true }).click();
  await workspace.getByRole('status').filter({ hasText: 'Права администратора выданы.' }).waitFor();
  assert.match(new URL(tab.url()).pathname, /^\/SUNOBOOM\/?$/);
  console.log('OK: administrator grants role inside the admin workspace');
  }
} finally {
  await browser.close();
}
