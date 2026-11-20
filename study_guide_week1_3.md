# Study Guide: Week 1 থেকে Week 3 (Day 1–15)

**Web Design Company Management System**: কী কী করা হয়েছে, কোন ফাইলে কী আছে, code কীভাবে কাজ করে, আর viva-তে কী প্রশ্ন আসতে পারে (উত্তরসহ)।

> পড়ার নিয়ম: প্রথমে অংশ ১ (বড় ছবি) পড়ুন, তারপর অংশ ২–৪ (code), শেষে অংশ ৫ (প্রশ্ন-উত্তর)। প্রতিটা ফাইল VS Code-এ খুলে পাশাপাশি পড়লে সবচেয়ে ভালো বোঝা যাবে।

---

## অংশ ১: বড় ছবি

### ১.১ Project কী সমস্যা সমাধান করে
একটা web design company এখন order, payment, কাজ আর review সব chat আর phone-এ চালায়। কোনো কিছু এক জায়গায় লেখা থাকে না। আমাদের system **একটা পুরো order-to-delivery workflow** এক জায়গায় আনে:

Order → Admin approval (price + deadline) → 30% advance payment → Task assign → Team member কাজ জমা দেয় → Admin review → Customer preview approve → 70% final payment → Delivery → (ঐচ্ছিক) Portfolio

### ১.২ চারটা Role (Actor)
| Role | কীভাবে account হয় | কী করে |
|---|---|---|
| Visitor | account নেই | public website দেখে |
| Customer | নিজে register করে | order দেয়, payment করে, review করে |
| Admin | seeder দিয়ে বানানো system account | order approve, task assign, review, delivery |
| Team Member | admin বানায় | নিজের task-এর কাজ জমা দেয় |

Payment Gateway (SSLCOMMERZ) আর AI service **actor না**, এগুলো বাইরের system।

### ১.৩ Technology আর কেন
| অংশ | Technology | কেন |
|---|---|---|
| Backend | Laravel 12 (PHP 8.2), MVC | MVC, migration, Eloquent, validation সব built-in; শেখা সহজ |
| Frontend (View) | Laravel Blade | server-এ HTML বানায়; আলাদা frontend project, API, token লাগে না |
| Auth | Laravel-এর session login (cookie) | Blade website-এর জন্য Laravel-এর নিজস্ব, সবচেয়ে সহজ ও নিরাপদ পদ্ধতি |
| Style | Tailwind CSS v4 (Vite দিয়ে build) | class দিয়ে দ্রুত responsive design |
| Database | MySQL (XAMPP-এর MariaDB 10.4) | relational data, foreign key, সহজে চালানো যায় |
| Testing | PHPUnit feature test + browser | প্রতিটা নিয়ম automatic test |

> **কী বদলেছে (১৯ নভেম্বর ২০২৬):** আগে frontend ছিল আলাদা React (Vite) app, যা Laravel REST API থেকে JSON নিত, আর login ছিল Sanctum token দিয়ে। এখন পুরো website **Laravel Blade** দিয়ে, এক project-এ (`backend/`)। কারণ: একটা project চালানো, বোঝা আর viva-তে ব্যাখ্যা করা সহজ; token, CORS, Axios-এর ঝামেলা নেই; সব নিয়ম আগের মতোই Laravel-এ। Requirement-এ "React" লেখা আছে, তাই এই বদলের জন্য **supervisor-এর অনুমতি নিতে হবে** আর report-এ কারণ লিখতে হবে।

**Architecture:** একটাই Laravel app (port 8000)। Browser একটা URL চায় → Laravel route → Controller database থেকে data নেয় → Blade view দিয়ে পুরো HTML page বানিয়ে ফেরত দেয়। সব নিয়ম (validation, role check, business rule) Laravel-এ।

```
Browser  --HTTP (form + session cookie)-->  Laravel (Route → Controller → Blade View)  --SQL-->  MySQL
```

### ১.৪ Process model
**Agile (Incremental):** একটা module বানাই → test করি → supervisor-কে দেখাই → পরের module। কারণ: requirement মাঝপথে বদলাতে পারে, আর প্রতি সপ্তাহে কিছু চালু জিনিস দেখানো যায়।

---

## অংশ ২: Week 1–2 (Day 1–10), Requirements আর Design

এই দুই সপ্তাহে কোনো code নেই, শুধু document আর diagram।

| Day | কাজ | ফাইল |
|---|---|---|
| 1–3 | Problem statement, objectives, user/functional/non-functional requirements, business rules, MoSCoW, process model | `objectives_moscow_process_model.md`, `requirements_specification_with_ai.md/.docx/.pdf` |
| 4 | Use case diagram + প্রতিটা use case-এর বিবরণ, workflow flowchart (১১ ধাপ) | `usecase_diagram.drawio`, `use_case_descriptions.md`, `workflow_flowchart.drawio` |
| 5 | Activity diagram: Register/Login, Place Order, Admin Review, Add Team Member | `activity_diagrams_day5.drawio` |
| 6 | Activity: Payment, Task, Preview/Delivery; Swim-lane: Register/Login | `activity_swimlane_day6.drawio` |
| 7 | Swim-lane: Place Order, Admin Review, Payment, Task | `swimlane_day7.drawio` |
| 8 | Swim-lane: Add Team Member, Review/Delivery; Class diagram; Analysis patterns | `swimlane_class_day8.drawio`, `class_diagram_and_patterns.md` |
| 9 | Normalization (1NF→3NF), ER diagram, table structure, DFD Level 0/1 | `database_design_day9.md`, `er_dfd_day9.drawio` |
| 10 | DFD Level 2, Wireframes | `dfd_level2_day10.drawio`, `wireframes_day10.drawio`, `wireframes_notes_day10.md` |
| Off-day | Report Chapter 1–5 | `report_chapters_1_3.md/.doc`, `report_chapters_4_5.md` |

**AI feature:** মূল requirement-এ AI নেই। আমরা Version 2 বানিয়েছি (`requirements_specification_with_ai.*`), যেখানে মূল লেখা অপরিবর্তিত রেখে section 6.10-এ **AI Order Assistant** যোগ হয়েছে, আর section 11-এ কী কী বদলেছে তার তালিকা আছে। AI শুধু order form পূরণে সাহায্য করে; price ঠিক করে না, approve করে না। (Supervisor-এর অনুমোদন নিতে হবে।)

---

## অংশ ৩: Week 3 Backend (Day 11–12), Laravel

### ৩.১ Day 11: Database, Model, Seeder

**Database:** MySQL-এ `webdesign_company_ms`। সংযোগের তথ্য `backend/.env`-এ:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webdesign_company_ms
DB_USERNAME=root
```

#### Migration কী?
Migration হলো **database table বানানোর PHP code**। হাতে phpMyAdmin-এ table না বানিয়ে code-এ লিখি, তাতে:
- যেকোনো computer-এ `php artisan migrate` দিলেই একই table তৈরি হয়,
- Git-এ table-এর ইতিহাস থাকে।

ফাইল: `backend/database/migrations/`

| Migration | Table | গুরুত্বপূর্ণ জিনিস |
|---|---|---|
| `0001_..._create_users_table` | users | name(100), email(150) **unique**, phone(20), password, **role** enum(customer, admin, team_member) default customer, **status** enum(active, inactive), skill (শুধু team member) |
| `..._000001_create_services_table` | services | name, description, is_active |
| `..._000002_create_orders_table` | orders | customer_id → users, service_id → services, requirements, reference_links, budget_idea, price, deadline, status enum (১০টা), rejection_reason, preview_link, delivery_link, portfolio_permission; **CHECK price > 0** |
| `..._000003_create_ai_conversations_table` | ai_conversations | AI chat-এর messages (JSON), order_id nullable unique |
| `..._000004_create_payments_table` | payments | type (advance/final), amount (**CHECK > 0**), status (Pending/Paid/Failed), **transaction_id unique**, gateway_response JSON, paid_at |
| `..._000005_create_projects_table` | projects | order_id **unique** (এক order-এ এক project) |
| `..._000006_create_tasks_table` | tasks | project_id (cascade), assigned_to → users, status, progress (**CHECK 0–100**) |
| `..._000007_create_task_submissions_table` | task_submissions | task_id, submitted_by, note, link, submitted_at |
| `..._000008_create_revision_requests_table` | revision_requests | order_id, customer-এর পরিবর্তনের অনুরোধ |
| `..._000009_create_portfolio_items_table` | portfolio_items | order_id unique, title, image, live_link |
| `2026_11_19_000001_drop_personal_access_tokens_table` | personal_access_tokens মুছে | আগে Sanctum token রাখত; Blade-এ session login হওয়ায় আর লাগে না |

**CHECK constraint** কেন: Laravel-এর schema builder-এ CHECK নেই, তাই `DB::statement('ALTER TABLE ... ADD CONSTRAINT ... CHECK (...)')` লিখেছি। এতে কেউ সরাসরি database-এ ভুল data (যেমন price 0 বা progress 150) ঢোকাতে পারে না।

**Foreign key** (`foreignId('customer_id')->constrained('users')`): এমন order বানানো যাবে না যার customer নেই।

#### Model আর Relationship (Eloquent)
ফাইল: `backend/app/Models/`। প্রতিটা table-এর জন্য একটা Model class। Model দিয়ে SQL না লিখেই data পড়া/লেখা যায়: `Order::where('status', 'Pending')->get()`।

| Model | Relationship |
|---|---|
| `User` | `orders()` hasMany (customer_id), `aiConversations()`, `assignedTasks()` (assigned_to), `submissions()` (submitted_by) |
| `Service` | `orders()` hasMany |
| `Order` | `customer()` belongsTo User, `service()`, `payments()` hasMany, `project()` hasOne, `aiConversation()` hasOne, `revisionRequests()` hasMany, `portfolioItem()` hasOne |
| `Payment` | `order()` belongsTo |
| `Project` | `order()`, `tasks()` hasMany, `allTasksApproved()` |
| `Task` | `project()`, `assignee()` (User), `submissions()` |
| `TaskSubmission` | `task()`, `submitter()` |
| `RevisionRequest`, `PortfolioItem`, `AiConversation` | `order()` belongsTo |

**Order model-এর বিশেষ জিনিস** (`Order.php`):
- Status constant: `Order::PENDING = 'Pending'` ইত্যাদি। String বারবার না লিখে constant, তাই বানান ভুলের সুযোগ নেই।
- `ADVANCE_PERCENT = 30`
- `advanceAmount()` = price × 30 / 100, `finalAmount()` = price − advance। 10,000 হলে 3,000 আর 7,000।

**User model** (`User.php`):
- `homePath()`: role অনুযায়ী নিজের home (customer → `/customer`, admin → `/admin`, team_member → `/team`)।
- `casts()`-এ `'password' => 'hashed'`: password save করার সময় **নিজে থেকেই bcrypt hash** হয়। Database-এ কখনো আসল password থাকে না।
- `isAdmin()`, `isCustomer()`, `isTeamMember()`, `isActive()`: ছোট helper।

**`$fillable`**: কোন field গুলো `create()`/`update()` দিয়ে একসাথে বসানো যাবে তার তালিকা (**mass assignment protection**)।

#### Seeder
ফাইল: `backend/database/seeders/DatabaseSeeder.php`। চালানো: `php artisan db:seed`।
- ৩টা account: admin, team member, customer (login তথ্য ফাইলের উপরে comment-এ আছে)।
- ৫টা service: Business, E-commerce, Portfolio, Landing Page, Website Redesign।
- ৩টা Completed নমুনা order + portfolio item (ছবি: `backend/public/portfolio-samples/sample-1..3.svg`)।
- `updateOrCreate()` ব্যবহার করেছি, তাই seeder দুবার চালালেও duplicate হয় না।
- **Admin কেন seeder দিয়ে?** Requirement অনুযায়ী admin নিজে register করতে পারে না; admin হলো system account।

### ৩.২ Day 12: Authentication (Session login), Role, Validation

> আগে এখানে Sanctum token আর Postman ছিল। Blade-এ যাওয়ার পর Laravel-এর নিজের **session login** ব্যবহার করি; `personal_access_tokens` table একটা migration (`2026_11_19_000001_drop_personal_access_tokens_table.php`) দিয়ে মুছে ফেলা হয়েছে।

#### Session login কীভাবে কাজ করে
1. User login form পাঠায় → server email আর password মেলায় → `Auth::login($user)`।
2. Laravel user-এর id **session**-এ রাখে (session-এর data database-এর `sessions` table-এ, কারণ `.env`-এ `SESSION_DRIVER=database`)।
3. Browser একটা **cookie** পায়, যাতে শুধু session-এর id থাকে। পরের প্রতিটা request-এ browser নিজেই cookie পাঠায়।
4. `auth` middleware cookie দেখে session খোঁজে → `$request->user()` পাওয়া যায়।
5. Login-এর পর `session()->regenerate()`: নতুন session id (session fixation attack আটকায়)।
6. Logout-এ `Auth::logout()`, `session()->invalidate()` আর `regenerateToken()`: পুরনো session আর কাজ করে না।

#### Web Route (`backend/routes/web.php`)
| Method | URL | কে | কাজ |
|---|---|---|---|
| GET / POST | `/login` | শুধু guest (প্রতি মিনিটে ১০ বার POST) | Login page / login করা |
| GET / POST | `/admin/login` | শুধু guest | Admin Login page (শুধু admin ঢুকতে পারে) |
| GET / POST | `/register` | শুধু guest | Register page / customer account বানানো |
| POST | `/logout` | login করা | logout |
| GET | `/`, `/services`, `/portfolio`, `/contact` | সবাই | public page (Day 15) |

- `guest` middleware: login করা user `/login` খুললে নিজের home-এ চলে যায়।
- `throttle:10,1` = **১ মিনিটে সর্বোচ্চ ১০ বার**। Password অনুমান করে বারবার চেষ্টা (brute force) আটকায়।
- প্রতিটা route-এর একটা নাম আছে (`->name('login')`), তাই Blade-এ `route('login')` লিখলেই URL পাওয়া যায়।
- `routes/api.php`-এ এখন শুধু SSLCOMMERZ-এর payment callback আছে (ওগুলো অন্য website থেকে আসে, তাই session আর CSRF ছাড়া)।

#### FormRequest (Validation)
ফাইল: `backend/app/Http/Requests/Auth/`
- `RegisterRequest`:
  - name: required, max 100
  - email: required, email, **unique:users**
  - phone: regex `/^01[3-9]\d{8}$/` (বাংলাদেশি mobile: 01 দিয়ে শুরু, তৃতীয় সংখ্যা 3–9, মোট ১১ সংখ্যা)
  - password: **confirmed** (password_confirmation মিলতে হবে), কমপক্ষে ৮ অক্ষর, অক্ষর + সংখ্যা দুটোই
- `LoginRequest`: email আর password লাগবে।
- কোনো নিয়ম না মিললে Laravel **নিজেই আগের form-এ ফেরত পাঠায়**, সাথে error message আর লেখা মানগুলো (password ছাড়া); controller চলেই না। Blade-এ `@error('email')` দিয়ে field-এর নিচে message দেখাই, `old('email')` দিয়ে আগের লেখা ফেরত বসাই।

#### AuthController (`backend/app/Http/Controllers/Web/AuthController.php`)
- **register:** প্রতিটা field আলাদা করে বসায় (`$user->name = $request->name` ...)। **role সবসময় customer** বসায়; কেউ `role=admin` পাঠালেও কাজ হবে না। তারপর সাথে সাথে login করিয়ে `/customer`-এ পাঠায়।
- **login / adminLogin:** দুটোই `attemptLogin()` helper ব্যবহার করে।
  - ভুল email আর ভুল password-এ **একই message** ("The email or password is incorrect.")। আলাদা message দিলে attacker বুঝে যেত কোন email registered।
  - `Hash::check()` দিয়ে hash মেলায়।
  - **inactive** account (admin deactivate করলে) login করতে পারে না।
  - Admin Login page-এ customer বা team member-এর ঠিক password দিলেও ঢুকতে দেয় না।
  - `redirect()->intended(...)`: login-এর আগে কোনো protected page খুলতে চাইলে login-এর পর সেখানে ফেরত পাঠায়, নাহলে নিজের home-এ (`homePath()`)।
- **logout:** session মুছে Home page-এ পাঠায়।

#### Role middleware (`backend/app/Http/Middleware/EnsureRole.php`)
```php
public function handle(Request $request, Closure $next, string ...$roles)
{
    if (! $user || ! in_array($user->role, $roles, true)) {
        if ($user) {
            return redirect($user->homePath());   // ভুল role: নিজের home-এ
        }
        return redirect()->route('login');         // login নেই: Login page-এ
    }
    return $next($request);
}
```
- `bootstrap/app.php`-এ এর ছোট নাম `role` রাখা হয়েছে।
- ব্যবহার: `->middleware('role:admin')` বা `role:admin,team_member`।
- Website-এ error page-এর বদলে user-কে তার নিজের জায়গায় পাঠাই (customer `/admin` খুললে `/customer`-এ যায়)। Data আটকানো আগের মতোই: অনুমতি ছাড়া controller চলেই না।

#### bootstrap/app.php
- `redirectGuestsTo(...)`: login ছাড়া কেউ protected page খুললে Login page-এ পাঠায়; `/admin...` হলে Admin Login page-এ।
- `redirectUsersTo(...)`: login করা user `/login` বা `/register` খুললে নিজের home-এ পাঠায়।

#### Postman কেন নেই?
API আর নেই, সব page Blade form দিয়ে চলে। তাই Postman collection মুছে ফেলা হয়েছে। এর বদলে **PHPUnit feature test** (`backend/tests/Feature/`) প্রতিটা নিয়ম automatic পরীক্ষা করে: `php artisan test`।

---

## অংশ ৪: Week 3 Frontend (Day 13–15), Laravel Blade

> আগে এই অংশ ছিল আলাদা React (Vite) project (`frontend/`)। ১৯ নভেম্বর ২০২৬-এ সেটা মুছে পুরো frontend **Laravel Blade**-এ নতুন করে লেখা হয়েছে। Page, design আর কাজ একই আছে; শুধু HTML এখন server-এ (Laravel) তৈরি হয়।

### ৪.১ Day 13: Setup, Register/Login page

**Blade কী?** Laravel-এর template ভাষা। `.blade.php` ফাইলে সাধারণ HTML লিখি, আর মাঝে `{{ $name }}` (মান দেখানো), `@if`, `@foreach`, `@csrf`-এর মতো ছোট command। Controller `view('pages.home', [...])` দিয়ে page বানিয়ে browser-এ পাঠায়।

| ফাইল | কাজ |
|---|---|
| `backend/vite.config.js` | Laravel আর Tailwind plugin; `resources/css/app.css` আর `resources/js/app.js` build করে |
| `backend/resources/css/app.css` | `@import 'tailwindcss';` আর `@source` (Tailwind কোন ফাইলে class খুঁজবে) |
| `backend/resources/js/app.js` | খুব ছোট JavaScript: mobile-এর "Menu" বাটন, আর admin price লিখলে 30%/70% হিসাব দেখানো |
| `backend/config/company.php` | company-র নাম, ঠিকানা, ফোন, email এক জায়গায় (**এখন নমুনা, আসল তথ্য বসাতে হবে**) |

- Layout-এ `@vite([...])` লিখলে build করা CSS/JS page-এ যোগ হয়। প্রথমবার `npm install` আর `npm run build` লাগে; Blade বা CSS বদলানোর সময় `npm run dev`।
- **CORS আর API URL আর লাগে না:** page আর server একই জায়গা (127.0.0.1:8000) থেকে আসে।

**Folder (`backend/resources/views/`):**
| Folder | কী আছে |
|---|---|
| `layouts/` | `public.blade.php` (navbar + footer), `dashboard.blade.php` (sidebar), `auth.blade.php` (login/register-এর ছোট বাক্স) |
| `components/` | ছোট reusable অংশ: `form-input`, `form-textarea`, `section-title`, `service-card`, `portfolio-card`, `status-badge`, `info-item` |
| `pages/` | public page: home, services, portfolio, contact |
| `auth/` | login (Login আর Admin Login দুটোই একই ফাইল), register |
| `customer/`, `admin/`, `team/` | role অনুযায়ী dashboard আর order page |

#### `components/form-input.blade.php`
Label + input + error, একসাথে। ব্যবহার: `<x-form-input label="Email" name="email" type="email" />`।
- `old('email')`: error হয়ে form ফেরত এলে user-এর লেখা আবার বসায় (password কখনো না)।
- `@error('email') ... @enderror`: Laravel validation-এর message field-এর নিচে লাল রঙে; error থাকলে border-ও লাল।

#### `auth/register.blade.php` আর `auth/login.blade.php`
- সাধারণ HTML `<form method="POST">`। ভেতরে **`@csrf`**: একটা লুকানো গোপন key; Laravel key ছাড়া form নেয় না (অন্য website থেকে নকল form পাঠানো আটকায়, CSRF attack)।
- Validation শুধু server-এ (FormRequest)। ভুল হলে Laravel একই page-এ ফেরত পাঠায়, প্রতিটা field-এর নিচে message।
- `novalidate`: browser-এর নিজের popup বন্ধ, যাতে সব message একই রকম (Laravel-এর) দেখায়।
- Login page একটাই ফাইল: `$adminOnly` true হলে "Admin Login" লেখা, Register link থাকে না।

### ৪.২ Day 14: Login মনে রাখা, Role অনুযায়ী page, Layout

#### Login মনে রাখা: session
React-এ Context আর localStorage লাগত। Blade-এ লাগে না: login-এর তথ্য server-এর **session**-এ থাকে। যেকোনো Blade page-এ `auth()->user()` বা `@auth ... @endauth` লিখলেই user পাওয়া যায়। Page reload করলেও login থাকে, কারণ browser cookie পাঠায়।

#### Protected page: `auth` আর `role` middleware (`routes/web.php`)
```php
Route::middleware('auth')->group(function () {
    Route::middleware('role:customer')->group(function () { /* /customer/... */ });
    Route::middleware('role:admin')->group(function ()    { /* /admin/... */ });
    Route::middleware('role:team_member')->group(function () { /* /team */ });
});
```
- Login নেই → Login page-এ পাঠায় (`/admin...` হলে Admin Login page-এ)। Login-এর পর `intended()` আগের page-এ ফেরত পাঠায়।
- ভুল role → নিজের home-এ (customer `/admin` খুললে `/customer`)।
- React-এর ProtectedRoute শুধু browser-এ page লুকাত; এখন page নিজেই server-এ আটকায়, তাই নিরাপত্তা আর UX এক জায়গায়।

#### Role অনুযায়ী home: `User::homePath()`
customer → `/customer`, admin → `/admin`, team_member → `/team`। Login, register আর ভুল role, সব জায়গায় এটা ব্যবহার হয়।

#### Layout: `@extends` আর `@section`
```blade
@extends('layouts.public')
@section('title', 'Services')
@section('content')
    ...page...
@endsection
```
- `layouts/public.blade.php`: উপরে navbar (Home, Services, Portfolio, Contact; login থাকলে "My Account", না থাকলে Login/Register), mobile-এ "Menu" বাটন, নিচে footer। `@yield('content')`-এ page বসে।
- `layouts/dashboard.blade.php`: বাম পাশে sidebar (role অনুযায়ী আলাদা menu, চালু page নীল), উপরে নাম + role badge + Logout বাটন (POST form, `@csrf` সহ)। Success/error message (`session('success')`) এখানেই দেখায়।

### ৪.৩ Day 15: Public Website

#### Controller: `backend/app/Http/Controllers/Web/PageController.php`
- `home()`: চালু service, সর্বশেষ ৩টা portfolio কাজ, আর "How it works"-এর ৪ ধাপ → `pages.home` view।
- `services()`, `portfolio()`, `contact()`: একই ভাবে নিজের view।
- `activeServices()`: শুধু `is_active = true` service।
- `portfolioItems()`: শুধু সেই কাজ যেগুলোর order **Completed** আর customer **অনুমতি দিয়েছে** (`portfolio_permission = true`), `whereHas('order', ...)` দিয়ে।

#### View
| ফাইল | কাজ |
|---|---|
| `components/section-title.blade.php` | শিরোনাম + ছোট লেখা |
| `components/service-card.blade.php` | service + "Order this service" (`/customer/orders/new?service=ID`) |
| `components/portfolio-card.blade.php` | ছবি, service, title, "Visit website" |
| `pages/home.blade.php` | Hero, service, "How it works" ৪ ধাপ, সর্বশেষ ৩টা কাজ |
| `pages/services.blade.php` | সব service |
| `pages/portfolio.blade.php` | সব portfolio; কিছু না থাকলে "No projects to show yet." |
| `pages/contact.blade.php` | `config('company.phone')` ইত্যাদি; contact form নেই, কারণ chat/ticket **Out of Scope** |

- `@foreach ($services as $service)` দিয়ে প্রতিটা service-এর card; `@if ($portfolio->isEmpty())` হলে card-এর বদলে message।
- `{{ }}` নিজে থেকেই লেখা **escape** করে (`<script>` লেখা থাকলেও চলবে না), তাই XSS থেকে সুরক্ষা।

**Responsive:** Tailwind-এ `grid sm:grid-cols-2 lg:grid-cols-3`: ছোট screen-এ ১ কলাম, মাঝারিতে ২, বড়তে ৩। `md:hidden` = মাঝারি বা বড় screen-এ লুকানো। Mobile (375px) আর desktop (1280px) দুটোতেই test করা।

### ৪.৪ একটা পুরো request শুরু থেকে শেষ (Login)
1. User `/login` খোলে → `AuthController@showLogin` → `auth/login.blade.php` (ভেতরে `@csrf` key)।
2. Email, password লিখে Login চাপে → browser form POST করে `/login`-এ।
3. Laravel: CSRF key চেক → `guest` আর `throttle` middleware → `LoginRequest` validation → `AuthController@login`।
4. Controller database-এ user খোঁজে, `Hash::check`, active চেক → `Auth::login()` → নতুন session id।
5. `redirect()->intended('/customer')` → browser `/customer` চায় (cookie সহ)।
6. `/customer` → `auth` (session-এ user আছে) → `role:customer` → `DashboardController@customer` → `layouts/dashboard` + `customer/dashboard.blade.php`।
7. ভুল password হলে ধাপ ৪-এ `back()->withErrors(...)` → Login page আবার, email-এর নিচে লাল message।

---

## অংশ ৫: Viva-তে সম্ভাব্য প্রশ্ন আর উত্তর

### Project আর Requirement
**১. আপনার project কোন সমস্যা সমাধান করে?**
Web design company-র order, payment, task আর review chat-phone-এ চলে, কিছু এক জায়গায় track হয় না। আমাদের system একটা পুরো order-to-delivery workflow এক জায়গায় আনে, যেখানে প্রতিটা ধাপের status আর payment রেকর্ড থাকে।

**২. Success কীভাবে মাপবেন?**
Feature-এর সংখ্যা দিয়ে না। একজন customer, একজন admin আর কয়েকজন team member দিয়ে পুরো workflow (order থেকে delivery) শেষ পর্যন্ত কাজ করলে project সফল।

**৩. কেন Agile (Incremental)?**
প্রতি সপ্তাহে একটা module বানিয়ে test করে supervisor-কে দেখাতে পারি। Requirement বদলালে (যেমন AI feature) পরের increment-এ যোগ করা যায়। Waterfall-এ সব শেষে দেখানো হতো, ভুল দেরিতে ধরা পড়ত।

**৪. MoSCoW কী?**
Requirement-কে Must have, Should have, Could have, Won't have, এই চার ভাগে সাজানোর পদ্ধতি। সময় কম হলে আগে Must have বানাই।

**৫. Functional আর Non-functional requirement-এর পার্থক্য?**
Functional = system কী করবে (যেমন "customer order দিতে পারবে")। Non-functional = কতটা ভালোভাবে করবে (security, usability, reliability, performance)। যেমন "password hash করে রাখা হবে" non-functional (security)।

**৬. Payment Gateway কেন actor না?**
Actor হলো যে system-এর সাথে কাজ শুরু করে। Gateway নিজে থেকে কিছু শুরু করে না; আমাদের system ওকে ডাকে। তাই এটা বাইরের system/service, swim-lane-এ আলাদা lane হিসেবে দেখিয়েছি।

**৭. AI feature কেন যোগ করলেন, আর এর সীমা কী?**
Customer অনেক সময় বোঝাতে পারে না কী website চায়। AI Order Assistant প্রশ্ন করে order form পূরণে সাহায্য করে। কিন্তু AI price ঠিক করে না, approve করে না; customer নিজে form দেখে edit করে submit করে, আর AI কাজ না করলেও সাধারণ form কাজ করে।

### Database
**৮. Normalization কী, কেন করলেন?**
Data-র duplicate কমাতে আর update-এর সমস্যা এড়াতে table ভাগ করা। 1NF: প্রতিটা ঘরে একটাই মান। 2NF: পুরো primary key-র উপর নির্ভরশীল। 3NF: non-key field অন্য non-key field-এর উপর নির্ভর করে না। যেমন customer-এর নাম orders table-এ না রেখে users table-এ রেখে customer_id দিয়ে যুক্ত করেছি।

**৯. Migration কেন ব্যবহার করলেন, phpMyAdmin-এ table বানালেন না কেন?**
Migration হলো table-এর code। যেকোনো computer-এ এক command-এ (`php artisan migrate`) একই database হয়, Git-এ ইতিহাস থাকে, ভুল হলে `migrate:rollback` করা যায়।

**১০. Foreign key আর CHECK constraint কেন?**
Foreign key: এমন order হবে না যার customer বা service নেই। CHECK: price > 0, amount > 0, progress 0–100; application-এ bug থাকলেও database ভুল data নেবে না।

**১১. transaction_id কেন unique?**
একই payment দুবার confirm হয়ে দুবার টাকা গোনা বা order দুবার বদলানো আটকাতে।

**১২. projects.order_id কেন unique?**
Business rule: একটা order-এর জন্য একটাই project। Unique দিলে database নিজেই দ্বিতীয়টা আটকায়।

**১৩. hasMany, belongsTo, hasOne-এর পার্থক্য?**
User hasMany Order (একজন customer-এর অনেক order)। Order belongsTo User (প্রতিটা order একজনের, foreign key `customer_id` orders table-এ)। Order hasOne Project (একটা order-এর একটাই project)।

**১৪. Seeder কী? Admin কেন seeder দিয়ে?**
Seeder database-এ শুরুর data বসায়। Requirement অনুযায়ী admin register করতে পারে না (system account), তাই seeder দিয়ে বানানো। `updateOrCreate` তাই দুবার চালালেও duplicate হয় না।

**১৫. `$fillable` কী?**
Mass assignment protection। শুধু তালিকার field গুলো `create()` দিয়ে বসানো যায়। কেউ request-এ বাড়তি field পাঠালেও (যেমন `is_admin`) বসবে না।

### Authentication আর Security
**১৬. Password কীভাবে রাখেন?**
User model-এ `'password' => 'hashed'` cast। Save করার সময় bcrypt hash হয়। Login-এ `Hash::check()` দিয়ে মেলাই। Database leak হলেও আসল password পাওয়া যাবে না।

**১৭. Login কীভাবে মনে থাকে (session)?**
Login সফল হলে `Auth::login($user)` user-এর id session-এ রাখে (`sessions` table-এ)। Browser একটা cookie পায় যাতে শুধু session id থাকে, আর প্রতিটা request-এ cookie নিজেই যায়। `auth` middleware cookie দিয়ে session খুঁজে user বের করে। Logout-এ session মুছে যায়।

**১৮. আগে Sanctum token ছিল, এখন session কেন?**
আগে React আলাদা app ছিল, আলাদা port-এ; তাই token লাগত। এখন page আর server একই Laravel app, তাই Laravel-এর নিজের session সবচেয়ে সহজ: token বানানো, রাখা, header-এ পাঠানো, CORS কিছুই লাগে না। ভবিষ্যতে mobile app বানালে তখন API আর token আবার যোগ করা যাবে।

**১৯. Session cookie কতটা নিরাপদ? CSRF কী?**
Cookie-টা **httpOnly**, তাই JavaScript পড়তে পারে না (localStorage-এর token-এর মতো XSS-এ চুরি হয় না)। কিন্তু cookie নিজে থেকে যায় বলে অন্য website একটা নকল form দিয়ে আমাদের site-এ request পাঠাতে পারত (CSRF)। তাই প্রতিটা form-এ `@csrf` লুকানো key দিই; key ছাড়া Laravel request নেয় না (419)। এছাড়া login-এর পর `session()->regenerate()` session fixation আটকায়।

**২০. কেউ register-এ `role=admin` পাঠালে কী হবে?**
কিছুই হবে না। Controller প্রতিটা field আলাদা করে বসায় আর role সবসময় `customer` বসায়; form থেকে role নেয়ই না।

**২১. Login-এ ভুল email আর ভুল password-এ একই message কেন?**
আলাদা message দিলে attacker বুঝে যেত কোন email registered (user enumeration)। একই message দিলে সেটা জানা যায় না।

**২২. throttle:10,1 কী?**
একই জায়গা থেকে ১ মিনিটে সর্বোচ্চ ১০ বার register/login চেষ্টা। বেশি হলে 429 (Too Many Requests)। Brute force password guessing আটকায়।

**২৩. Login ছাড়া বা ভুল role-এ protected page খুললে কী হয়?**
Login ছাড়া: `auth` middleware Login page-এ পাঠায় (admin page হলে Admin Login page-এ), আর login-এর পর `intended()` আগের page-এ ফেরত আনে। ভুল role: `EnsureRole` নিজের home-এ পাঠায়। অন্যের order খুললে 404, যাতে order আছে কিনা সেটাও বোঝা না যায়।

**২৪. Validation ব্যর্থ হলে কী হয়?**
FormRequest নিজেই আগের page-এ ফেরত পাঠায়, সাথে `$errors` আর আগের লেখা (`old()`)। Blade-এ `@error('field')` দিয়ে প্রতিটা field-এর নিচে message দেখাই। Controller চলেই না, তাই ভুল data database-এ যায় না।

**২৫. Role middleware কীভাবে কাজ করে?**
`EnsureRole` route-এ লেখা role তালিকা (`role:admin`) নেয়, login করা user-এর role তালিকায় আছে কিনা দেখে; না থাকলে নিজের home-এ redirect, থাকলে `$next($request)` দিয়ে controller-এ যেতে দেয়।

**২৬. Menu-তে link না দেখালেই কি যথেষ্ট?**
না। Menu লুকানো শুধু সুবিধার জন্য; কেউ address bar-এ URL লিখে বা নকল form পাঠিয়ে চেষ্টা করতে পারে। তাই প্রতিটা route-এ `auth` আর `role` middleware, আর controller-এ order-এর মালিক কিনা চেক। Feature test (`OrderWorkflowTest`) এগুলো পরীক্ষা করে: যেমন customer admin-এর approve URL-এ POST করলেও order বদলায় না।

**২৭. Deactivated team member কী করতে পারে?**
Login করতে পারে না। AuthController-এ `isActive()` চেক করে message দেয়: "This account has been deactivated."

**২৮. FormRequest কেন, controller-এ validation না কেন?**
Validation আলাদা class-এ থাকলে controller ছোট আর পরিষ্কার থাকে, নিয়ম এক জায়গায় থাকে, আর একই নিয়ম আবার ব্যবহার করা যায়। ব্যর্থ হলে controller চলেই না।

**২৯. Phone-এর regex `/^01[3-9]\d{8}$/` ব্যাখ্যা করুন।**
`^` শুরু, `01` দিয়ে শুরু, তারপর 3–9-এর একটা সংখ্যা (বাংলাদেশি operator code), তারপর আরও ৮টা সংখ্যা, `$` শেষ। মোট ১১ সংখ্যা, যেমন 01712345678।

### Blade (আগে React)
**৩০. React বাদ দিয়ে Blade কেন?**
একটা project-এ সব: চালানো (`php artisan serve` একটাই), বোঝা আর ব্যাখ্যা করা সহজ। আলাদা API, token, CORS, Axios-এর দরকার নেই, তাই ভুলের জায়গা কম। আমাদের page-গুলো বেশিরভাগ form আর table, যেখানে React-এর বিশেষ সুবিধা কম লাগে। সব business rule আগের মতোই Laravel-এ। (Requirement-এ React ছিল, তাই supervisor-এর অনুমতি নিতে হবে।)

**৩১. Blade-এ `{{ }}` আর `{!! !!}`-এর পার্থক্য?**
`{{ $x }}` লেখাকে escape করে দেখায়: কেউ নামে `<script>` লিখলেও সেটা লেখা হিসেবে দেখাবে, চলবে না (XSS থেকে সুরক্ষা)। `{!! $x !!}` escape করে না; আমরা ব্যবহার করি না।

**৩২. Layout কীভাবে কাজ করে (`@extends`, `@section`, `@yield`)?**
Layout-এ পুরো page-এর কাঠামো (head, menu, footer) একবার লিখি, মাঝে `@yield('content')`। প্রতিটা page `@extends('layouts.public')` লিখে শুধু নিজের `@section('content')` দেয়। React-এর `<Outlet />`-এর মতো।

**৩৩. Blade component (`<x-form-input>`) কেন?**
একই HTML বারবার না লিখে এক জায়গায় রাখা। Form input-এর design বা error দেখানোর নিয়ম বদলাতে এক ফাইল বদলালেই সব form বদলায়। `@props` দিয়ে বাইরে থেকে মান নেয় (React-এর props-এর মতো)।

**৩৪. `@csrf` কী?**
Form-এর ভেতরে একটা লুকানো গোপন key। Laravel প্রতিটা POST-এ key মেলায়; না মিললে 419। অন্য website থেকে পাঠানো নকল form (CSRF attack) আটকায়।

**৩৫. `old()` আর `@error` কী?**
Validation ব্যর্থ হয়ে form ফেরত এলে `old('email')` user-এর আগের লেখা আবার বসায়, যাতে আবার লিখতে না হয়। `@error('email')` ওই field-এর message দেখায়। Password-এ `old()` দিই না।

**৩৬. Success বা error message কীভাবে দেখায়?**
Controller `redirect()->with('success', '...')` দেয়। Message শুধু পরের একটা page-এর জন্য session-এ থাকে (flash)। `layouts/dashboard.blade.php` `session('success')` থাকলে সবুজ, `session('error')` থাকলে লাল বাক্সে দেখায়।

**৩৭. Page reload করলে login থাকে কীভাবে?**
Login-এর তথ্য server-এর session-এ, browser-এ শুধু cookie। Reload করলেও cookie যায়, তাই login থাকে। React-এর মতো `GET /me` বা loading অবস্থা লাগে না।

**৩৮. Login-এর পর আগের page-এ ফেরত যায় কীভাবে?**
`auth` middleware Login page-এ পাঠানোর সময় আগের URL session-এ মনে রাখে। Login সফল হলে `redirect()->intended(...)` সেখানে পাঠায়। তাই "Order this service" থেকে এলে login-এর পর সেই service বাছাই করা অবস্থায় Place Order page খোলে।

**৩৯. Vite আর `npm run build` এখন কী কাজে লাগে?**
শুধু CSS (Tailwind) আর ছোট `app.js` বানাতে। Tailwind শুধু ব্যবহৃত class রেখে ছোট CSS ফাইল বানায় (`public/build/`)। Blade-এ `@vite([...])` সেই ফাইল যোগ করে। PHP আর Blade-এর জন্য build লাগে না।

**৪০. গোপন key (যেমন payment store password) কোথায় থাকে?**
শুধু Laravel-এর `.env`-এ, server-এ। Blade server-এ চলে, তাই browser কখনো এগুলো দেখে না। `.env` Git-এ যায় না।

### Public website আর Design
**৪১. Responsive কীভাবে করলেন?**
Tailwind-এর breakpoint prefix (`sm:`, `md:`, `lg:`)। Mobile-first: class ছাড়া মানে mobile, `lg:grid-cols-3` মানে বড় screen-এ ৩ কলাম। 375px আর 1280px-এ test করেছি, পাশে scroll নেই।

**৪২. Portfolio-তে কোন কাজ দেখায়?**
শুধু Completed order, যেখানে customer অনুমতি দিয়েছে (`portfolio_permission = true`)। Business rule 8.3। অনুমতি ছাড়া কারো কাজ public করা যায় না।

**৪৩. Contact form নেই কেন?**
Chat আর support ticket requirement-এর Out of Scope-এ। তাই Contact page-এ ফোন, email আর "Place an Order" দিয়েছি।

**৪৪. Reusable component-এর সুবিধা?**
একবার লিখে বারবার ব্যবহার। যেমন `service-card` বা `status-badge`-এর design বদলাতে চাইলে এক ফাইল বদলালেই পুরো site বদলায়, আর সব জায়গায় চেহারা একই থাকে।

**৪৫. Services page-এ সব service দেখায় না কেন?**
শুধু চালু service (`is_active = true`)। Admin কোনো service বন্ধ করলে সেটা page-এ দেখায় না, আর কেউ হাতে ID লিখে সেটার order দিতে চাইলেও `StoreOrderRequest` আটকায়।

### Testing আর Tools
**৪৬. কীভাবে test করেছেন?**
- **PHPUnit feature test** (`php artisan test`): `backend/tests/Feature/OrderWorkflowTest.php`-এ ২০টা test (Day 20): order দেওয়া, ভুল form, login ছাড়া বা ভুল role-এ আটকানো, admin approve/reject, শুধু Pending order review, offer accept/decline, অন্যের order-এ 404, accept-এর আগে payment না, 30%/70% হিসাব, আর পুরো flow। প্রতিটা test নিজের খালি database-এ চলে (`RefreshDatabase`, SQLite in memory), তাই আসল data নষ্ট হয় না।
- **Relationship test:** 10,000 price-এ advance 3,000 আর final 7,000; duplicate transaction, amount 0, progress 150 আর দ্বিতীয় project database আটকায়।
- **Browser:** তিন role দিয়ে login/redirect, ভুল input-এ field-এর নিচে message, mobile আর desktop layout।
- (আগে React-এর সময় Postman দিয়ে API test করা হতো; API না থাকায় এখন feature test সেই কাজ করে।)

**৪৭. Git/GitHub কীভাবে ব্যবহার করছেন?**
Repo: `github.com/NishatTasnim388/web_design`। `.env` Git-এ যায় না (`.gitignore`), কারণ এতে password থাকে; বদলে `.env.example` থাকে।

**৪৮. AI tool ব্যবহার করেছেন?**
সৎভাবে বলবেন যে করেছেন, আর university-র নিয়ম অনুযায়ী report-এ উল্লেখ করবেন। প্রতিটা code পড়ে, test করে বুঝেছেন, আর প্রতিটা module ব্যাখ্যা করতে পারেন, এটাই গুরুত্বপূর্ণ।

---

## অংশ ৬: নিজে করে দেখার তালিকা (viva-র আগে)
1. XAMPP-এ MySQL চালু → `cd backend` → `php artisan serve` → browser-এ http://127.0.0.1:8000 । (CSS না এলে একবার `npm run build`।)
2. `php artisan migrate:fresh --seed` দিলে কী হয় দেখুন (**সাবধান: সব data মুছে যায়**)।
3. `php artisan test` চালান → সব test সবুজ (passed) দেখুন। তারপর Register page-এ ভুল phone দিয়ে দেখুন, field-এর নিচে কী message আসে।
4. Browser-এ customer হিসেবে login করে `/admin` লিখে দেখুন, কোথায় পাঠায়।
5. Browser DevTools → Application → Cookies-এ session cookie দেখুন (HttpOnly ✓); Elements-এ form-এর ভেতরে লুকানো `_token` (CSRF key) দেখুন।
6. phpMyAdmin-এ `users` table-এ password-এর hash দেখুন।
