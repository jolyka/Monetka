# Monetka на HandyHost: сборка прямо на хостинге

Инструкция для **новой установки**. На компьютере нужен только ZIP-архив проекта; PHP, Composer и Node.js запускаются на хостинге. Laravel Herd не требуется.

## 1. Проверьте хостинг

В ISPmanager включите для домена PHP **8.4.1 или новее**. Напишите в поддержку HandyHost:

> Здравствуйте! Для Laravel-проекта включите SSH (Shell-клиент) и проверьте, доступны ли в консоли PHP 8.4.1+ с `pdo_sqlite` и `sqlite3`, Composer 2, Node.js 22.13+ и npm. Нужна сборка проекта прямо на хостинге. Также направьте тестовый домен на папку `public` проекта `monetka` и разрешите запись в `storage`, `bootstrap/cache` и `database`.

В панели **«Инструменты» → «Shell-клиент»** проверьте:

```sh
php -v
composer --version
node -v
npm -v
php -m | grep -Ei 'pdo_sqlite|sqlite3'
```

Должны быть видны оба расширения SQLite. Версия PHP в консоли должна подходить проекту, даже если для сайта в панели уже выбрана правильная версия. Если Shell-клиента нет или отсутствует Node.js, попросите поддержку включить их. Без SSH и Node.js собрать `public/build` на этом хостинге не получится. [Как включить SSH на HandyHost](https://handyhost.ru/help/hosting/kak-vklyuchit-ssh-na-xostinge.html).

## 2. Загрузите исходники

1. В менеджере файлов создайте папку `monetka` **вне публичной папки сайта**.
2. Заархивируйте **содержимое** папки проекта и загрузите ZIP в `monetka`. В архиве должны быть `artisan`, `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `resources`, `public` и остальные исходники. Не добавляйте `.git`, `.env`, `vendor`, `node_modules`, `public/build` и `public/hot`.
3. Распакуйте архив. Проверьте, что `artisan` лежит сразу в `monetka`, а не во вложенной папке. Удалите загруженный ZIP.
4. Публичной папкой домена должна быть **только** `monetka/public`; путь к `monetka` сообщите поддержке из менеджера файлов.

## 3. Соберите и запустите

Откройте Shell-клиент, перейдите в папку проекта (`cd` с полным путём к `monetka` из менеджера файлов) и выполните команды **по порядку**:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.example .env
```

В менеджере файлов откройте `monetka/.env` и измените три строки, подставив свой адрес:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ваш-домен
```

Если для тестового домена HTTPS ещё не включён, временно укажите `http://ваш-домен`. Затем вернитесь в Shell-клиент:

```sh
touch database/database.sqlite
php artisan key:generate
php artisan migrate --force
npm ci
npm run build
```

Дождитесь завершения каждой команды без ошибки. Проверьте, что появилась папка `public/build`, откройте сайт и зарегистрируйтесь. На HTTP используйте только вымышленные тестовые данные: соединение не шифруется.

**Повторное обновление:** сохраните `.env`, `database/database.sqlite` и пользовательские файлы в `storage/app`. После загрузки новых исходников выполните `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`, `php artisan migrate --force`, `npm ci` и `npm run build`. Не повторяйте `key:generate`: новый ключ сделает недоступными данные, зашифрованные старым.

## ИИ-помощник

В `monetka/.env` укажите `AI_API_KEY=ваш_ключ`. По умолчанию используется OpenRouter. Не отправляйте ключ в чат и не вводите его на странице сайта. Для работы нужны доступ хостинга к API и доступная модель; это на HandyHost не проверено. Голосовой ввод требует отдельной настройки Whisper и ffmpeg.

## Если возникла ошибка

- **`php`, `composer`, `node` или `npm` не найден:** покажите поддержке вывод проверочных команд из шага 1. Для сборки на хостинге все четыре инструмента нужны в Shell-клиенте.
- **Ошибка Composer о версии PHP или расширении:** PHP в консоли отличается от выбранного для домена либо отсутствует нужное расширение. Уточните у поддержки путь к подходящему PHP CLI.
- **Ошибка 500:** проверьте `monetka/storage/logs/laravel.log`, наличие `.env` и права записи в `storage`, `bootstrap/cache`, `database`. Не публикуйте ключи и пароли из лога.
- **Нет оформления:** проверьте успешное завершение `npm run build`, наличие `public/build` и отсутствие `public/hot`.
- **Заканчивается тестовый период:** сохраните копии `.env`, `database/database.sqlite` и нужных файлов `storage/app`. Перед копированием базы остановите запись в приложение.
