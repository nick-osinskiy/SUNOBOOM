# Закрытый вход в SUNOBOOM

На отдельном сервере существующее Vue-приложение и его файлы выдаются только после входа.
Участник входит с почтой и паролем. Регистрации, гостевого входа и пароля по умолчанию нет.
Пользователей создаёт администратор через SSH; пароль вводится скрыто, не в аргументе команды.

## Первый запуск

Требуются PHP 8.3+ с расширениями Laravel и PDO SQLite или PDO MySQL, Composer, Node.js 22, Git.
Для Ubuntu 24.04 на сервере это, например,
`php8.3-cli php8.3-fpm php8.3-mbstring php8.3-xml php8.3-curl php8.3-sqlite3 php8.3-mysql unzip`.

Из корня репозитория:

```sh
npm install
npm run build:vue
bash server/stage-frontend.sh
cd server
composer install --no-dev --optimize-autoloader
cp .env.example .env  # только первый раз; не перезаписывай рабочий .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --force
php artisan sunoboom:user-add participant@example.com
```

Для первого закрытого теста SQLite достаточно: в БД только пользователи, сессии и лимит
попыток входа. Для MySQL до миграции создай пустую БД, отдельного пользователя для приложения
и задай `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
Порт MySQL не открывай наружу.

Для AWS используй отдельный домен с HTTPS, укажи его в `APP_URL`, оставь
`SESSION_SECURE_COOKIE=true` и `APP_DEBUG=false`. В Nginx веб-корень должен быть
**только `server/public`**, не репозиторий и не папка со сборкой. Пример:
[deploy/nginx-https.conf.example](deploy/nginx-https.conf.example).
Настрой права: PHP-FPM должен читать файлы приложения и писать только в
`storage`, `bootstrap/cache` и (для SQLite) каталог БД; `.env` не должен быть
доступен посторонним. Вход: `https://твой-домен/login`.

Для теста на своей машине можно временно указать в `.env`
`APP_URL=http://127.0.0.1:8080` и `SESSION_SECURE_COOKIE=false`, затем выполнить
`php artisan serve --host=127.0.0.1 --port=8080`. Не используй этот режим в интернете.

## Границы этого шага

- GitHub Pages остаётся публичной версией. Файлы бэкенда не входят в архив для Pages.
- Данные и аудио остаются в браузере; вход не переносит и не синхронизирует их.
  В закрытой версии экран использует отдельные локальные ключи для каждой учётной записи.
  Это защита от случайного смешивания данных в интерфейсе, не защита от другого человека
  с доступом к браузерному профилю. На общем компьютере используй разные профили.
- Старые данные на GitHub Pages не удаляются и не переносятся автоматически:
  это другой сайт для браузера. Нужен отдельный экспорт/импорт.
