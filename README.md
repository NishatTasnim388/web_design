# web_design
A Web Design Company Management System built with Laravel (Blade pages), Tailwind CSS, and MySQL. Features include customer order management, admin dashboard, team task assignment, project tracking, payment management (bKash), and AI-powered customer assistance.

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

## After you pull new code
Run these two commands each time you pull (or when a page shows a "Column not found" error):
```
php artisan migrate
npm run build
```
`migrate` adds the new tables and columns; `npm run build` makes the CSS again (a new Tailwind class does not show until you do).
To fill the demo data (safe to run again): `php artisan db:seed`

## Demo logins
| Role | Email | Password |
|------|-------|----------|
| Admin (log in at `/admin/login`) | `admin@webdesign.test` | `Admin@12345` (or `SEED_ADMIN_PASSWORD` in `.env`) |
| Team member | `team@webdesign.test` (also `arif@`, `sadia@`, `mehedi@`, `tasnia@webdesign.test`) | `Team@12345` |
| Customer | `customer@webdesign.test` (also `rahim@`, `nusrat@`, `karim@`, `farhana@`, `tanvir@demo.test`) | `Customer@12345` |

Change these passwords before any real use. Customers can also register on `/register`.

## How an order moves (the 11 stages)
1. **Browse**: public pages and the portfolio.
2. **Order**: the customer registers and places an order (with files if needed).
3. **Proposal**: the admin sends a price and deadline; the customer accepts.
4. **Advance payment**: the customer pays 30% on the bKash sandbox page.
5. **Planning**: the admin starts the project and gives tasks to team members.
6. **Development**: team members update their progress.
7. **Internal review**: a member submits a note and a link; the admin approves it or sends it back with corrections.
8. **Customer review**: when every task is approved, the admin sends the preview. The customer approves it (and may allow the portfolio) or asks for revisions; revisions become correction tasks and a new preview.
9. **Change requests**: at any time after the work started (also after delivery) the customer can report a bug or ask for a design/content change with screenshots. The admin gives it to a team member in the Revisions center; it closes when its tasks are approved. See `docs/change_requests.md`.
10. **More features**: forgot password, profile, order messages, payment receipts, admin editor for services and company details, search, reports, customer reviews. See `docs/new_features_2026_12_15.md` and the security section in `docs/security_report.md`.
9. **Final payment**: the customer pays the remaining 70% after approving the preview.
10. **Delivery**: the admin adds the final link, only after the 70% is verified as paid.
11. **Portfolio** (optional): the admin adds the project to the public portfolio, only if the customer gave permission.

## Try the whole workflow with the demo data
1. Log in as **team@webdesign.test**: open My Tasks, open a task, move the progress, press **Submit for review**.
2. Log in as the **admin**: open Projects, open the project, press **Approve** (or **Request corrections**). When every task is approved, add a preview link and press **Send preview**.
3. Log in as the **customer** that owns the order: open the order, press **Review the preview**, then **Approve** or **Request revisions**.
4. After approving, the customer pays 70%. The bKash sandbox needs `BKASH_USERNAME`, `BKASH_PASSWORD`, `BKASH_APP_KEY` and `BKASH_APP_SECRET` in `.env` (see `.env.example`).
5. The admin opens the order, adds the delivery link, then (if the customer allowed it) adds it on the **Portfolio** page.

## Good to know
- Pictures added to the portfolio are saved in `public/portfolio-uploads/` (not kept in git). Order attachments are private (`storage/app/private`) and open only for the right people.
- Anyone who opens a page of another role is sent to his or her own start page; an order that is not yours gives the 404 page.
- Error pages (404, 403, 419, 429, 500, 503) are in `resources/views/errors/`.
- `php artisan test` runs all feature tests, including one that walks the whole workflow (`tests/Feature/FullWorkflowTest.php`).

## Before you put it on a real server (production)
Set these in the server's `.env` (never commit `.env`):
- `APP_ENV=production` and `APP_DEBUG=false` (debug on shows secret details in error pages).
- A new `APP_KEY` (`php artisan key:generate`), and a strong database password.
- `APP_URL=https://your-domain` and use **HTTPS**. Then also set `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true`.
- Change the demo passwords (`SEED_ADMIN_PASSWORD`, or do not run the demo seeders at all). The demo logins are public in this README.
- Keep `BKASH_BASE_URL` on the sandbox address; the live address and live bKash merchant keys are only for real money.
- Run `php artisan migrate --force`, `npm run build`, `php artisan config:cache route:cache view:cache`.
- Point the web server at the `public/` folder only.

What is already protected (checked in `tests/Feature/SecurityTest.php`): text is escaped (no XSS), all queries are bound (no SQL injection), only http(s) links are accepted, uploads are checked and private, other people's orders give 404, login is limited to 10 tries a minute, and pages send safe headers.

## Documentation
- `docs/ai_assistant.md`: the AI Order Assistant (needs `GEMINI_API_KEY` in `.env`).
- `docs/technical_documentation.md`: route list, view and component tree, model-to-table map.
- `docs/code_review_day46...day54.md`: code reviews (structure, auth, orders, payments, projects, pages, flows, dashboards, refactoring).
- `docs/security_report.md` and `docs/manual_test_and_bug_report.md`: security checks and manual tests.
