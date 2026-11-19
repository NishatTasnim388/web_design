# web_design
A Web Design Company Management System built with Laravel (Blade pages), Tailwind CSS, and MySQL. Features include customer order management, admin dashboard, team task assignment, project tracking, payment management (SSLCOMMERZ), and AI-powered customer assistance.

All code is in the `backend/` folder (one Laravel project).

## First-time setup
1. Start **MySQL** in the XAMPP Control Panel, and create a database named `webdesign_company_ms` in phpMyAdmin.
2. In a terminal:
   ```
   cd backend
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   ```

## Run it every day
1. Start **MySQL** in the XAMPP Control Panel.
2. In a terminal:
   ```
   cd backend
   php artisan serve
   ```
3. Open http://127.0.0.1:8000

While changing Blade or CSS files, run `npm run dev` in a second terminal (or `npm run build` once after the changes).

## Demo logins
See the comment at the top of `backend/database/seeders/UserSeeder.php`.
