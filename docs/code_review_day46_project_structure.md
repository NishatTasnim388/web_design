# Code Review, Day 46: Project Structure, Routes, Middleware, Config

Plan Week 10, Day 46. The plan was written for a React + API version. This project now uses
**Blade + session login**, so each plan item is mapped to its Blade equivalent:

| Plan item | In this project |
|-----------|-----------------|
| `routes/api.php` | `routes/web.php` (all pages) and `routes/api.php` (only the SSLCOMMERZ payment callbacks) |
| Follow an API request to the JSON resource | Follow a page request to the **Blade view** (there are no JSON resources) |
| React structure, routing, service layer | `resources/views` (layouts + components), `routes/web.php`, `app/Services` |

## 1. Folder map (what lives where)

```
app/
  Http/
    Controllers/
      Web/                  one controller per area (Admin/, Customer/, Team/ + Auth, Page, Dashboard, Attachment)
      PaymentCallbackController.php   SSLCOMMERZ calls this from outside
    Middleware/
      EnsureRole.php        "role:admin" etc. + blocks deactivated accounts
      SecurityHeaders.php   3 safe headers on every response (Day 45)
    Requests/               FormRequest classes: validation rules + messages (Admin/, Auth/, Customer/, Team/)
  Models/                   11 Eloquent models (User, Order, Payment, Project, Task, TaskSubmission, ...)
  Services/SslCommerzService.php   the only code that talks to the payment gateway
  Providers/AppServiceProvider.php empty (nothing needs registering)
bootstrap/app.php           routing + middleware setup (Laravel 12 has no Kernel.php)
config/                     app, auth, session, database, filesystems ... + company.php (our own: name, phone, address)
database/
  migrations/ (16)          the table definitions, in date order
  seeders/                  Service, User, Order, Project demo data
resources/
  views/
    layouts/                public, auth, dashboard (3 page frames)
    components/             20 small reusable pieces: <x-status-badge>, <x-workflow-tracker> ...
    pages/ auth/ admin/ customer/ team/ errors/   one folder per area
  css/app.css, js/app.js    Tailwind + a little JavaScript, built by Vite
routes/web.php, api.php, console.php
tests/Feature/              the automated tests
```

Rule of thumb used everywhere: **route -> middleware -> FormRequest (check) -> controller (act) -> model (data + rules) -> view (show)**.

## 2. Routes

57 routes in total (`php artisan route:list --except-vendor`).

`routes/web.php` (128 lines) has three groups:

1. **Open to everybody:** home, services, portfolio, contact.
2. **`guest` only:** login, admin login, register. The POST routes are wrapped in `throttle:10,1` (10 tries a minute).
3. **`auth`** (must be logged in), with `role:` groups inside:
   - `role:customer` : `/customer/...` (dashboard, orders, pay, preview).
   - `role:admin` : `/admin/...` (orders, projects, tasks, revisions, portfolio, team).
   - `role:team_member` : `/team/...` (my tasks, progress, submit).
   - `/attachments/{attachment}` and `/logout` are only `auth`; the controller checks who may open a file.

`routes/api.php` has only four POST routes under `/api/payment/sslcommerz/` (success, fail, cancel, ipn).
They are kept out of `web.php` on purpose: SSLCOMMERZ calls them from another website, so they carry no session and no CSRF token.
They are not an API for the pages; there is no JSON API in this version.

Route names follow `area.module.action` (for example `customer.orders.accept`), so views use `route('...')` and never write URLs by hand.
Route-model binding (`{order}`) loads the model; a wrong id gives the 404 page.

## 3. Middleware

| Middleware | Where | What it does |
|------------|-------|--------------|
| `auth` (Laravel) | the logged-in group | A visitor is redirected to Login (admin URLs go to the Admin Login). Set in `bootstrap/app.php` with `redirectGuestsTo`. |
| `guest` (Laravel) | login / register | A logged-in user goes to his or her own start page (`redirectUsersTo` -> `User::homePath()`). |
| `role:...` (`EnsureRole`) | each area group | 1) A deactivated user is logged out at once. 2) Wrong role: redirected to the user's own home. 3) Right role: continue. |
| `throttle:10,1` | login, admin login, register | At most 10 tries a minute, then 429. |
| `SecurityHeaders` | global | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`. |
| `trustProxies` | global | Trusts only 127.0.0.1 / ::1 (the ngrok tunnel on this computer). |

Important design choice: a **wrong role is redirected, not 403**, but **someone else's data is a 404** (the controller's `checkOwner()` or `Order::canBeSeenBy()`).
So a customer learns nothing about which order numbers exist.

## 4. Config

- `.env` (git-ignored) holds the secrets and the environment: `APP_KEY`, `APP_DEBUG`, DB, `SSLCZ_*` keys. `.env.example` is the safe copy in git.
- `config/auth.php`: one guard, `web` (session) with the `users` Eloquent provider. No Sanctum / tokens in this version.
- `config/session.php`: sessions are stored in the database (`SESSION_DRIVER=database`), 120 minutes.
- `config/filesystems.php`: the `local` disk is private (`storage/app/private`); order attachments are saved there. Portfolio pictures go to `public/portfolio-uploads/`.
- `config/services.php`: the SSLCOMMERZ settings (read from `.env`).
- `config/company.php`: our own file with the company name, tagline, address, phone, email, hours. Used as `config('company.phone')` in the footer and the Contact page.
  Its address is still a **sample** (a TODO in the file).
- `bootstrap/app.php`: routing, global middleware, the middleware alias `role`, and the guest/auth redirects.

## 5. One request followed end to end: "Place an order"

**Step A: open the form.** `GET /customer/orders/new`

1. `routes/web.php` matches `customer.orders.create` inside `auth` + `role:customer`.
2. `EnsureRole` checks the role; a team member would be redirected to `/team`.
3. `Customer\OrderController@create` reads the active services (`Service::where('is_active', true)`) and returns `view('customer.orders.create', [...])`.
4. The view extends `layouts.dashboard`, fills `@section('content')` and uses components (`<x-page-icon>`, `<x-form-textarea>`). The form has `@csrf` and `enctype="multipart/form-data"`.

**Step B: send the form.** `POST /customer/orders`

1. Route `customer.orders.store`, same middleware.
2. `StoreOrderRequest` runs **before** the controller: the service must exist and be active, requirements 20 to 5000 characters,
   at most 5 files, each a PDF/Word/picture up to 10 MB. On a mistake Laravel redirects back with the errors and the old input (`old()`); the controller never runs.
3. `OrderController@store` builds an `Order`: `customer_id` is the logged-in user (never from the form), status is `Pending`, price and deadline stay empty (only the admin sets them).
4. Each file is saved with `store(..., 'local')` (random safe name) and one `OrderAttachment` row is made with the real MIME type.
5. The controller redirects to `customer.orders.show` with a `success` message (flash).

**Step C: show the order.** `GET /customer/orders/{order}`

1. Route-model binding loads the `Order`.
2. `checkOwner()`: `customer_id` must equal the logged-in user, otherwise `abort(404)`.
3. The view `customer/orders/show` prints the data with `{{ }}` (escaped) and uses `<x-workflow-tracker>`, which calls `Order::workflowStage()` to colour the 11 stages.

There is no JSON resource: the "resource" is the Blade view, and the model methods (`statusColor()`, `nextStep()`, `advanceAmount()`) prepare what the view prints.

## 6. The "service layer" and the view layer (React equivalents)

- **Service layer:** only `App\Services\SslCommerzService` (start a payment, validate it with the gateway). Everything else is small enough to live in controllers and models. Business rules sit in the models (`canBeDelivered()`, `canBeAddedToPortfolio()`, `canSendPreview()`).
- **Layouts** (like React's app shell): `public` (website), `auth` (login/register), `dashboard` (sidebar per role, header, bottom bar).
- **Components** (like React components): `resources/views/components/*.blade.php`, used as `<x-name>`.
- **State** (like Auth Context): the server session. `auth()->user()` is available in any view; there is no client-side state.

## 7. Review notes (things to know, none is a bug)

| # | Note | Action |
|---|------|--------|
| R1 | `routes/api.php` is not a JSON API. It exists only for the payment callbacks. The README and plan should say "payment callbacks", not "API". | Documented here |
| R2 | `AppServiceProvider` is empty and `app/Services` has one class; the structure is deliberately flat for a project this size. | None |
| R3 | `config/company.php` still has sample contact details. | Replace before launch |
| R4 | `AiConversation` model/table exists but no AI assistant is built in the Blade version. | Known (see project notes) |
| R5 | `routes/console.php` only has the default `inspire` command. | None |
