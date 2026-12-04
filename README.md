# Запуск Monetka на HandyHost

## Установка

1. Загрузите ZIP с исходниками в папку `monetka` вне публичной папки сайта. Не добавляйте `.env`, `vendor`, `node_modules`, `public/build` и `.git`.
2. Распакуйте архив. Папка сайта должна указывать на `monetka/public`.
3. Откройте Shell-клиент хостинга и перейдите в папку проекта:

```sh
cd /полный/путь/к/monetka
composer install --no-dev
cp .env.example .env
```

4. В файле `.env` укажите адрес сайта и настройки:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ваш-домен
```

5. Вернитесь в Shell-клиент и выполните:

```sh
touch database/database.sqlite
php artisan key:generate
php artisan migrate --force
npm ci
npm run build
```

Готово. Исходники и сборка устанавливаются на хостинге, Herd не нужен.

## Если команды не работают

Попросите поддержку HandyHost включить SSH и проверить PHP 8.4.1+, Composer, Node.js 22.13+, расширения PHP `pdo_sqlite` и `sqlite3`, а также права записи в `storage`, `bootstrap/cache` и `database`. Для сайта укажите папку `monetka/public`.

ИИ-помощник настраивается отдельно: добавьте свой ключ в `AI_API_KEY` в файле `.env`.
