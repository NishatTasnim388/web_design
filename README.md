# web_design
A Web Design Company Management System built with Laravel (Blade pages), Tailwind CSS, and MySQL. Features include customer order management, admin dashboard, team task assignment, project tracking, payment management (SSLCOMMERZ), and AI-powered customer assistance.

This folder is one Laravel project (no separate backend or frontend folder). The project documents, diagrams and study notes are in `docs/`.

## First-time setup
1. Put this folder in `C:\xampp\htdocs\` (or `E:\xampp\htdocs\`) with the name `Nishat`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel, and create a database named `webdesign_company_ms` in phpMyAdmin.
3. In a terminal, inside this folder:
   ```
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   ```

### Database from the .sql file (instead of `migrate --seed`)
`database/webdesign_company_ms.sql` has every table and the demo data.
In phpMyAdmin click **Import**, choose this file and press **Import**: the database
`webdesign_company_ms` is created with all its data. Importing again replaces all tables and data.
The file is made from the migrations and seeders; after changing them, make it again from a fresh
database with `php artisan migrate:fresh --seed` and phpMyAdmin's **Export** (or `mysqldump`).

## Run it every day
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open http://localhost/Nishat/

`.htaccess` and `index.php` in this folder send XAMPP's requests to Laravel (`public/`), so no `php artisan serve` is needed. Files outside `public/` (like `.env`) cannot be opened from the browser.

If the folder has another name, change `APP_URL` in `.env` to match (for example `http://localhost/web_design`).

Without Apache you can also run `php artisan serve` and open http://127.0.0.1:8000.

While changing Blade or CSS files, run `npm run dev` in a second terminal (or `npm run build` once after the changes).

## Tests
```
php artisan test
```

## Demo logins
See the comment at the top of `database/seeders/UserSeeder.php`.
