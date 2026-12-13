# Technical Walkthrough and Questions (Day 58)

A 15-minute walkthrough of the code, then questions. Part 2 has the questions classmates and supervisors are likely to ask, with answers from this code.
Add the real questions you get in the empty table at the end.

## 1. Walkthrough order (15 minutes)

| Min | Show | Say |
|-----|------|-----|
| 2 | `routes/web.php` and `bootstrap/app.php` | Three role groups (customer, team, admin). Middleware: `auth`, `active`, `role`. |
| 3 | `app/Models/Order.php` | Ten statuses are constants. The rules are methods: `canBeDelivered()`, `workflowStage()`, `canBeAddedToPortfolio()`. |
| 3 | `Customer\OrderController` and `OrderService` | Controller checks the request and picks the page; the service does the work. |
| 3 | `PaymentController`, `SslCommerzService`, `PaymentCallbackController` | 30% then 70%. The payment is confirmed with the gateway, not by the browser. |
| 2 | `Admin\TaskReviewController`, `Team\TaskController@submit` | Internal review loop. Every round is a `task_submissions` row. |
| 2 | One Blade page (`customer/orders/show.blade.php`) and a component | The view only shows what the status allows; the controller checks again. |

## 2. Questions and answers

| # | Question | Answer |
|---|----------|--------|
| 1 | Why Laravel and Blade, not React and an API? | The team is new to Laravel; one app with session login is simpler to build, test and deploy, and there is no token handling. The first plan used React and an API, and it was replaced step by step by Blade. |
| 2 | How is a user kept out of another role's pages? | The `role` middleware on each route group (`EnsureRole`). A customer on `/admin` is sent away. The check is in the route file, so a new controller method is protected by its group. |
| 3 | How do you stop a customer reading another customer's order? | The controller compares `customer_id` with the logged-in user and answers **404** (not 403, so the order's existence is not revealed). `SecurityTest` and `OrderTransitionsTest` cover it. |
| 4 | Can a customer mark an order as paid by opening the success address? | No. The callback asks SSLCOMMERZ whether the payment is valid and checks the transaction id, the currency (BDT) and the amount. Only then is the payment `Paid` (inside a database lock so it counts once). `PaymentFlowTest` and `PaymentTest` check this. |
| 5 | Why 30% and 70%? | Business rule of the company: the advance starts the work, the rest is paid after the customer approves the preview. Delivery needs the verified 70%. |
| 6 | How do you make sure an order cannot jump to a wrong status? | State machine: each action works from one or two statuses only. `OrderTransitionsTest` tries 10 actions in 10 statuses (100 tries) and checks that only the allowed ones work. |
| 7 | What stops XSS and SQL injection? | Blade `{{ }}` escapes all output; Eloquent and the query builder use bound parameters. `SecurityTest` sends script text and quote characters and checks the page and the database. |
| 8 | How are uploads protected? | Type and size are checked (the real type is read from the file content), the name is random, files are saved in the private `local` disk and opened only through `AttachmentController` (owner, admin, or the assigned member). |
| 9 | What does the team member see? | Only tasks with `assigned_to` = themself; another task gives 404. A deactivated member is logged out by the `active` middleware on the next click. |
| 10 | How does the revision loop work? | The customer's change request is saved as `Open` and the order goes back to Advance Paid. The admin adds a correction task; the next preview is blocked until every task is Approved; sending the preview marks the open requests `Resolved`. |
| 11 | When can a project go to the portfolio? | Completed order **and** the customer's tick at approval **and** the admin adds it. The public page repeats the check in its query. |
| 12 | How did you test it? | 226 automated tests (PHPUnit, in-memory database): full workflow, status table, payments with a fake gateway, security, dashboards, page and route checks. Mutation checks (break the code and watch the test fail) were used for the important rules. Manual test report: `docs/manual_test_and_bug_report.md`. |
| 13 | What is not finished? | Known open notes: two open payment pages for one step can both be recorded Paid (the order moves once, P1); a task can be added to a Completed project (T1); admin can reassign a Submitted task (T2); the activity history lacks the offer/accept/preview events (BUG-01); the AI assistant is built (docs/ai_assistant.md), needs ANTHROPIC_API_KEY. All are Low and written in `docs/code_review_day49` and `day50`. |
| 14 | Is it ready for real money? | No. It is sandbox only (no real-money payments is in the Out of Scope list). Production steps are in `docs/deployment_guide.md`. |
| 15 | What would you improve first? | Move the payment logic into a service class, add email notifications, and link each revision request to its correction task. |

## 3. Questions asked in my walkthrough (fill in after the session)
| Who asked | Question | Answer given | Needs a code or report change? |
|-----------|----------|--------------|--------------------------------|
| | | | |
