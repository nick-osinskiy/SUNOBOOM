<style>
#sb-workspace-help-trigger{flex:0 0 auto;min-width:36px;min-height:36px;font:inherit;font-weight:800;line-height:1}
#sb-workspace-help-trigger[hidden]{display:none}
#sb-workspace-help{box-sizing:border-box;width:min(660px,calc(100% - 24px));max-height:min(86vh,720px);max-height:min(86dvh,720px);padding:0;overflow:auto;margin:auto;color:var(--text,#fff5fa);background:var(--panel2,#21192b);border:1px solid var(--stroke,#715d78);border-radius:18px;box-shadow:0 24px 76px #0007;text-align:left;font:inherit}
#sb-workspace-help::backdrop{background:#080611ab}
#sb-workspace-help header{position:sticky;top:0;z-index:1;background:var(--panel2,#21192b);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:20px 22px 14px;border-bottom:1px solid var(--stroke,#715d78)}
#sb-workspace-help .sb-help-kicker{font-size:.83rem;color:var(--muted,#d0c0d9);margin:0 0 5px}
#sb-workspace-help h2{margin:0;font-size:clamp(1.15rem,4vw,1.5rem);color:inherit}
#sb-workspace-help button{margin:0}
#sb-workspace-help .sb-help-close{min-width:44px;min-height:44px;border:1px solid var(--stroke,#715d78);border-radius:10px;background:transparent;color:inherit;font-size:1.35rem;line-height:1;cursor:pointer;padding:0}
#sb-workspace-help :focus-visible,#sb-workspace-help-trigger:focus-visible{outline:2px solid var(--pink,#e38ed0);outline-offset:3px}
#sb-workspace-help .sb-help-body{padding:15px 22px 22px;line-height:1.55}
#sb-workspace-help label{display:block;margin:0 0 5px;font-size:.88rem;font-weight:700;color:inherit}
#sb-workspace-help .sb-help-topic-field{position:relative}
#sb-workspace-help select{appearance:none;width:100%;min-height:44px;font:inherit;color:inherit;background:var(--panel,#1a1524);border:1px solid var(--stroke,#715d78);border-radius:10px;padding:5px 9px;padding-inline-end:40px}
#sb-workspace-help .sb-help-topic-arrow{position:absolute;inset-inline-end:14px;inset-block-start:50%;transform:translateY(-50%);width:14px;height:14px;pointer-events:none}
@media(forced-colors:active){
  #sb-workspace-help select{appearance:auto;padding-inline-end:9px}
  #sb-workspace-help .sb-help-topic-arrow{display:none}
}
#sb-workspace-help .sb-help-intro{margin:14px 0 10px;color:inherit}
#sb-workspace-help ol{margin:0;padding-left:1.55em}
#sb-workspace-help li+li{margin-top:10px}
#sb-workspace-help li strong{display:block}
#sb-workspace-help .sb-help-example{margin:17px 0 0;border-left:3px solid var(--pink,#e38ed0);padding:5px 12px;color:inherit}
#sb-workspace-help .sb-help-example strong{display:block}
@media(max-width:410px){
  html[data-sb-closed-app] .top .brand-mobile .sb-logo-lockup .sb-mobile-logo{width:min(95px,24vw);max-width:min(95px,24vw)}
  #sb-workspace-help header,#sb-workspace-help .sb-help-body{padding-left:15px;padding-right:15px}
}
</style>
<button id="sb-workspace-help-trigger" type="button" class="sb-notice-bell" title="Как работать в этом разделе" aria-label="Подсказки по разделу" aria-haspopup="dialog" aria-controls="sb-workspace-help" hidden>?</button>
<dialog id="sb-workspace-help" aria-labelledby="sb-workspace-help-title">
  <header>
    <div><p class="sb-help-kicker">Подсказки SUNOBOOM</p><h2 id="sb-workspace-help-title"></h2></div>
    <form method="dialog"><button class="sb-help-close" type="submit" aria-label="Закрыть подсказки" autofocus>×</button></form>
  </header>
  <div class="sb-help-body">
    <label for="sb-workspace-help-topic">Выбрать тему</label>
    <div class="sb-help-topic-field">
      <select id="sb-workspace-help-topic"></select>
      <svg class="sb-help-topic-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
        <path d="m3.5 6 4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <p class="sb-help-intro"></p>
    <ol></ol>
    <p class="sb-help-example"><strong></strong><span></span></p>
  </div>
</dialog>
<script>
(() => {
  const topics = {
    home: ['С чего начать', 'На первом треке удобно идти по этапам: идея, текст, звучание, запись, паспорт.',
      [
        ['Сохрани идею', 'Открой «Идеи песен» или «Мои идеи». Укажи, кто герой, что с ним происходит и какой фразой начинается припев.'],
        ['Подготовь текст и звук', 'Проверь текст в редакторе песенной поэзии, а описание жанра, вокала и инструментов собери в Suno Studio.'],
        ['Свяжи материалы', 'Заведи рабочую карточку в «Мастере». После генерации в Suno выбери дубль и запиши ссылку на него в паспорте трека.'],
      ], ['Первый черновик', 'Одна идея, один Style-промпт и два дубля уже дают материал для осознанного выбора.']],
    catalog: ['Академия и выбор жанра', 'Используй Академию, чтобы перевести «хочу вот такое звучание» в конкретные признаки.',
      [
        ['Найди жанр', 'Открой его карточку и в обзоре сравни ритм, темп, тембры и типичные инструменты.'],
        ['Выбери отправную точку', 'На вкладках «Идеи песен» и «Промпты Suno» можно найти пример. Сохрани подходящий вариант в личную библиотеку или передай в Studio.'],
        ['Назови отличия', 'Оставь основные признаки жанра и реши, что изменишь именно в этой песне: вокал, темп или подачу припева.'],
      ], ['Пример', 'Для камерного инди-попа начни с близкого голоса и фортепиано. Полный состав можно оставить на припев.']],
    ideas: ['Идеи, текст и ударения', 'Храни исходный текст отдельно от рабочих Lyrics с подсказками для исполнения.',
      [
        ['Начни с идеи или готового текста', 'В «Моих идеях» нажми «Импорт текста», если Lyrics уже готовы. Вставь их вместе с вокальными тегами или перетащи TXT. Style и чистый текст можно сохранить отдельно.'],
        ['Проверь звучание текста', 'В редакторе песенной поэзии посмотри слоги, рифмы и ударения. Прочитай куплет вслух: проверка подсказок не заменяет живую читку.'],
        ['Разметь рабочую копию', 'Добавь [Verse], [Chorus] и нужные теги исполнения. Перед публикацией используй чистый текст без служебных тегов.'],
      ], ['Пример', '«Ты оставила свет на кухне» может стать первой строкой припева. Во втором куплете добавь новую деталь, а не пересказывай первый.']],
    studio: ['Suno Studio: Style и аранжировка', 'Style описывает звучание, Lyrics содержат слова и разметку секций. Запись генерируется отдельно в Suno.',
      [
        ['Собери Style или добавь готовые материалы', 'Укажи жанр, темп, голос и инструменты. Если Lyrics и Style уже есть, нажми «Импорт текста». Загруженные материалы появятся отдельно и не заменят промпт конструктора.'],
        ['Разложи песню по блокам', 'В визуальном аранжировщике настрой секции, энергию и переходы. Перед переносом проверь предпросмотр Lyrics и Style, чтобы не задублировать подсказки.'],
        ['Проверь в аудиторе', 'Убери повторы и противоречия, уложись в 1000 символов. Замечания относятся к тексту промпта, а не к качеству будущей записи.'],
      ], ['Пример Style', 'Russian-language indie pop, 92 BPM, warm male vocal, close piano in verses, fuller drums and harmonies in the chorus.']],
    mixer: ['Жанровый миксер', 'Смешивай жанры, когда можешь назвать вклад каждого: например, ритм одного и вокальную подачу другого.',
      [
        ['Выбери основу', 'Добавь ведущий жанр и близкое направление. Пропорции показывают замысел, а не гарантированную долю звучания.'],
        ['Проверь предпросмотр', 'Сверь темп и вокал. Если указания спорят между собой, оставь то, что важнее для трека.'],
        ['Сохрани эксперимент', 'В «Моих промптах» подпиши, что менялось. Для следующего дубля меняй только одну пропорцию или один параметр.'],
      ], ['Пример', '80% инди-попа и 20% соула: поп-структура остаётся основой, соул добавляет характер вокалу.']],
    producer: ['Мастер: работа над песней', 'Одна рабочая карточка связывает этапы и материалы одной песни.',
      [
        ['Создай или открой карточку', 'Начни с существующей идеи, песни или паспорта. Если песня уже связана, открой ту же карточку вместо создания дубля.'],
        ['Отмечай этапы по результату', 'Поставь «Готово» только если есть результат: утверждённый текст, сохранённая аранжировка или выбранная запись. Оставь заметку о следующем действии.'],
        ['Сохрани снимок аранжировки', 'Снимок хранит план для этой песни. Его восстановление заменяет общий черновик Studio, поэтому сначала сохрани другой незаконченный план.'],
      ], ['Пример заметки', 'Дубль A выбран за чёткую дикцию. Дальше сверить обложку и приложить финальный мастер.']],
    songs: ['Записи и сравнение A/B', 'Сравнивай дубли по задаче песни, а не по громкости или одному удачному эффекту.',
      [
        ['Подпиши версии', 'Добавь дубли в карточку песни и укажи, что изменилось: темп, вокал, аранжировка или текст.'],
        ['Прослушай один фрагмент', 'Открой сравнение A/B. Сверь один и тот же переход при похожей громкости, затем послушай финал.'],
        ['Зафиксируй выбор', 'Запиши причину выбора и сохрани отдельную копию финального аудио. JSON-экспорт рабочего кабинета не содержит локальных аудиофайлов.'],
      ], ['Пример', 'В A главная строка слышна сразу; в B её заглушают гармонии. Если смысл текста главный, сохрани A.']],
    tracks: ['Паспорт трека', 'Паспорт хранит сведения о конкретной песне и ссылки на материалы для выпуска.',
      [
        ['Заполни основу', 'Укажи название, исполнителя, жанр и этап. Свяжи проект, ДНК, идею и промпт, если они уже сохранены.'],
        ['Добавь материалы', 'Вставь HTTPS-ссылки на выбранную запись и обложку. Заполни авторов и дистрибьютора. ISRC вноси после присвоения.'],
        ['Сверь дату', 'Расчёт +7 дней от передачи дистрибьютору нужен для планирования. Если дата утверждена площадкой или дистрибьютором, установи её вручную.'],
      ], ['Перед отправкой', 'Открой ссылки, сверь кредиты и проверь, что указан финальный дубль. Сам паспорт релиз не отправляет.']],
    artists: ['Проекты и ДНК артиста', 'Проект собирает песни и заметки; ДНК фиксирует узнаваемое звучание, которое повторяется из трека в трек.',
      [
        ['Создай проект', 'В «Моих проектах» собери песни будущего сингла или EP. По возможности используй одно написание имени артиста.'],
        ['Зафиксируй постоянное', 'В «ДНК артиста» опиши голос, язык, жанровую основу и диапазон BPM. Укажи дополнительные требования, если они важны для всех песен.'],
        ['Оставь место отдельной песне', 'Инструмент, темп конкретной записи и детали припева храни в её Style и паспорте.'],
      ], ['Пример', 'В ДНК: русский язык, спокойный мужской вокал, 88–98 BPM. В Style песни: 92 BPM, пиано и ударные, входящие в припеве.']],
    account: ['Кабинет и резервные копии', 'Закрытый вход управляет доступом. Творческие материалы не синхронизируются между компьютерами автоматически.',
      [
        ['Разложи материалы', 'Пользуйся «Моими идеями» для сюжетов, «Моими промптами» для Style и паспортом для финальной записи и её сведений.'],
        ['Сделай копию', 'В личном кабинете выбери «Экспорт данных». JSON сохрани вместе с отдельными копиями аудио и обложек.'],
        ['Переноси с проверкой', 'Перед импортом сделай копию данных на принимающей стороне. После импорта открой хотя бы одну идею, промпт и паспорт.'],
      ], ['Если кабинет пуст', 'Сверь адрес сайта, профиль браузера и аккаунт. Не очищай данные браузера до экспорта.']],
@if (auth()->user()?->is_admin)
    requests: ['Админ-панель: заявки', 'Решение по заявке и состояние аккаунта проверяются отдельно.',
      [
        ['Найди и проверь', 'Введи пятизначный номер, email или фрагмент текста. Открой подробности; внутренняя заметка предназначена только для администраторов.'],
        ['Прими решение', 'Нажми значок одобрения или отказа, напиши причину и подтверди. Если почта настроена, заявитель получит решение письмом.'],
        ['Проверь активацию', 'Одобрение отправляет ссылку на активацию для новой заявки с паролем. В «Одобренных пользователях» видно, создан ли аккаунт.'],
      ], ['Причина для письма', '«Доступ согласован. Для первого входа активируйте аккаунт по ссылке из письма».']],
    approved: ['Админ-панель: пользователи', 'Раздел показывает одобренные заявки и состояние связанных аккаунтов.',
      [
        ['Найди человека', 'Ищи по номеру заявки или фрагменту почты. Проверь, создан аккаунт или только ожидается активация.'],
        ['Проверь роль', 'Значок щита рядом с созданным обычным аккаунтом позволяет выдать права администратора. Убедись, что это нужный email, и подтверди.'],
        ['Разделяй действия', 'Удаление заявки не удаляет аккаунт. Не используй удаление заявки, если задача заключается в изменении доступа.'],
      ], ['Когда щита нет', 'Проверь, что аккаунт уже создан, у него ещё нет роли администратора и ты вошёл как администратор.']],
    history: ['Админ-панель: история заявок', 'Здесь видны подачи, решения и предыдущие решения после пересмотров.',
      [
        ['Найди одну заявку', 'Введи её пятизначный номер. Сравни события по порядку: новые строки отображаются выше.'],
        ['Сверь причину и дату', 'Учитывай, какое решение было предыдущим. Чтобы пересмотреть текущее, вернись во вкладку «Заявки».'],
        ['Не путай с архивом', 'При полном удалении исчезает и история заявки. Ранее созданный аккаунт остаётся.'],
      ], ['Пример', 'Если сначала был отказ, а затем одобрение, найди обе строки по одному номеру. Состояние аккаунта проверь во вкладке «Одобренные пользователи».']],
@endif
  };
  const aliases = new Map(Object.entries({
    detail:'catalog', myideas:'ideas', myprompts:'studio', projects:'artists',
    player:'songs', sharedSong:'songs', events:'account', saved:'account'
  }));
  const trigger = document.getElementById('sb-workspace-help-trigger');
  const dialog = document.getElementById('sb-workspace-help');
  const title = dialog.querySelector('h2');
  const topic = dialog.querySelector('select');
  const intro = dialog.querySelector('.sb-help-intro');
  const steps = dialog.querySelector('ol');
  const example = dialog.querySelector('.sb-help-example');
  const app = document.getElementById('app');
  for (const [id, guide] of Object.entries(topics)) topic.add(new Option(guide[0], id));

  function mount() {
    const adminHeader = document.querySelector('[data-sb-help-standalone] h1');
    const header = app?.querySelector('.top .top-right');
    const profile = header?.querySelector('.account-shortcut');
    if (profile) {
      if (trigger.parentElement !== header) profile.before(trigger);
    } else if (adminHeader && trigger.previousElementSibling !== adminHeader) {
      adminHeader.after(trigger);
    }
    trigger.hidden = !profile && !adminHeader;
  }
  function currentTopic() {
    const admin = document.querySelector('[data-sb-help-admin-topic]')?.dataset.sbHelpAdminTopic;
    if (admin && Object.hasOwn(topics, admin)) return admin;
    if (Object.hasOwn(topics, 'requests') && document.documentElement.hasAttribute('data-sb-admin-section')) return 'requests';
    const path = location.hash.slice(1);
    const route = globalThis.SUNOBOOM_ROUTE_CODEC?.parseRoute(path)?.nav || 'home';
    const id = aliases.get(route) || route;
    return Object.hasOwn(topics, id) ? id : 'home';
  }
  function render(id) {
    const [heading, text, items, tip] = topics[id];
    topic.value = id;
    title.textContent = heading;
    intro.textContent = text;
    steps.replaceChildren(...items.map(([name, details]) => {
      const item = document.createElement('li');
      const label = document.createElement('strong');
      label.textContent = name;
      item.append(label, details);
      return item;
    }));
    example.firstElementChild.textContent = tip[0];
    example.lastElementChild.textContent = tip[1];
  }
  topic.addEventListener('change', () => render(topic.value));
  trigger.addEventListener('click', () => {
    if (dialog.open) return;
    render(currentTopic());
    dialog.showModal();
    dialog.scrollTop = 0;
  });
  dialog.addEventListener('close', () => {
    if (trigger.isConnected && !trigger.hidden) trigger.focus({preventScroll:true});
  });
  window.addEventListener('sunoboom:shell-rendered', mount);
  if (app) new MutationObserver(mount).observe(app, {childList:true, subtree:true});
  mount();
})();
</script>
