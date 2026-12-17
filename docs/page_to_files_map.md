# Kon page er jonno kon kon file kaj kore

Ei file ta bole dey: ekta page (ba button) e click korle code er kon file gulo kaj kore.
Path gulo project root theke.

## 1. Shob page e ekoi chain

```
Browser URL
  -> routes/web.php            (kon URL kon controller er method e jabe; auth/role middleware ekhane)
  -> Middleware                (app/Http/Middleware: EnsureActive = account active kina, EnsureRole = admin/customer/team)
  -> Controller                (app/Http/Controllers/Web/...: data ane, page choose kore)
  -> Request (form hole)       (app/Http/Requests/...: input check / validation)
  -> Service / Support         (app/Services/OrderService.php, app/Support/Search.php: main kaj)
  -> Model                     (app/Models/...: database table)
  -> View (Blade)              (resources/views/...: page er HTML)
       -> Layout               (resources/views/layouts/public | auth | dashboard.blade.php)
       -> Component            (resources/views/components/*.blade.php: choto reusable tukro)
  -> CSS / JS                  (resources/css/app.css, resources/js/app.js, build: npm run build)
  -> Test                      (tests/Feature/...)
```

Layout:
- **Public page** (Home, Services, Portfolio, Contact) -> `layouts/public.blade.php`
- **Login, Register, Forgot password** -> `layouts/auth.blade.php`
- **Customer / Admin / Team dashboard** -> `layouts/dashboard.blade.php` (ekhane sidebar menu ache)
- **Error page** (403, 404, 419, 429, 500, 503) -> `resources/views/errors/*`

Shob jaygay kaj kore: `config/company.php` (company phone/email), `app/Http/Middleware/LoadCompanySettings.php` (admin er settings), `app/Models/Setting.php`.

---

## 2. Public page (login lage na)

| Page / URL | Controller | View | Component | Model |
|---|---|---|---|---|
| **Home** `/` | `Web/PageController@home` | `pages/home.blade.php` | `live-websites`, `portfolio-card`, `review-card`, `section-title`, `service-card` | `Service`, `PortfolioItem`, `Review` |
| **Services** `/services` | `Web/PageController@services` | `pages/services.blade.php` | `page-header`, `service-card` | `Service` |
| **Portfolio** `/portfolio` | `Web/PageController@portfolio` | `pages/portfolio.blade.php` | `page-header`, `live-websites`, `portfolio-card` | `Service` (live website), `PortfolioItem` |
| **Contact** `/contact` (page) | `Web/PageController@contact` | `pages/contact.blade.php` | `page-header`, `form-input`, `form-textarea` | config `company.php` |
| **Contact form submit** `POST /contact` | `Web/ContactController@store` | (redirect, `pages/contact`) | - | `ContactMessage` |

Test: `ServicePageTest`, `PageEndpointMapTest`, `ContactFormTest`, `PortfolioTest`.

---

## 3. Login / Register / Password

| Page / URL | Controller | View | Request | Model |
|---|---|---|---|---|
| **Customer login** `/login` | `Web/AuthController@showLogin`, `@login` | `auth/login.blade.php` | `Requests/Auth/LoginRequest` | `User` |
| **Admin login** `/admin/login` | `Web/AuthController@showAdminLogin`, `@adminLogin` | `auth/login.blade.php` | `Auth/LoginRequest` | `User` |
| **Register** `/register` | `Web/AuthController@showRegister`, `@register` | `auth/register.blade.php` | `Auth/RegisterRequest` | `User` |
| **Logout** `POST /logout` | `Web/AuthController@logout` | - | - | - |
| **Forgot password** `/forgot-password` | `Web/PasswordResetController@showForgot`, `@sendLink` | `auth/forgot-password.blade.php` | - | `User` |
| **Reset password** `/reset-password/{token}` | `Web/PasswordResetController@showReset`, `@reset` | `auth/reset-password.blade.php` | - | `User` |
| **My profile** `/profile` (shob role) | `Web/ProfileController@show`, `@update`, `@updatePassword` | `profile/show.blade.php` | `Requests/ProfileRequest` | `User` |

Component: `form-input`. Test: `AuthTest`, `PasswordAndProfileTest`, `RouteAccessTest`, `SecurityTest`.

---

## 4. Customer area (role: customer)

| Page / URL | Controller | View | Request / Service | Component | Model |
|---|---|---|---|---|---|
| **Dashboard** `/customer` | `Web/DashboardController@customer` | `customer/dashboard.blade.php` | - | `stat-card`, `progress-bar`, `status-badge`, `workflow-tracker` | `Order`, `Payment` |
| **My Orders (list + search)** `/customer/orders` | `Web/Customer/OrderController@index` | `customer/orders/index.blade.php` | `Support/Search` | `search-box`, `status-badge`, `info-item` | `Order` |
| **Place an Order** `/customer/orders/new` | `Customer/OrderController@create`, `@store` | `customer/orders/create.blade.php` | `Requests/Customer/StoreOrderRequest`, `Services/OrderService` (order + file save) | `form-input`, `form-textarea` | `Order`, `OrderAttachment`, `Service`, `AiConversation` |
| **Order details** `/customer/orders/{id}` | `Customer/OrderController@show`, `@accept`, `@decline` | `customer/orders/show.blade.php` | - | `order-progress`, `order-messages`, `pay-box`, `attachment-list`, `screenshots`, `stars`, `info-item`, `status-badge`, `form-input`, `form-textarea` | `Order`, `Payment`, `OrderMessage`, `Review`, `RevisionRequest` |
| **AI Assistant** `/customer/assistant` | `Customer/AssistantController@show`, `@send`, `@use` | `customer/assistant.blade.php` | `Services/AiAssistantService` (Gemini) | - | `AiConversation`, `Service` |
| **Pay (advance 30% / final 70%)** `POST .../pay-advance`, `.../pay-final` | `Customer/PaymentController` | (`components/pay-box` order page e) | `Services/BkashService` | `pay-box` | `Payment`, `Order` |
| **bKash callback** `GET /api/payment/bkash/callback/{id}` | `Http/Controllers/PaymentCallbackController@bkash` (route: `routes/api.php`) | redirect to My Orders | `Services/BkashService` | - | `Payment` |
| **Demo payment page** `/customer/payments/{id}/demo` | `Customer/DemoPaymentController@show`, `@pay`, `@cancel` | `customer/payments/demo.blade.php` | config `services.demo_payment` (`.env` `PAYMENT_DEMO`) | - | `Payment` |
| **Preview (approve / revision)** `/customer/orders/{id}/preview` | `Customer/PreviewController@show`, `@approve`, `@requestRevision` | `customer/orders/preview.blade.php` | `Requests/Customer/RequestRevisionRequest` | `form-textarea` | `Order`, `RevisionRequest` |
| **Report a problem / change request** `POST .../changes` | `Customer/ChangeRequestController@store` | (order details page e form) | `Requests/Customer/StoreChangeRequestRequest`, `Services/OrderService` (screenshots) | `screenshots` | `RevisionRequest`, `OrderAttachment` |
| **Review (stars)** `POST .../review` | `Customer/ReviewController@store` | (order details page e form) | - | `stars` | `Review` |
| **Message in order** `POST /orders/{id}/messages` | `Web/OrderMessageController@store` | `components/order-messages` | - | `order-messages` | `OrderMessage` |
| **Receipt** `/payments/{id}/receipt` | `Web/ReceiptController@show` | `receipts/show.blade.php` | - | `head` | `Payment` |
| **File open** `/attachments/{id}` | `Web/AttachmentController@show` | (file response) | - | `attachment-list` | `OrderAttachment` |

Test: `CustomerDashboardTest`, `DashboardPayNowTest`, `OrderWorkflowTest`, `OrderServiceTest`, `RequirementsOrFileTest`, `AiAssistantTest`, `PaymentTest`, `PaymentFlowTest`, `PaymentVerificationTest`, `DemoAndCashPaymentTest`, `PreviewTest`, `ChangeRequestTest`, `ReviewTest`, `OrderMessageTest`, `ReceiptTest`, `AttachmentTest`, `SearchTest`.

---

## 5. Admin area (role: admin)

| Page / URL | Controller | View | Request / Service | Component | Model |
|---|---|---|---|---|---|
| **Dashboard** `/admin` | `Web/DashboardController@admin` | `admin/dashboard.blade.php` | - | `stat-card`, `status-badge` | `Order`, `Payment` |
| **Orders list + search** `/admin/orders` | `Admin/OrderController@index` | `admin/orders/index.blade.php` | `Support/Search` | `search-box`, `status-badge` | `Order` |
| **Order details** `/admin/orders/{id}` | `Admin/OrderController@show`, `@approve`, `@reject`, `@destroy` | `admin/orders/show.blade.php` | `Requests/Admin/ApproveOrderRequest`, `RejectOrderRequest`, `Services/OrderService` | `order-progress`, `order-messages`, `activity-history`, `attachment-list`, `confirm-button`, `stars`, `info-item`, `status-badge`, `form-input`, `form-textarea` | `Order`, `Payment`, `OrderAttachment` |
| **Confirm cash payment** `POST /admin/payments/{id}/confirm` | `Admin/PaymentController@confirmCash` | (box in order details) | - | `confirm-button` | `Payment` |
| **Deliver website** `POST .../deliver` | `Admin/DeliveryController@store` | (order details form) | `Requests/Admin/DeliverOrderRequest` | - | `Order` |
| **Projects list** `/admin/projects` | `Admin/ProjectController@index`, `@store` | `admin/projects/index.blade.php` | `Support/Search` | `search-box`, `progress-bar`, `status-badge` | `Project`, `Order`, `User` |
| **Project + tasks** `/admin/projects/{id}` | `Admin/ProjectController@show` | `admin/projects/show.blade.php` | - | `file-drop`, `task-status`, `progress-bar`, `activity-history`, `attachment-list`, `form-input`, `form-textarea` | `Project`, `Task`, `User` |
| **Add / edit / delete task** `POST /admin/projects/{id}/tasks`, `/admin/tasks/{id}` | `Admin/TaskController` | `admin/tasks/edit.blade.php` | `Requests/Admin/TaskRequest`, `Services/OrderService` (task files) | `file-drop`, `task-status` | `Task`, `OrderAttachment` |
| **Approve / corrections for a task** `POST /admin/tasks/{id}/approve`, `.../corrections` | `Admin/TaskReviewController` | (project page) | `Requests/Admin/RequestCorrectionsRequest` | - | `Task`, `TaskSubmission` |
| **Send preview to customer** `POST .../send-preview` | `Admin/PreviewController@send` | (project page) | `Requests/Admin/SendPreviewRequest` | - | `Project`, `Order` |
| **Revisions center** `/admin/revisions` | `Admin/RevisionController@index`, `@storeTask`, `@resolve` | `admin/revisions/index.blade.php` | `Requests/Admin/TaskRequest` | `screenshots`, `form-input`, `form-textarea` | `RevisionRequest`, `Task`, `User` |
| **Messages (contact form inbox)** `/admin/messages` | `Admin/ContactMessageController@index`, `@toggle`, `@destroy` | `admin/messages/index.blade.php` | - | - | `ContactMessage` |
| **Portfolio** `/admin/portfolio` | `Admin/PortfolioController@index`, `@store` | `admin/portfolio/index.blade.php` | `Requests/Admin/StorePortfolioItemRequest` | `form-input`, `form-textarea` | `PortfolioItem`, `Order` |
| **Reports** `/admin/reports` | `Admin/ReportController@index` | `admin/reports.blade.php` | - | - | `Order`, `Payment` |
| **Team list + add** `/admin/team` | `Admin/TeamController@index`, `@store` | `admin/team/index.blade.php` | `Requests/Admin/StoreTeamMemberRequest` | `form-input` | `User` |
| **Team member details / edit** `/admin/team/{id}` | `Admin/TeamController@show`, `@update`, `@activate`, `@deactivate` | `admin/team/show.blade.php` | `Requests/Admin/UpdateTeamMemberRequest` | `stat-card`, `task-status`, `form-input` | `User`, `Task` |
| **Services list / add / edit** `/admin/services` | `Admin/ServiceController` | `admin/services/index.blade.php`, `admin/services/form.blade.php` | - | `form-input`, `form-textarea` | `Service` |
| **Company details** `/admin/settings` | `Admin/SettingController@edit`, `@update` | `admin/settings.blade.php` | - | `form-input` | `Setting` |

Test: `AdminOverviewTest`, `DashboardNumbersTest`, `OrderTransitionsTest`, `WorkflowRulesTest`, `DeliveryTest`, `ProjectTaskTest`, `ProjectRelationshipsTest`, `TaskFilesTest`, `TaskReviewTest`, `RevisionTest`, `ContactFormTest`, `PortfolioTest`, `ReportTest`, `TeamManagementTest`, `TeamMemberDetailTest`, `AdminServiceSettingTest`, `ClickableRowsTest`.

---

## 6. Team member area (role: team_member)

| Page / URL | Controller | View | Request | Component | Model |
|---|---|---|---|---|---|
| **My Tasks** `/team` | `Web/Team/TaskController@index` | `team/dashboard.blade.php` | - | `stat-card`, `progress-bar`, `task-status` | `Task` |
| **Task details** `/team/tasks/{id}` | `Team/TaskController@show` | `team/tasks/show.blade.php` | - | `attachment-list`, `order-messages`, `screenshots`, `progress-bar`, `task-status`, `info-item`, `form-input`, `form-textarea` | `Task`, `TaskSubmission`, `RevisionRequest` |
| **Update progress** `POST /team/tasks/{id}/progress` | `Team/TaskController@updateProgress` | (task page) | `Requests/Team/UpdateTaskProgressRequest` | - | `Task` |
| **Submit work (note + link)** `POST /team/tasks/{id}/submit` | `Team/TaskController@submit` | (task page) | `Requests/Team/SubmitTaskRequest` | - | `Task`, `TaskSubmission` |

Test: `TaskSubmissionTest`, `ProjectTaskTest`, `TaskFilesTest`.

---

## 7. Component gulo kon kon kaj kore

| Component (`resources/views/components/`) | Ki kore | Kothay use hoy |
|---|---|---|
| `form-input`, `form-textarea` | label + input + error message | shob form |
| `file-drop` | file choose box (drag/drop), JS: `resources/js/app.js` | admin task form |
| `status-badge` | order status er rongin label | order list, dashboard |
| `task-status` | task status label | project, team pages |
| `order-progress`, `workflow-tracker`, `progress-bar` | 11 step tracker / % bar | order details, customer dashboard |
| `pay-box` | bKash / Demo / Cash payment button | customer order details |
| `confirm-button` | majhkhane confirm box (HTML dialog) | admin cash confirm |
| `order-messages` | order er message box | customer, admin, team order/task page |
| `attachment-list`, `screenshots` | file / screenshot card | order, task, revision page |
| `search-box` | search + filter | orders, projects list |
| `stat-card` | number card | dashboard |
| `stars` | star rating | review |
| `activity-history` | order er ghotona list | admin order/project |
| `live-websites`, `portfolio-card`, `service-card`, `review-card`, `section-title`, `page-header`, `work-card` | public page er section | Home, Services, Portfolio, Contact |
| `head`, `logo`, `icon`, `page-icon`, `info-item` | head tag, logo, icon, choto info | shob page |

---

## 8. Chaile kon jinish kothay change korbo

| Ki bodlate chao | Kon file |
|---|---|
| Page er likha / design | `resources/views/...` (oi page er view) |
| Shob button / card er style | `resources/css/app.css`, tarpor `npm run build` |
| Menu (sidebar) | `resources/views/layouts/dashboard.blade.php` (`$menus`) |
| Notun URL | `routes/web.php` |
| Form er rule (kon field must) | `app/Http/Requests/...` |
| Order status / 30% / 70% / next step | `app/Models/Order.php`, `app/Models/Payment.php` |
| Payment (bKash / demo / cash) | `app/Services/BkashService.php`, `Web/Customer/PaymentController.php`, `Web/Customer/DemoPaymentController.php`, `Web/Admin/PaymentController.php` |
| AI assistant (Gemini) | `app/Services/AiAssistantService.php`, `Web/Customer/AssistantController.php`, `.env` `GEMINI_API_KEY` |
| Company phone / email | `config/company.php` ba admin "Company details" |
| Demo data (seed) | `database/seeders/*` (`ServiceSeeder`, `OrderSeeder`...) |
