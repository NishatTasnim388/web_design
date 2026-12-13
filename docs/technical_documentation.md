# Technical Documentation (Day 55)

Web Design Company Management System: Laravel 12, Blade, Tailwind CSS, MySQL, session login.
The plan asks for an API endpoint list, a React component tree and a model-to-table map. This project is **Blade**, so these are the matching parts:
**route list** (instead of the Postman collection), **view and component tree** (instead of the React tree) and the **model-to-table map**.

## 1. Route list (57 routes, `php artisan route:list`)

All pages are normal HTML pages; every POST form has `@csrf`. Roles: **P** = public, **A** = any logged-in user, **C** = customer, **T** = team member, **AD** = admin.
`active` middleware logs out a deactivated user on every logged-in route.

### Public and login

| Method | Address | Name | Controller@method | Role |
|--------|---------|------|-------------------|------|
| GET | `/` | home | PageController@home | P |
| GET | `/services` `/portfolio` `/contact` | services, portfolio, contact | PageController | P |
| GET, POST | `/login` | login | AuthController@showLogin, login | P (throttled) |
| GET, POST | `/register` | register | AuthController@showRegister, register | P |
| GET, POST | `/admin/login` | admin.login | AuthController@showAdminLogin, adminLogin | P (throttled) |
| POST | `/logout` | logout | AuthController@logout | A |
| GET | `/attachments/{attachment}` | attachments.show | AttachmentController@show | A (owner, admin or assigned member) |

### Customer (`/customer`, role C)

| Method | Address | Name | Controller@method |
|--------|---------|------|-------------------|
| GET | `/customer` | customer.dashboard | DashboardController@customer |
| GET | `/customer/orders` | customer.orders.index | Customer\OrderController@index |
| GET, POST | `/customer/orders/new`, `/customer/orders` | .create, .store | OrderController@create, store |
| GET | `/customer/orders/{order}` | .show | OrderController@show |
| POST | `/customer/orders/{order}/accept`, `/decline` | .accept, .decline | OrderController |
| POST | `/customer/orders/{order}/pay-advance`, `/pay-final` | .pay-advance, .pay-final | PaymentController@advance, finalPayment |
| GET | `/customer/orders/{order}/preview` | .preview | PreviewController@show |
| POST | `/customer/orders/{order}/approve-preview`, `/request-revision` | .approve-preview, .request-revision | PreviewController |

### Team member (`/team`, role T)

| Method | Address | Name | Controller@method |
|--------|---------|------|-------------------|
| GET | `/team` | team.dashboard | Team\TaskController@index |
| GET | `/team/tasks/{task}` | team.tasks.show | @show |
| POST | `/team/tasks/{task}/progress`, `/submit` | team.tasks.progress, .submit | @updateProgress, @submit |

### Admin (`/admin`, role AD)

| Method | Address | Name | Controller@method |
|--------|---------|------|-------------------|
| GET | `/admin` | admin.dashboard | DashboardController@admin |
| GET, DELETE | `/admin/orders`, `/admin/orders/{order}` | admin.orders.index, .show, .destroy | Admin\OrderController |
| POST | `/admin/orders/{order}/approve`, `/reject` | .approve, .reject | OrderController |
| POST | `/admin/orders/{order}/deliver` | admin.orders.deliver | DeliveryController@store |
| POST | `/admin/orders/{order}/project` | admin.projects.store | ProjectController@store |
| POST | `/admin/orders/{order}/portfolio` | admin.portfolio.store | PortfolioController@store |
| GET | `/admin/projects`, `/admin/projects/{project}` | admin.projects.index, .show | ProjectController |
| POST | `/admin/projects/{project}/send-preview` | admin.projects.send-preview | PreviewController@send |
| POST, GET, PUT, DELETE | `/admin/projects/{project}/tasks`, `/admin/tasks/{task}`, `/edit` | admin.tasks.store, .edit, .update, .destroy | TaskController |
| POST | `/admin/tasks/{task}/approve`, `/corrections` | admin.tasks.approve, .corrections | TaskReviewController |
| GET, POST | `/admin/revisions`, `/admin/revisions/{id}/task` | admin.revisions.index, .task | RevisionController |
| GET | `/admin/portfolio` | admin.portfolio.index | PortfolioController@index |
| GET, POST | `/admin/team`, `/admin/team/{user}/activate`, `/deactivate` | admin.team.* | TeamController |

### Payment gateway callbacks (`routes/api.php`, no login, no CSRF; the gateway calls them)

| Method | Address | Controller@method | What it does |
|--------|---------|-------------------|--------------|
| POST | `/api/payment/sslcommerz/success`, `/fail`, `/cancel` | PaymentCallbackController | confirm with the gateway, then redirect to `/customer/orders?payment=...` |
| POST | `/api/payment/sslcommerz/ipn` | PaymentCallbackController@ipn | server-to-server confirmation (same checks) |

## 2. View and component tree

```
layouts/
  public      -> pages/ (home, services, portfolio, contact)    uses x-service-card, x-portfolio-card, x-work-card
  auth        -> auth/ (login, register, admin login)           uses x-form-input
  dashboard   (sidebar by role, one-time messages)
    customer/  dashboard, orders/{index, create, show, preview}
    team/      dashboard, tasks/show
    admin/     dashboard, orders/{index, show}, projects/{index, show}, tasks/edit,
               revisions/index, portfolio/index, team/index
components/ (x-...)
  status-badge  task-status  progress-bar  stat-card  info-item  icon  page-icon  page-header  section-title
  order-progress  workflow-tracker  activity-history  attachment-list  form-input  form-textarea  logo  head
errors/       403, 404, 419, 500 ...
```

A page extends a layout, fills `@section('content')` and uses components; components print only what they are given.

## 3. Model to table map

| Model | Table | Belongs to | Has many / one |
|-------|-------|-----------|----------------|
| User | users (role: customer, team_member, admin; is_active) | | orders, tasks (assigned), submissions |
| Service | services | | orders |
| Order | orders (status, price, deadline, delivery_link, portfolio_permission) | customer (User), service | payments, one project, attachments, revision requests, one portfolio item |
| OrderAttachment | order_attachments | order, uploader | |
| Payment | payments (type Advance/Final, status, transaction_id) | order | |
| Project | projects (one per order) | order | tasks |
| Task | tasks | project, assignee (User) | submissions |
| TaskSubmission | task_submissions (+ reviewed_by, reviewed_at, review_result) | task, member | |
| RevisionRequest | revision_requests (Open / Resolved) | order | |
| PortfolioItem | portfolio_items | order | |
| AiConversation | ai_conversations (the AI Order Assistant chat, see docs/ai_assistant.md) | customer, order | |

Support tables: `sessions`, `cache`, `jobs`, `password_reset_tokens`, `migrations`. Detail and diagrams: `docs/database_design_day9.md`, `docs/class_diagram_and_patterns.md`.

## 4. Other parts

- **Services:** `SslCommerzService` (gateway), `OrderService` (place and delete an order).
- **Middleware:** `role` (EnsureRole), `active` (EnsureActive), global `SecurityHeaders`.
- **Rules in the models:** `Order::canBeDelivered()`, `canBeAddedToPortfolio()`, `workflowStage()`, `Project::canSendPreview()`, `Task::memberCanUpdate()`.
- **Tests:** `php artisan test` (259 tests: workflow, state transitions, payments with a fake gateway, security, dashboards, page and route checks).
- **Review documents:** `docs/code_review_day46` to `day54`, `security_report.md`, `manual_test_and_bug_report.md`.
