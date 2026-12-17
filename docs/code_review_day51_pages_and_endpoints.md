# Code Review, Day 51: How the Pages and the Laravel Routes Are Connected

The plan reads the React pages and how they call the API. This project is **Blade**: there is no API and no JavaScript calling it.
A page is connected to the server in only two ways:

1. **A link** (`<a href="{{ route('name') }}">`): a `GET` request, the server answers with the next page.
2. **A form** (`<form method="POST" action="{{ route('name', $model) }}">` with `@csrf`): the browser sends the form, the server does the work,
   then redirects (`redirect()` / `back()`) with a message (`->with('success', ...)`), and the next page shows that message.
   `PUT` and `DELETE` forms send a hidden `_method` field.

So "the endpoint" of a page is a **named route**, and "the data" is what the controller passes to `view('name', [...])`.
The route list is in `routes/web.php`. The result is always a normal page, never JSON.

## 1. Customer pages

| Page (view) | Opened by | Data from the controller | Forms (route -> controller) | After the form |
|-------------|-----------|--------------------------|-----------------------------|----------------|
| Dashboard `customer/dashboard` | `GET /customer` `DashboardController@customer` | 4 counters (all / need action / in progress / completed), latest 4 orders, active orders with their stage tracker | none (links only) | |
| My Orders `customer/orders/index` | `GET /customer/orders` `OrderController@index` | the customer's orders with their service; `?payment=` and `?order=` for the payment result | none | |
| Place Order `customer/orders/create` | `GET /customer/orders/new` `OrderController@create` | active services; `?service=2` pre-selects one | `customer.orders.store` POST -> `OrderController@store` (with files) | to the order page, "Your order has been placed" |
| Order page `customer/orders/show` | `GET /customer/orders/{order}` `OrderController@show` | the order, its payments; owner check (404 otherwise) | **Accept** `customer.orders.accept`, **Decline** `.decline` (only when Offered); **Pay 30%** `.pay-advance` (Accepted); **Pay 70%** `.pay-final` (Preview Approved) | accept/decline: back to the same page; pay: to the bKash page |
| Preview `customer/orders/preview` | `GET /customer/orders/{order}/preview` `PreviewController@show` (only when Preview Sent) | the order, earlier revision requests | **Approve** `.approve-preview` (+ portfolio checkbox), **Request changes** `.request-revision` | to the order page |

**The offer page** is the order page while the status is `Offered`: it shows the price, the deadline, the 30% and 70% amounts and the two buttons.
**What the order page shows is decided by the status** (`@if ($order->status == ...)` blocks): Offered -> Accept/Decline; Accepted -> "Pay 30%";
Preview Sent -> "Review the preview"; Preview Approved -> "Pay 70%"; Completed -> the delivery link; Rejected -> the reason. The buttons only appear when they are allowed,
and the controllers check the status again (the page is a convenience, the controller is the rule).

**The payment result pages.** There is no separate result page. The flow is:

1. Pay button -> `PaymentController` -> redirect to bKash (outside our site).
2. bKash sends the browser back to `GET /api/payment/bkash/callback/{transactionId}?status=success | failure | cancel` (`routes/api.php`, `PaymentCallbackController`).
3. That controller confirms the payment with the gateway (see Day 49) and redirects to `GET /customer/orders?payment=success&order=12`.
4. `OrderController@index` turns `payment` into a message; the My Orders view shows a green (success), red (failed) or yellow (cancelled) banner with a close button
   (the close link is the same page without `?payment=`).

## 2. Team member pages

| Page (view) | Opened by | Data | Forms | After the form |
|-------------|-----------|------|-------|----------------|
| My Tasks `team/dashboard` | `GET /team` `Team\TaskController@index` | only tasks with `assigned_to` = me, with project, order and service; counters (open, in progress, late, approved) | none; each card links to the task | |
| Task `team/tasks/show` | `GET /team/tasks/{task}` `@show` | the task, the order's requirements and attachments, my submissions with the admin's review result; not mine = 404 | **Save progress** `team.tasks.progress` (status To Do / In Progress + progress %), **Submit for review** `team.tasks.submit` (a note and a link). Both forms appear only while `memberCanUpdate()` | back to the task page with a message |

A correction note from the admin is shown at the top of the task page; after corrections the same two forms come back.

## 3. Admin pages

| Page (view) | Opened by | Forms (route -> controller) |
|-------------|-----------|-----------------------------|
| Dashboard `admin/dashboard` | `GET /admin` | links to orders |
| Orders `admin/orders/index` | `GET /admin/orders?status=` | **Delete** `admin.orders.destroy` (Rejected / Cancelled only) |
| Order `admin/orders/show` | `GET /admin/orders/{order}` | **Send offer** `.approve` and **Reject** `.reject` (Pending); **Start project** `admin.projects.store` (after the advance); **Deliver** `.deliver` (Fully Paid); **Delete** |
| Projects `admin/projects/index` | `GET /admin/projects?status=&member=` | the two filters (GET form) |
| Project `admin/projects/show` | `GET /admin/projects/{project}` | **Add task** `admin.tasks.store`; per task **Approve** `admin.tasks.approve`, **Request corrections** `admin.tasks.corrections`, **Delete** `admin.tasks.destroy`, link to **Edit**; **Send preview** `admin.projects.send-preview` |
| Edit task `admin/tasks/edit` | `GET /admin/tasks/{task}/edit` | `admin.tasks.update` (PUT) |
| Revisions `admin/revisions/index` | `GET /admin/revisions` | **Add correction task** `admin.revisions.task` |
| Portfolio `admin/portfolio/index` | `GET /admin/portfolio` | **Add to portfolio** `admin.portfolio.store` (with a picture) |
| Team `admin/team/index` | `GET /admin/team` | **Add member** `admin.team.store`, **Activate / Deactivate** |

Where a form has a business rule (preview needs all tasks Approved, delivery needs the full payment), the view hides or disables the button **and** the controller refuses the request.

## 4. Shared parts that every page uses

- **Layouts:** `layouts/dashboard` (sidebar and bottom bar by role), `layouts/public`, `layouts/auth`. A page starts with `@extends(...)` and fills `@section('content')`.
- **Messages:** `with('success' | 'error')` is shown by the layout in one place; validation errors come back as `$errors` and old values as `old('field')`.
- **Components:** `<x-status-badge>`, `<x-order-progress>`, `<x-workflow-tracker>`, `<x-activity-history>`, `<x-attachment-list>`, `<x-info-item>`, `<x-stat-card>` ...
  They only print what they are given; the colours and labels come from model methods (`statusColor()`, `nextStep()`, `workflowStage()`).
- **Security of the connection:** `@csrf` on every form; `{{ }}` (escaped) for all output; `route()` for every address, so a renamed route is found at once.

## 5. Proof: `tests/Feature/PageEndpointMapTest.php`

With the demo data, the test opens the pages of all three roles (customer: dashboard, My Orders, Place Order, every order page and the preview page;
team: My Tasks and every task; admin: all lists, every order, project and task page), then:

- every **form** must point to a route that exists **with the form's method** (POST, PUT, DELETE through `_method`): 266 checks in total;
- every **link** to another page of this website must open (a redirect is fine, a 404 or 500 is not).

It was checked by breaking a form on purpose (the "Submit for review" action changed to a wrong address): the test failed with *POST /team/tasks/2/nope has no route*,
and the view was restored.

## 6. Bug found and fixed in this review

| ID | Finding | Severity | Fix |
|----|---------|----------|-----|
| V1 | The dashboard card **"Need your action"** counted Offered, Accepted and Preview Sent but **not Preview Approved**, so a customer who must pay the 70% saw "0". The My Orders card highlight had a second, different list (only Offered and Accepted, so Preview Sent was not highlighted). | Medium | One list: `Order::CUSTOMER_ACTION_STATUSES` (Offered, Accepted, Preview Sent, Preview Approved) used by both the dashboard counter and the My Orders cards. Regression test `test_an_order_waiting_for_the_final_payment_needs_the_customers_action` (fails with the old list, passes now). |

## 7. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| V2 | The payment banner reads `?payment=success` from the address, so a customer can type that address and see a green banner without paying. It changes nothing in the data (the order status comes only from the verified payment), and only that customer sees it. | Info | Accepted. A flash message in the session would remove it. |
| V3 | The page buttons are hidden by status in the view **and** checked in the controller. The two rules are written twice (for example `$order->status == 'Accepted'` in Blade, `Order::ACCEPTED` in the controller). | Info | Idea: ask the model (`canBePaid()`, ...) from both places. |
| V4 | Blade views use status strings such as `'Offered'` in many places. A renamed status would need many edits. | Info | Constants exist in the models; the views could use them. |
