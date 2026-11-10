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
| Backend | Laravel 12 (PHP 8.2), REST API | MVC, migration, Eloquent, validation সব built-in; শেখা সহজ |
| Auth | Laravel Sanctum (Bearer token) | SPA/API-এর জন্য হালকা token system |
| Frontend | React 19 + Vite | component-based UI, Vite খুব দ্রুত dev server |
| Style | Tailwind CSS v4 | class দিয়ে দ্রুত responsive design |
| Database | MySQL (XAMPP-এর MariaDB 10.4) | relational data, foreign key, সহজে চালানো যায় |
| HTTP | Axios | interceptor দিয়ে token যোগ করা সহজ |
| Testing tool | Postman | API হাতে-কলমে test |

**Architecture:** React (port 5173) আর Laravel (port 8000) আলাদা চলে। React শুধু JSON চায় আর দেখায়; সব নিয়ম (validation, role check, business rule) Laravel-এ।

```
Browser (React)  --HTTP/JSON + Bearer token-->  Laravel API  --SQL-->  MySQL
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
| `..._create_personal_access_tokens_table` | personal_access_tokens | Sanctum-এর token রাখে |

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
- `HasApiTokens` trait: Sanctum token বানানোর ক্ষমতা দেয় (`createToken()`)।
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

### ৩.২ Day 12: Authentication (Sanctum), Role, Validation

#### Sanctum token কীভাবে কাজ করে
1. User login করে → server `createToken('web')->plainTextToken` বানায়, যেমন `14|Uqtd...`।
2. Token-এর **hash** `personal_access_tokens` table-এ থাকে; আসল token শুধু browser পায়।
3. Browser পরের প্রতিটা request-এ header পাঠায়: `Authorization: Bearer 14|Uqtd...`
4. `auth:sanctum` middleware token মিলিয়ে দেখে কে request করছে → `$request->user()`।
5. Logout করলে `currentAccessToken()->delete()`, token মুছে যায়, আর কাজ করে না।

#### API Route (`backend/routes/api.php`)
সব URL `/api` দিয়ে শুরু হয়।
| Method | URL | কে | কাজ |
|---|---|---|---|
| POST | `/api/register` | সবাই (প্রতি মিনিটে ১০ বার) | customer account বানায় |
| POST | `/api/login` | সবাই (প্রতি মিনিটে ১০ বার) | token দেয় |
| POST | `/api/logout` | login করা | token মুছে |
| GET | `/api/me` | login করা | নিজের তথ্য |
| GET | `/api/services` | সবাই | চালু service (Day 15) |
| GET | `/api/portfolio` | সবাই | portfolio (Day 15) |

`throttle:10,1` = **১ মিনিটে সর্বোচ্চ ১০ বার**। Password অনুমান করে বারবার চেষ্টা (brute force) আটকায়।

#### FormRequest (Validation)
ফাইল: `backend/app/Http/Requests/Auth/`
- `RegisterRequest`:
  - name: required, max 100
  - email: required, email, **unique:users**
  - phone: regex `/^01[3-9]\d{8}$/` (বাংলাদেশি mobile: 01 দিয়ে শুরু, তৃতীয় সংখ্যা 3–9, মোট ১১ সংখ্যা)
  - password: **confirmed** (password_confirmation মিলতে হবে), কমপক্ষে ৮ অক্ষর, অক্ষর + সংখ্যা দুটোই
- `LoginRequest`: email আর password লাগবে।
- কোনো নিয়ম না মিললে Laravel **নিজেই 422** আর error message পাঠায়; controller চলেই না।

#### AuthController (`backend/app/Http/Controllers/Api/AuthController.php`)
- **register:** `$request->validated()` শুধু চেক করা field নেয়। **role সবসময় customer** বসায়; কেউ `role=admin` পাঠালেও কাজ হবে না। 201 + user + token ফেরত।
- **login:**
  - ভুল email আর ভুল password-এ **একই message** ("The email or password is incorrect.")। আলাদা message দিলে attacker বুঝে যেত কোন email registered।
  - `Hash::check()` দিয়ে hash মেলায়।
  - **inactive** account (admin deactivate করলে) login করতে পারে না।
- **logout:** শুধু এই request-এর token মুছে (অন্য device-এর login থাকে)।
- **me:** page reload হলে React এটা দিয়ে user ফেরত পায়।
- **userData():** শুধু id, name, email, phone, role, status পাঠায়; **password কখনো পাঠায় না**।

#### Role middleware (`backend/app/Http/Middleware/EnsureRole.php`)
```php
public function handle(Request $request, Closure $next, string ...$roles)
{
    if (! $user || ! in_array($user->role, $roles, true)) {
        return response()->json(['message' => 'You are not allowed to do this.'], 403);
    }
    return $next($request);
}
```
- `bootstrap/app.php`-এ এর ছোট নাম `role` রাখা হয়েছে।
- ব্যবহার: `->middleware('role:admin')` বা `role:admin,team_member`।
- **401 বনাম 403:** 401 = কে তুমি জানি না (token নেই/ভুল)। 403 = তুমি কে জানি, কিন্তু অনুমতি নেই।

#### bootstrap/app.php
- `shouldRenderJsonWhen(...)`: `/api/...`-এর সব error **JSON** হিসেবে আসে, HTML page না। React তাই সবসময় JSON পায়।

#### Postman
ফাইল: `backend/postman/WebDesignCompany.postman_collection.json`
- Variable: `base_url`, `token`।
- Login request-এর test script token নিজেই `token` variable-এ রাখে, তাই পরের request-এ হাতে বসাতে হয় না।
- Role checks folder: admin/customer/team ping (role middleware test করার জন্য অস্থায়ী route)।

---

## অংশ ৪: Week 3 Frontend (Day 13–15), React

### ৪.১ Day 13: Project setup, Register/Login

**তৈরি:** `npm create vite@latest frontend -- --template react`, তারপর `react-router-dom`, `axios`, `tailwindcss` + `@tailwindcss/vite`।

| ফাইল | কাজ |
|---|---|
| `frontend/vite.config.js` | react() আর tailwindcss() plugin, port 5173 |
| `frontend/src/index.css` | `@import "tailwindcss";` (Tailwind v4-এ এটুকুই লাগে) |
| `frontend/.env` | `VITE_API_URL=http://127.0.0.1:8000/api`। Vite-এ env variable `VITE_` দিয়ে শুরু হতে হয়, তবেই browser code পায় |
| `frontend/.env.example` | অন্যদের জন্য নমুনা; `.env` Git-এ যায় না |

**Folder:** `components/` (ছোট reusable অংশ), `pages/` (পুরো page), `layouts/` (page-এর চারপাশের কাঠামো), `services/` (API), `hooks/` (custom hook), `context/` (global state), `utils/`, `config/`।

**CORS:** React (5173) আর Laravel (8000) আলাদা origin, তাই browser CORS নিয়ম মানে। Laravel 12-এ `config/cors.php` না থাকলেও framework-এর default config `api/*` path-এর জন্য cross-origin request অনুমতি দেয়, তাই আলাদা কিছু করতে হয়নি। আমরা token header দিয়ে auth করি, cookie না, তাই `supports_credentials` লাগে না।

#### `src/services/api.js`: Axios instance
- `baseURL` env থেকে, তাই সব জায়গায় শুধু `api.post('/login', data)` লিখলেই হয়।
- **Request interceptor:** প্রতিটা request যাওয়ার আগে localStorage-এর token থাকলে `Authorization: Bearer ...` header যোগ করে।
- **Response interceptor:** 401 এলে token মুছে দেয় (token মেয়াদোত্তীর্ণ বা ভুল)।
- `fieldErrors(error)`: Laravel-এর `{errors: {email: ['msg']}}` কে `{email: 'msg'}` বানায়, যাতে প্রতিটা input-এর নিচে নিজের error দেখানো যায়।

#### `src/components/FormInput.jsx`
Label + input + error, একসাথে। Error থাকলে লাল border। সব form-এ ব্যবহার হয়।

#### `src/pages/auth/Register.jsx` আর `Login.jsx`
- `useState` দিয়ে form-এর value আর error রাখি।
- Submit-এর আগে **browser-এই validation** (server-এর নিয়মের মতো) → ভুল সাথে সাথে দেখায়।
- তারপর server-এ পাঠাই; 422 এলে `fieldErrors()` দিয়ে field-এর নিচে দেখাই।
- **দুই জায়গায় validation কেন?** Browser-এ = ভালো user experience। Server-এ = আসল নিরাপত্তা (browser code যে কেউ বদলাতে পারে, Postman দিয়ে সরাসরি request পাঠাতে পারে)।

### ৪.২ Day 14: Auth Context, Protected Route, Layout

#### Context API: login-এর তথ্য সব page-এ
- `src/context/auth-context.js`: `createContext(null)`।
- `src/context/AuthProvider.jsx`:
  - state: `user`, `loading`।
  - page খুললে localStorage-এ token থাকলে `GET /me` ডাকে → user ফেরত পায়। (Reload করলে React-এর memory মুছে যায়, কিন্তু token localStorage-এ থাকে।)
  - `login()`, `register()` → token localStorage-এ রাখে, user state-এ রাখে।
  - `logout()` → server-এ token মুছে, তারপর local থেকেও মুছে।
- `src/hooks/useAuth.js`: `useContext(AuthContext)`। যেকোনো component-এ `const { user, logout } = useAuth()`।
- `main.jsx`-এ পুরো app `<AuthProvider>` আর `<BrowserRouter>` দিয়ে মোড়ানো।

**Context কেন, props কেন না?** user অনেক জায়গায় লাগে (navbar, sidebar, page)। Props দিয়ে পাঠালে প্রতিটা স্তর দিয়ে পাস করতে হতো (**prop drilling**)।

#### `src/components/ProtectedRoute.jsx`
```jsx
if (loading) return <p>Loading...</p>                 // token চেক শেষ হওয়া পর্যন্ত অপেক্ষা
if (!user) return <Navigate to="/login" state={{ from: location.pathname + location.search }} />
if (roles && !roles.includes(user.role)) return <Navigate to={homePathFor(user)} />
return <Outlet />                                     // অনুমতি আছে → ভেতরের page দেখাও
```
- Login না থাকলে login page-এ পাঠায়, আর **কোথা থেকে এসেছিল মনে রাখে** (`from`), login-এর পর সেখানে ফেরত পাঠায়। `?service=2`-এর মতো query-ও রাখে।
- ভুল role হলে নিজের home-এ পাঠায় (customer `/admin` খুললে `/customer`-এ যায়)।
- **মনে রাখবেন:** এটা শুধু browser-এ page লুকায়। আসল সুরক্ষা server-এ (`auth:sanctum` + `role`)।

#### `src/utils/roles.js`
`HOME_BY_ROLE` = customer → `/customer`, admin → `/admin`, team_member → `/team`। `homePathFor(user)`, `roleLabel(role)`।

#### Login-এর পর redirect
`Login.jsx`-এ: `if (user) return <Navigate to={location.state?.from ?? homePathFor(user)} />`। Login সফল হলে user বদলায় → page আবার render হয় → সঠিক জায়গায় যায়। (আগে `navigate()` আর এটা দুটো একসাথে থাকায় race হচ্ছিল, তাই একটাই রেখেছি।)

#### Layout
- `src/layouts/PublicLayout.jsx`: উপরে navbar (Home, Services, Portfolio, Contact; login থাকলে "My Account", না থাকলে Login/Register), mobile-এ "Menu" বাটন, নিচে footer। `<Outlet />`-এ page বসে।
- `src/layouts/DashboardLayout.jsx`: বাম পাশে sidebar (role অনুযায়ী আলাদা `MENU`), উপরে নাম + role badge + Logout।

#### `src/App.jsx`: সব route এক জায়গায়
```
PublicLayout → /, /services, /portfolio, /contact
/login, /register (নিজস্ব design)
ProtectedRoute(customer) → DashboardLayout → /customer/...
ProtectedRoute(admin)    → DashboardLayout → /admin/...
ProtectedRoute(team)     → DashboardLayout → /team
*  → "Page not found"
```
**Nested route:** বাইরের route (layout/guard) একবার লিখি, ভেতরের সব page তার `<Outlet />`-এ বসে।

### ৪.৩ Day 15: Public Website

#### Backend: `backend/app/Http/Controllers/Api/PublicController.php`
- `services()`: শুধু `is_active = true` service, শুধু id, name, description।
- `portfolio()`: শুধু সেই কাজ যেগুলোর order **Completed** আর customer **অনুমতি দিয়েছে** (`portfolio_permission = true`), `whereHas('order', ...)` দিয়ে। `?limit=3` (সর্বোচ্চ 50)। `asset($item->image)` ছবির পুরো URL বানায়।

#### Frontend
| ফাইল | কাজ |
|---|---|
| `hooks/useFetch.js` | page খুললে API থেকে data আনে: `const { data, loading, error } = useFetch('/services')`। `cancelled` flag: user page ছেড়ে গেলে পুরনো উত্তর বসায় না |
| `components/Button.jsx` | ৩ ধরনের (primary, secondary, dark); `to` দিলে Link, না দিলে button |
| `components/Card.jsx` | shadow-ওয়ালা সাদা বাক্স |
| `components/SectionTitle.jsx` | শিরোনাম + ছোট লেখা |
| `components/ServiceCard.jsx` | service + "Order this service" (`/customer/orders/new?service=ID`) |
| `components/PortfolioCard.jsx` | ছবি, service, title, "Visit website" |
| `components/LoadState.jsx` | Loading / error / empty / আসল content |
| `config/company.js` | company-র নাম, ঠিকানা, ফোন, email এক জায়গায় (**এখন নমুনা, আসল তথ্য বসাতে হবে**) |
| `pages/public/Home.jsx` | Hero, ৩টা service, "How it works" ৪ ধাপ, সর্বশেষ ৩টা কাজ |
| `pages/public/Services.jsx` | সব service |
| `pages/public/Portfolio.jsx` | সব portfolio |
| `pages/public/Contact.jsx` | company-র তথ্য; contact form নেই, কারণ chat/ticket **Out of Scope** |

**Responsive:** Tailwind-এ `grid sm:grid-cols-2 lg:grid-cols-3`: ছোট screen-এ ১ কলাম, মাঝারিতে ২, বড়তে ৩। `md:hidden` = মাঝারি বা বড় screen-এ লুকানো। Mobile (375px) আর desktop (1280px) দুটোতেই test করা।

### ৪.৪ একটা পুরো request শুরু থেকে শেষ (Login)
1. User `Login.jsx`-এ email, password লিখে Submit চাপে।
2. Browser-এ validation → ঠিক থাকলে `login()` (AuthProvider) → `api.post('/login')`।
3. Axios interceptor header যোগ করে → Laravel `routes/api.php` → `throttle` middleware → `LoginRequest` validation → `AuthController@login`।
4. Controller database-এ user খোঁজে, `Hash::check`, active চেক → token বানায় → JSON ফেরত।
5. React token localStorage-এ, user state-এ রাখে → `Login.jsx` আবার render → `<Navigate>` দিয়ে `/customer` (বা `from`)।
6. `/customer` → `ProtectedRoute` (user আছে, role customer) → `DashboardLayout` → `CustomerDashboard`।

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

**১৭. Sanctum token কীভাবে কাজ করে?**
Login-এ server token বানায়, তার hash `personal_access_tokens`-এ রাখে, আসল token browser পায়। Browser প্রতিটা request-এ `Authorization: Bearer <token>` পাঠায়। `auth:sanctum` middleware মিলিয়ে user খুঁজে দেয়। Logout-এ token মুছে যায়।

**১৮. Session/cookie না দিয়ে token কেন?**
React আর Laravel আলাদা app আর আলাদা port-এ চলে। Token সহজ, REST API-র জন্য stateless, আর ভবিষ্যতে mobile app-ও একই API ব্যবহার করতে পারে।

**১৯. Token localStorage-এ রাখার ঝুঁকি কী?**
XSS (website-এ কেউ JavaScript ঢোকাতে পারলে) token চুরি করতে পারে। আমরা React ব্যবহার করি, যা নিজে থেকে লেখা escape করে, আর `dangerouslySetInnerHTML` ব্যবহার করি না। আরও নিরাপদ বিকল্প httpOnly cookie (Sanctum SPA mode), যা future improvement হিসেবে রাখা যায়।

**২০. কেউ register-এ `role=admin` পাঠালে কী হবে?**
কিছুই হবে না। Controller `$request->validated()` থেকে শুধু চেক করা field নেয়, আর role সবসময় `customer` বসায়।

**২১. Login-এ ভুল email আর ভুল password-এ একই message কেন?**
আলাদা message দিলে attacker বুঝে যেত কোন email registered (user enumeration)। একই message দিলে সেটা জানা যায় না।

**২২. throttle:10,1 কী?**
একই জায়গা থেকে ১ মিনিটে সর্বোচ্চ ১০ বার register/login চেষ্টা। বেশি হলে 429। Brute force password guessing আটকায়।

**২৩. 401 আর 403-এর পার্থক্য?**
401 Unauthenticated: token নেই বা ভুল, system জানে না তুমি কে। 403 Forbidden: system জানে তুমি কে, কিন্তু তোমার role-এর অনুমতি নেই (যেমন customer admin route-এ)।

**২৪. 422 কখন আসে?**
Validation ব্যর্থ হলে (Unprocessable Entity)। Laravel-এর FormRequest নিজেই errors সহ 422 পাঠায়।

**২৫. Role middleware কীভাবে কাজ করে?**
`EnsureRole` route-এ লেখা role তালিকা (`role:admin`) নেয়, login করা user-এর role তালিকায় আছে কিনা দেখে; না থাকলে 403, থাকলে `$next($request)` দিয়ে controller-এ যেতে দেয়।

**২৬. Frontend-এ ProtectedRoute থাকলে backend-এ role check কেন?**
Frontend-এর code user-এর browser-এ চলে, যে কেউ বদলাতে পারে বা Postman দিয়ে সরাসরি API ডাকতে পারে। ProtectedRoute শুধু ভালো UX (ভুল page না দেখানো); আসল সুরক্ষা server-এ।

**২৭. Deactivated team member কী করতে পারে?**
Login করতে পারে না। AuthController-এ `isActive()` চেক করে message দেয়: "This account has been deactivated."

**২৮. FormRequest কেন, controller-এ validation না কেন?**
Validation আলাদা class-এ থাকলে controller ছোট আর পরিষ্কার থাকে, নিয়ম এক জায়গায় থাকে, আর একই নিয়ম আবার ব্যবহার করা যায়। ব্যর্থ হলে controller চলেই না।

**২৯. Phone-এর regex `/^01[3-9]\d{8}$/` ব্যাখ্যা করুন।**
`^` শুরু, `01` দিয়ে শুরু, তারপর 3–9-এর একটা সংখ্যা (বাংলাদেশি operator code), তারপর আরও ৮টা সংখ্যা, `$` শেষ। মোট ১১ সংখ্যা, যেমন 01712345678।

### React
**৩০. Vite কেন, Create React App কেন না?**
Vite অনেক দ্রুত চালু হয় আর বদল সাথে সাথে দেখায় (HMR)। CRA এখন আর রক্ষণাবেক্ষণ হয় না।

**৩১. Component, props, state কী?**
Component = UI-র একটা reusable অংশ (function)। Props = বাইরে থেকে component-এ দেওয়া তথ্য (read-only)। State = component-এর নিজের পরিবর্তনশীল তথ্য (`useState`); বদলালে component আবার render হয়।

**৩২. useEffect কী কাজে লাগিয়েছেন?**
Page খোলার পর একবার কাজ করতে: AuthProvider-এ `GET /me`, আর useFetch-এ API থেকে data আনা। Dependency array (`[url]`) বদলালে আবার চলে।

**৩৩. Custom hook (useAuth, useFetch) কেন?**
একই logic বারবার না লিখে এক জায়গায় রাখা। প্রতিটা page-এ loading/error/data সামলানোর code না লিখে এক লাইনে `useFetch('/services')`।

**৩৪. Context API কেন? Redux না কেন?**
শুধু user আর token global রাখতে হবে, যা ছোট। Context React-এর built-in, বাড়তি library লাগে না। Redux বড় app-এর জটিল state-এর জন্য।

**৩৫. Axios interceptor কী?**
প্রতিটা request বা response-এর মাঝে চলা function। Request interceptor token header যোগ করে, তাই প্রতিটা call-এ হাতে লিখতে হয় না। Response interceptor 401 এলে token মুছে।

**৩৬. Page reload করলে login থাকে কীভাবে?**
Token localStorage-এ থাকে। AuthProvider শুরুতে token দেখে `GET /me` ডাকে, user ফেরত পায়। এই সময় `loading=true` থাকে, তাই ProtectedRoute ভুল করে login page-এ পাঠায় না।

**৩৭. `<Outlet />` কী?**
Nested route-এ ভেতরের page কোথায় বসবে তার জায়গা। Layout একবার লিখি, ভেতরের page বদলায়।

**৩৮. Login-এর পর আগের page-এ ফেরত যায় কীভাবে?**
ProtectedRoute login page-এ পাঠানোর সময় `state={{ from: pathname + search }}` দেয়। Login সফল হলে `location.state.from`-এ পাঠায়। তাই "Order this service" থেকে এলে login-এর পর সেই service বাছাই করা অবস্থায় Place Order page খোলে।

**৩৯. Environment variable `VITE_` দিয়ে কেন?**
Vite নিরাপত্তার জন্য শুধু `VITE_` দিয়ে শুরু variable browser code-এ দেয়। মনে রাখবেন, এগুলো browser-এ দেখা যায়, তাই কোনো গোপন key এখানে রাখা যাবে না (যেমন payment store password শুধু Laravel-এর `.env`-এ)।

**৪০. CORS কী? কীভাবে সমাধান হলো?**
Browser এক origin (localhost:5173) থেকে অন্য origin-এ (127.0.0.1:8000) request আটকায়, যদি server অনুমতি না দেয়। Laravel 12-এর default CORS config `api/*` path-এ অনুমতি দেয়, তাই কাজ করে। Production-এ শুধু আসল frontend domain অনুমতি দেওয়া উচিত।

### Public website আর Design
**৪১. Responsive কীভাবে করলেন?**
Tailwind-এর breakpoint prefix (`sm:`, `md:`, `lg:`)। Mobile-first: class ছাড়া মানে mobile, `lg:grid-cols-3` মানে বড় screen-এ ৩ কলাম। 375px আর 1280px-এ test করেছি, পাশে scroll নেই।

**৪২. Portfolio-তে কোন কাজ দেখায়?**
শুধু Completed order, যেখানে customer অনুমতি দিয়েছে (`portfolio_permission = true`)। Business rule 8.3। অনুমতি ছাড়া কারো কাজ public করা যায় না।

**৪৩. Contact form নেই কেন?**
Chat আর support ticket requirement-এর Out of Scope-এ। তাই Contact page-এ ফোন, email আর "Place an Order" দিয়েছি।

**৪৪. Reusable component-এর সুবিধা?**
একবার লিখে বারবার ব্যবহার। Button-এর design বদলাতে চাইলে এক ফাইল বদলালেই পুরো site বদলায়, আর সব জায়গায় চেহারা একই থাকে।

**৪৫. Services API সব field পাঠায় না কেন?**
শুধু দরকারি field (id, name, description), আর শুধু চালু service। কম data = দ্রুত, আর ভেতরের তথ্য বাইরে যায় না।

### Testing আর Tools
**৪৬. কীভাবে test করেছেন?**
- **Postman/curl:** প্রতিটা endpoint, ভুল input-এ 422, token ছাড়া 401, ভুল role-এ 403, duplicate email, inactive user, logout-এর পর token অচল।
- **Relationship test:** 10,000 price-এ advance 3,000 আর final 7,000; duplicate transaction, amount 0, progress 150 আর দ্বিতীয় project database আটকায়।
- **Browser:** তিন role দিয়ে login/redirect, mobile আর desktop layout, ESLint।

**৪৭. Git/GitHub কীভাবে ব্যবহার করছেন?**
Repo: `github.com/NishatTasnim388/web_design`। `.env` Git-এ যায় না (`.gitignore`), কারণ এতে password থাকে; বদলে `.env.example` থাকে।

**৪৮. AI tool ব্যবহার করেছেন?**
সৎভাবে বলবেন যে করেছেন, আর university-র নিয়ম অনুযায়ী report-এ উল্লেখ করবেন। প্রতিটা code পড়ে, test করে বুঝেছেন, আর প্রতিটা module ব্যাখ্যা করতে পারেন, এটাই গুরুত্বপূর্ণ।

---

## অংশ ৬: নিজে করে দেখার তালিকা (viva-র আগে)
1. XAMPP-এ MySQL চালু → backend: `php artisan serve --host=127.0.0.1 --port=8000` → frontend: `npm run dev`।
2. `php artisan migrate:fresh --seed` দিলে কী হয় দেখুন (**সাবধান: সব data মুছে যায়**)।
3. Postman-এ: register (ভুল phone দিয়ে) → 422 দেখুন; login → token; `/me` token ছাড়া → 401; customer token দিয়ে `/admin/ping` → 403।
4. Browser-এ customer হিসেবে login করে `/admin` লিখে দেখুন, কোথায় পাঠায়।
5. Browser DevTools → Application → Local Storage-এ token দেখুন; Network tab-এ `Authorization` header দেখুন।
6. phpMyAdmin-এ `users` table-এ password-এর hash দেখুন।
