## How to start the website

1. Install PHP 8.2 or later and Composer 2. Start MySQL in XAMPP.
2. Open the `crema-cafe` folder in VS Code. In the terminal, run `composer install`.
3. If you already have a working installation, copy its `.env` file into this folder and keep the existing application key and database. For a new installation, create a database named `crema_cafe` in phpMyAdmin, then run the following commands.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Check that `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env` match your MySQL settings. Then run the following commands.

   ```bash
   php artisan config:clear
   php artisan migrate
   php artisan serve
   ```

5. Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser. Keep the terminal open while using the website.

## Group members

| Name | Student ID |
| --- | --- |
| Syed Isfar Rahman | 22201312 |
| Sultan Helal Uddin Ahmed | 24101647 |
| Ahmed Yeasin Mowla | 24101444 |

## Class diagram

[![Crema & Co. class diagram](Crema_Cafe_Class_Diagram.png)](Crema_Cafe_Class_Diagram.png)
