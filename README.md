## SMF Faker Generator

This package is designed to populate database tables with fake SMF and Light Portal data.

The project requires PHP 8.4 or newer and Composer 2.

### Usage

* Extract the package files into any directory.
* Create a `.env` file:

    `php -r "file_exists('.env') || copy('.env.example', '.env');"`

    `php artisan key:generate`

* Configure the database connection parameters in the `.env` file (see the example in `.env.example`).
* Specify `PEXELS_API_KEY` there (you can get a key at https://www.pexels.com/api/key/).
* Select what to generate in the `database/seeders/DatabaseSeeder.php` file (comment out the unnecessary).
* Run the following commands in the console:

    `composer install`

    `php artisan migrate:fresh --seed`

* Create snapshots for specific tables or for the entire database:

    `php artisan snapshot:create --table=smf_boards`
    
    `php artisan snapshot:create`

* After that, you can import the required data into your real forum database.
