## SMF Faker Generator

Этот пакет предназначен для заполнения таблиц в базе данных фейковыми данными SMF и Light Portal.

Для проекта нужны PHP 8.4 или новее и Composer 2.

### Использование

* Распакуйте файлы пакета в любую директорию.
* Создайте файл `.env`:

    `php -r "file_exists('.env') || copy('.env.example', '.env');"`

    `php artisan key:generate`

* Настройте параметры подключения к базе данных в файле `.env` (см. пример в `.env.example`).
* Там же укажите `PEXELS_API_KEY` (ключ можно получить на https://www.pexels.com/api/key/).
* Выберите, что именно генерировать, в файле `database/seeders/DatabaseSeeder.php` (закомментируйте лишнее).
* Выполните в консоли следующие команды:

    `composer install`

    `php artisan migrate:fresh --seed`

* Создайте снимки отдельных таблиц или всей базы данных:

    `php artisan snapshot:create --table=smf_boards`

    `php artisan snapshot:create`

* После этого можно импортировать нужные данные в вашу базу данных на реальном форуме.
