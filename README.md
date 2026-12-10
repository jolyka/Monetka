# Установка Monetka без SSH

## Вариант без SSH: готовый архив

На GitHub настроена сборка **Hosting build**. После её успешного завершения откройте вкладку **Actions → Hosting build → последний успешный запуск → Artifacts → monetka-hosting**. Для скачивания артефакта может понадобиться вход в GitHub. Распакуйте скачанный архив: внутри находится `monetka-hosting.zip` для загрузки через файловый менеджер хостинга.

1. Загрузите и распакуйте `monetka-hosting.zip` в папку вне публичного каталога. В архиве уже есть PHP-зависимости, собранный интерфейс и новая пустая база SQLite. Это архив **для первой установки**: не заменяйте им базу работающего сайта.
2. Скопируйте `.env.example` в `.env` через файловый менеджер. Укажите `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` с адресом сайта и `AI_API_KEY`, если нужен ИИ.
3. Создайте уникальный ключ: откройте PowerShell на компьютере, вставьте команду ниже и нажмите Enter. Скопируйте получившуюся строку целиком в `.env` после `APP_KEY=`. Не отправляйте ключ другим людям и не меняйте его после начала работы сайта.

   ```powershell
   $bytes = New-Object byte[] 32; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes); 'base64:' + [Convert]::ToBase64String($bytes)
   ```
4. Установите для сайта PHP 8.4.1 или новее с расширением `pdo_sqlite`. Направьте домен в папку `public`; папки `database`, `storage` и `bootstrap/cache` должны быть доступны PHP для записи. Доступность SQLite и настройку корневой папки проверьте у хостинга.

Этот вариант не требует SSH или установки программ на компьютере, но работает только если хостинг поддерживает указанные PHP и SQLite. Не выкладывайте `.env` и базу в публичную папку сайта. Для обновлений с миграциями понадобится отдельная процедура: заменять существующую базу пустой из архива нельзя.


---

# Альтернативная инструкция через SSH

Все команды вводятся в PowerShell на компьютере и выполняются на сервере через SSH. Ничего кроме PowerShell устанавливать не нужно.

## 1. Включите SSH и подключитесь

1. Войдите в панель SpaceWeb.
2. Откройте **Инструменты → SSH** и включите доступ. SpaceWeb открывает его на 24 часа.
3. Откройте PowerShell в Windows.
4. Подключитесь командой, подставив логин и адрес сервера из панели SpaceWeb:

```powershell
ssh ЛОГИН@АДРЕС-СЕРВЕРА
```

При первом подключении напишите `yes` и нажмите Enter. Затем введите пароль от панели SpaceWeb. При вводе пароль на экране не отображается — это нормально.

После подключения команды ниже вводятся в открывшемся окне SSH.

## 2. Скачайте проект на сервер

```sh
cd ~
git clone https://github.com/jolyka/Monetka.git
cd ~/Monetka
```

Проект будет лежать в домашней папке аккаунта, за пределами открытой посетителям папки сайта.

## 3. Выберите PHP 8.4

В панели SpaceWeb откройте **Хостинг → Сайты → ваш сайт → Настройки** и выберите PHP 8.4. Затем в SSH добавьте PHP 8.4 и Composer в PATH и установите Composer для своего аккаунта:

```sh
mkdir -p ~/bin
echo 'export PATH="/opt/php/8.4/bin:$HOME/bin:$PATH"' >> ~/.bashrc
source ~/.bashrc
curl -sS https://getcomposer.org/installer -o ~/composer-setup.php
/opt/php/8.4/bin/php ~/composer-setup.php --install-dir="$HOME/bin" --filename=composer
rm ~/composer-setup.php
php -v
composer --version
```

В выводе `php -v` должна быть версия 8.4 или новее.

## 4. Установите Node.js 22

В справке SpaceWeb для виртуального хостинга указан Node.js 18. Для этой версии он слишком старый, поэтому установите Node.js 22 в домашнюю папку аккаунта:

```sh
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash
source ~/.bashrc
nvm install 22
nvm use 22
node -v
npm -v
```

Команда `node -v` должна показать версию 22.

## 5. Создайте базу MySQL

1. В панели SpaceWeb откройте **Хостинг → Базы данных → Создать базу данных**.
2. Выберите MySQL 8.0, задайте имя и пароль. Сохраните имя базы, имя пользователя, пароль и адрес сервера базы из панели.
3. В SSH, находясь в папке `~/Monetka`, создайте настройки сайта:

```sh
cp .env.example .env
```

Откройте файловый менеджер SpaceWeb и отредактируйте файл `~/Monetka/.env`. Если файл не виден, включите показ скрытых файлов. Укажите адрес сайта и данные созданной базы:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ВАШ-ДОМЕН
DB_CONNECTION=mysql
DB_HOST=АДРЕС-БАЗЫ-ИЗ-ПАНЕЛИ
DB_PORT=3306
DB_DATABASE=ИМЯ-БАЗЫ
DB_USERNAME=ПОЛЬЗОВАТЕЛЬ-БАЗЫ
DB_PASSWORD="ПАРОЛЬ-БАЗЫ"
```

Замените значения заглавными буквами на свои данные. Не меняйте остальные строки. Не отправляйте файл `.env` другим людям: в нём пароль базы.

## 6. Установите зависимости и запустите сайт

Вернитесь в SSH. Выполните команды из папки `~/Monetka`:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan key:generate
php artisan migrate --force
```

Эти команды загружают PHP и JavaScript библиотеки, собирают оформление, создают ключ приложения и таблицы MySQL.

## 7. Направьте домен в папку Laravel

На виртуальном хостинге SpaceWeb публичная папка сайта должна называться `public_html`. Создайте ссылку с этим именем на папку Laravel `public`:

```sh
cd ~/Monetka
ln -s public public_html
```

В панели SpaceWeb направьте сайт на папку `Monetka/public_html`. Если панель не даёт выбрать эту папку, создайте или измените сайт в разделе **Сайты** и укажите папку `Monetka/public_html`. Адрес с `www` отдельно настраивать не нужно.

Папки `storage` и `bootstrap/cache` должны быть доступны PHP для записи. Если сайт выдаёт ошибку записи, выполните:

```sh
chmod -R 775 storage bootstrap/cache
```

Теперь откройте домен в браузере.

## Обновление после изменений в GitHub

Подключитесь по SSH и выполните:

```sh
cd ~/Monetka
git pull
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
```

Не удаляйте `.env` и `storage`: там находятся настройки и пользовательские данные.

## Справка SpaceWeb

- [Как включить SSH и подключиться](https://help.sweb.ru/ssh-dostup_84.html)
- [Как выбрать версию PHP](https://help.sweb.ru/kak-izmenit6-versiyu-php-na-hostinge_138.html)
- [Как создать базу MySQL](https://help.sweb.ru/kak-sozdat6-bazu-dannyh_963.html)
- [Почему Laravel использует ссылку `public_html`](https://help.sweb.ru/kak-smenit6-nazvanie-publichnoj-direktorii-sajta-%28public_html%29_1257.html)
