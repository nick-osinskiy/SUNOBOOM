import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.SUNOBOOM_TEST_URL;
const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || undefined});
try {
  async function login(email, password, width) {
    const tab = await browser.newPage({viewport:{width,height:820}, isMobile:width<700});
    await tab.goto(origin+'/login');
    assert.equal(await tab.getByRole('button', {name:'Подсказки по разделу'}).count(),0);
    await tab.getByLabel('Электронная почта').fill(email);
    await tab.getByLabel('Пароль').fill(password);
    await tab.getByRole('button',{name:'Войти',exact:true}).click();
    await tab.waitForURL(url=>/^\/SUNOBOOM\/?$/.test(url.pathname));
    await tab.locator('[data-sb-vue-shell]').waitFor();
    return tab;
  }
  async function open(tab, heading) {
    const trigger = tab.getByRole('button', {name:'Подсказки по разделу'});
    await trigger.click();
    const dialog = tab.getByRole('dialog',{name:heading,exact:true});
    await dialog.waitFor();
    assert.equal(await dialog.locator('ol > li').count(),3);
    const select = dialog.getByLabel('Выбрать тему');
    assert.ok(await select.isVisible());
    const arrow = dialog.locator('.sb-help-topic-arrow');
    const [field, icon] = await Promise.all([select.boundingBox(), arrow.boundingBox()]);
    assert.ok(field && icon, 'The chevron is visible inside the select');
    assert.ok(Math.abs((field.x + field.width) - (icon.x + icon.width) - 14) <= 1);
    assert.equal(await arrow.evaluate(node=>getComputedStyle(node).pointerEvents),'none');
    await tab.emulateMedia({forcedColors:'active'});
    assert.equal(await arrow.isVisible(),false);
    assert.equal(await select.evaluate(node=>getComputedStyle(node).appearance),'auto');
    await tab.emulateMedia({forcedColors:'none'});
    return dialog;
  }
  async function dismiss(tab, dialog) {
    await tab.keyboard.press('Escape');
    await dialog.waitFor({state:'hidden'});
    assert.equal(await tab.evaluate(()=>document.activeElement?.id),'sb-workspace-help-trigger');
  }
  const tab = await login(process.env.SUNOBOOM_TEST_EMAIL,process.env.SUNOBOOM_TEST_PASSWORD,320);
  for(const label of ['Подсказки по разделу','Открыть личный кабинет','Выйти']) {
    const bounds = await tab.getByRole('button',{name:label,exact:true}).boundingBox();
    assert.ok(bounds && bounds.x>=0 && bounds.x+bounds.width<=321,JSON.stringify({label,bounds}));
  }
  const guide = await open(tab,'С чего начать');
  const bounds = await guide.boundingBox();
  assert.ok(bounds && bounds.x>=0 && bounds.x+bounds.width<=320);
  assert.equal(await guide.locator('option[value="requests"]').count(),0);
  if (process.env.SUNOBOOM_HELP_QA_DIR) await tab.screenshot({path:process.env.SUNOBOOM_HELP_QA_DIR+'/help-mobile.png'});
  await guide.getByLabel('Выбрать тему').selectOption('tracks');
  await tab.locator('#sb-workspace-help').getByRole('heading',{name:'Паспорт трека',exact:true}).waitFor();
  const scrolling = tab.locator('#sb-workspace-help');
  await scrolling.evaluate(element=>{element.scrollTop=element.scrollHeight;});
  const close = await scrolling.getByRole('button',{name:'Закрыть подсказки'}).boundingBox();
  assert.ok(close && close.y >= bounds.y && close.y + close.height <= bounds.y + bounds.height);
  await dismiss(tab,scrolling);
  await tab.setViewportSize({width:1280,height:900});
  await tab.locator('aside [data-nav="studio"]').click();
  await tab.waitForURL(/#\/studio/);
  const draft = tab.getByLabel('Тема / история трека');
  await draft.fill('Тест: черновик должен сохраниться');
  const studio = await open(tab,'Suno Studio: Style и аранжировка');
  await studio.getByText('Проверь в аудиторе',{exact:true}).waitFor();
  if (process.env.SUNOBOOM_HELP_QA_DIR) await tab.screenshot({path:process.env.SUNOBOOM_HELP_QA_DIR+'/help-desktop.png'});
  await studio.getByRole('button',{name:'Закрыть подсказки'}).click();
  await studio.waitFor({state:'hidden'});
  assert.match(tab.url(),/#\/studio/);
  assert.equal(await draft.inputValue(),'Тест: черновик должен сохраниться');
  await tab.locator('aside [data-nav="producer"]').click();
  await tab.waitForURL(/#\/producer/);
  await dismiss(tab,await open(tab,'Мастер: работа над песней'));
  await tab.goto(origin+'/SUNOBOOM/#/account/tracks');
  await dismiss(tab,await open(tab,'Паспорт трека'));

  const admin = await login(process.env.SUNOBOOM_ADMIN_EMAIL,process.env.SUNOBOOM_ADMIN_PASSWORD,1280);
  await admin.getByRole('button',{name:'Панель администратора',exact:true}).click();
  const workspace = admin.locator('[data-sb-embedded-admin]');
  await workspace.waitFor();
  await dismiss(admin,await open(admin,'Админ-панель: заявки'));
  await workspace.getByRole('link',{name:'История заявок',exact:true}).click();
  await workspace.getByRole('heading',{name:'История заявок',exact:true}).waitFor();
  await dismiss(admin,await open(admin,'Админ-панель: история заявок'));
  await admin.goto(origin+'/admin/access-requests?section=approved-users');
  await dismiss(admin,await open(admin,'Админ-панель: пользователи'));
  console.log('OK: responsive help, topics, keyboard focus, real navigation and admin-only guides');
} finally {
  await browser.close();
}
