# Code Review, Day 53: Dashboards, Progress Tracker and Portfolio

Files read: `Web/DashboardController.php`, `Web/Team/TaskController@index`, `Models/Order.php` (stages, percent, constants), `Web/Admin/PortfolioController.php`,
`Web/PageController.php`, `Models/PortfolioItem.php`, `Customer\PreviewController@approve`, the dashboard views and `<x-workflow-tracker>`.

## 1. From the database to each dashboard

A dashboard is one controller method that runs a few small queries and gives the results to a view. There is no JavaScript and no API in between.

### Customer dashboard: `GET /customer` -> `DashboardController@customer` -> `customer/dashboard`

| Shown | Query (always filtered by `customer_id` = the logged-in user) |
|-------|-------------------------------------------------------------|
| **All orders** | `Order::where('customer_id', me)->count()` |
| **Need your action** | status in `Order::CUSTOMER_ACTION_STATUSES` (Offered, Accepted, Preview Sent, Preview Approved) |
| **In progress** | status in Advance Paid, Preview Sent, Preview Approved, Fully Paid |
| **Completed** | status = Completed |
| **Latest orders** | newest 4 orders with their service (`with('service')`, one extra query instead of one per order) |
| **My projects** | all orders **not** Rejected / Cancelled / Completed, newest first, with `service`, `payments` and `project.tasks` loaded |

One order can be in two cards (for example Preview Sent is both "need your action" and "in progress"). That is intended.

### Admin dashboard: `GET /admin` -> `DashboardController@admin` -> `admin/dashboard` (all customers)

| Shown | Query |
|-------|-------|
| **New orders to review** | `Order` status = Pending |
| **Projects in progress** | status in Advance Paid, Preview Sent, Preview Approved, Fully Paid |
| **Completed** | status = Completed |
| **Received (BDT)** | `Payment::where('status', 'Paid')->sum('amount')`: only payments the gateway has verified (Pending and Failed are never added) |
| **Latest orders** | newest 6 with customer and service |

### Team member page: `GET /team` -> `Team\TaskController@index` -> `team/dashboard`

One query: the member's tasks (`where('assigned_to', me)`, with project, order and service), finished tasks last, then by due date.
The four cards are counted from that list in PHP: **open** (not Approved), **in progress**, **late** (`isOverdue()`: past the due date and not Approved; due today is not late), **approved**.
Another member's tasks are never in the list.

## 2. The progress tracker

`Order::workflowStage()` turns the order **status** (plus the tasks) into one of the 11 stages (`Order::WORKFLOW_STAGES`):

| Status | Stage |
|--------|-------|
| Pending 2 Order, Offered 3 Proposal, Accepted 4 Advance payment | 2, 3, 4 |
| Advance Paid | 5 Planning (no tasks yet), 6 Development, or 7 Internal review (a task waits for review, or all tasks Approved) |
| Preview Sent 8 Customer review, Preview Approved 9 Final payment, Fully Paid 10 Delivery | 8, 9, 10 |
| Completed | 12 = every stage done (Portfolio, stage 11, is optional) |
| Rejected / Cancelled | 0 = left the path, 0% |

`workflowPercent()` = (stage - 1) / 11 x 100, rounded (for example Preview Sent: 7/11 = 64%). `<x-workflow-tracker>` colours the stages before the current one as done,
the current one as active, the rest as waiting. The task query for stage 5/6/7 uses the `project.tasks` that the dashboard already loaded, so it does not query again.
A status change by any controller moves the tracker automatically, because the tracker reads the status; nothing is stored.

## 3. The portfolio and its permission rule (business rule 8.3)

A project can be on the public Portfolio page only when **all three** are true:

1. the order is **Completed** (delivered),
2. the customer **gave permission** (`orders.portfolio_permission = true`),
3. the admin **added** it (a `portfolio_items` row with a title, a picture, an optional link and `published_at`).

Where each part is enforced:

| Step | Code |
|------|------|
| The customer gives or refuses permission | A checkbox on the preview page. `Customer\PreviewController@approve` saves `$request->boolean('portfolio_permission')` **at the moment of approval**. Unticked = false. It is only possible while the order is `Preview Sent`, so it cannot be given or changed at another time. |
| The admin sees what can be added | `PortfolioController@index`: Completed + permission + no item yet (`whereDoesntHave('portfolioItem')`). |
| The admin adds it | `PortfolioController@store` checks `Order::canBeAddedToPortfolio()` again (Completed, permission, not added before) and saves the picture (jpg/png/webp, max 2 MB, random file name) in `public/portfolio-uploads/`. |
| The public sees it | `PageController::portfolioItems()` (used by Home and Portfolio): items whose order is **Completed and has permission**. So even if a row existed, a project without permission is never shown. |

The public query repeats the rule on purpose: the page stays safe even if someone changes data directly in the database.

## 4. Proof: `tests/Feature/DashboardNumbersTest.php` (7 tests, 29 assertions)

| Test | What it proves |
|------|----------------|
| Customer cards | With one order in each of the 10 statuses (and another customer's order): total 10, action 4, in progress 4, completed 1. |
| Customer active list | Only orders on the way, newest first. |
| Admin cards | Pending 2, in progress 3, completed 2, **received 20,000** (a Pending 99,999 and a Failed 77,777 payment are not added). |
| Admin latest orders | The six newest of eight. |
| Team cards | Open 4, in progress 2, late 1, approved 1; another member's task is not counted; an Approved task is never late. |
| Public portfolio | A Completed project **with** permission is shown on `/portfolio` and `/`; one **without** permission and one that is **not Completed** are hidden. |
| Permission moment | Ticked at approval = true, not ticked = false; approving again later cannot change it. |

Checked by breaking the code on purpose: removing the "Paid only" filter from the admin money sum, and removing the permission filter from the public query.
Both made a test fail, and both files were restored.
Older tests that cover the same pages: `CustomerDashboardTest` (stages, percent), `AdminOverviewTest`, `PortfolioTest` (8 tests for the admin side).

## 5. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| D1 | The counters run one `count()` query each (4 on the customer page, 4 on the admin page). It is fast for a small company; one grouped query (`groupBy('status')`) would do the same in one. | Info | Leave until the data is large. |
| D2 | The admin dashboard does not show tasks waiting for review, the thing the admin must act on most often. It is on each project page. | Info | Possible small addition later. |
| D3 | If the customer ticks the permission box, there is no way to withdraw it later from the website. | Info | Business decision; the admin could simply not add it. |
| D4 | `public/portfolio-uploads/` is outside git on purpose. A new computer needs the pictures copied, or the demo items show no picture. | Info | Written in the README "Good to know". |
