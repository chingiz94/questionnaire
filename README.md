# Admin Polls · Вариант 3

Управление опросами, анонимная форма и статистика. Laravel 12, Blade, Alpine.js, Tailwind CSS, MySQL 8. Дизайн основан на [WorldSkills](https://github.com/chingiz94/worldskills). Шрифт Manrope собирается локально через Vite.

![Панель опросов](docs/dashboard.png)

## Запуск в Open Server Panel

1. Включите PHP 8.3 или 8.4 с расширениями pdo_mysql, mbstring, DOM, XML, fileinfo, curl и MySQL 8. Понадобятся Composer 2 и Node.js 22.12+ с npm. В терминале проверьте `php -v`.
2. Создайте две базы. Тестовая база должна быть отдельной, тесты очищают её.

```sql
CREATE DATABASE questionnaire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE questionnaire_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

3. В терминале Open Server выполните команды.

```sh
git clone https://github.com/chingiz94/questionnaire.git
cd questionnaire
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
npm ci
npm run build
```

4. Укажите в `.env` DB_HOST, DB_PORT, DB_USERNAME и DB_PASSWORD вашего модуля MySQL. По умолчанию выбрана база `questionnaire`. Для локального домена задайте APP_URL и укажите корневую папку сайта `public`. Для запуска без домена используйте встроенный сервер.

```sh
php artisan config:clear
php artisan migrate --seed
php artisan test
php artisan serve --port=8000
```

Вход через [панель](http://127.0.0.1:8000/admin). В учебной базе администратор входит как `admin` с паролем `toor`, аналитик как `analyst` с паролем `an@lyst-2026`. Эти пароли предназначены для локальной демонстрации. Перед публикацией смените их и отключите APP_DEBUG.

На чистой учебной базе для повторной демонстрации используйте `php artisan migrate:fresh --seed`. Команда удаляет все таблицы выбранной базы. Данные берутся из media. [db-dump.sql](db-dump.sql) содержит только структуру MySQL без пользователей, токенов и ответов. Для запуска используйте миграции с сидером. [Схема БД](ERD_scheme.svg).

## Сценарий проверки

- Откройте опубликованный опрос, раздел «Ссылки». Перейдите по ссылке в отдельном браузере. Коды состоят из десяти цифр, время отображается по Ташкенту.
- Для проверки варианта 3 создайте опрос с одним или несколькими вариантами выбора. Добавьте «Другое», сохраните и опубликуйте. Создайте ссылку и отправьте ответ. Пояснение обязательно при выборе «Другое», максимум 100 символов. Статистика содержит последние 10 пояснений, в CSV выделен отдельный столбец.
- На странице «API-токены» создайте токен, скопируйте его сразу. Отзыв прекращает доступ. Передавайте токен только доверенным получателям, API включает последние тексты ответов. CSV доступен сотрудникам и содержит IP и User-Agent.
- Запрос статистики в PowerShell после установки переменной окружения POLL_TOKEN.

```powershell
Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/polls/1/stats" -Headers @{Authorization="Bearer $env:POLL_TOKEN"}
```

Для нагрузочной проверки на отдельной копии базы выполните `php artisan polls:fake-responses 1 50000`. Команда добавит прохождения на отдельной отключённой ссылке. Выгрузка доступна в разделе «Ответы». Порог подозрительности равен двум секундам на вопрос.

[Решения](DECISIONS.md) · [Использование ИИ](AI_USAGE.md)
