# Manual Test and Bug Report (Plan Day 44)

Date: 2026-12-07
Tester: Claude Code, driving a real browser (the built-in browser pane) against the Blade app.
Environment: `php artisan serve` on port 8001, a separate **SQLite** database that was migrated and
seeded (`php artisan db:seed`). The real MySQL data was not touched. Desktop (1024 px) and mobile (375 px).

Demo logins come from `database/seeders/UserSeeder.php`.

## 1. What was walked through

| # | Module / step | Role | Result |
|---|---------------|------|--------|
| 1 | Home, Services, Portfolio, Contact pages open and show the right content (8 services, 4 live demos, 5 portfolio projects) | Visitor | Pass |
| 2 | Register with an empty form: every field shows its own error | Visitor | Pass |
| 3 | Register with valid data: account made, logged in, lands on the customer dashboard | Visitor | Pass |
| 4 | Login with a wrong password: "The email or password is incorrect." | Customer | Pass |
| 5 | Login with the right password | Customer | Pass |
| 6 | Place an order (Landing Page): order #16 saved as Pending, tracker shown | Customer | Pass |
| 7 | Admin login page, dashboard shows the new order | Admin | Pass |
| 8 | Send offer with price -5 and a past date (browser checks bypassed): refused with both messages, old values kept | Admin | Pass |
| 9 | Send offer 20,000 BDT with a deadline: status Offered | Admin | Pass |
| 10 | Offer page shows 30% = 6,000 and 70% = 14,000 (correct split) | Customer | Pass |
| 11 | Accept the offer: status Accepted, "Pay 6,000 BDT" button shown | Customer | Pass |
| 12 | Press Pay when the bKash keys are missing: a friendly message, no crash, order unchanged | Customer | Pass |
| 13 | Team member sees only own tasks; a wrong URL shows the custom 404 page | Team | Pass |
| 14 | Update progress (In Progress, 60%) | Team | Pass |
| 15 | Submit work with an empty note and a bad link: both messages shown | Team | Pass |
| 16 | Submit work with a note and a link: task becomes Submitted | Team | Pass |
| 17 | Admin projects list with progress and status chips | Admin | Pass |
| 18 | Request corrections with a 1-character note: refused | Admin | **Bug found (BUG-02), fixed** |
| 19 | Request corrections with a proper note: task sent back, flash message shown | Admin | Pass |
| 20 | Approve a submitted task | Admin | Pass |
| 21 | Customer preview page: link, approve form, revision form, earlier requests | Customer | Pass |
| 22 | Another customer's order URL gives the 404 page | Customer | Pass |
| 23 | A customer opening an admin URL is sent to the customer dashboard | Customer | Pass |
| 24 | Approve the preview with portfolio permission: status Preview Approved, "Pay 18,200 BDT" shown | Customer | Pass |
| 25 | Deliver with a bad link: refused | Admin | Pass |
| 26 | Deliver a Fully Paid order with a good link: status Completed | Admin | Pass |
| 27 | 11 admin/customer pages load (200) and the missing order gives 404 | Admin | Pass |
| 28 | Mobile (375 px): the project page has no sideways scroll | Admin | Pass |

## 2. Not testable by hand (honest limits)

- **Real bKash payment page**: no sandbox keys are set. The payment logic (amount, currency,
  transaction id checks, no answer from bKash) is covered by `PaymentVerificationTest` instead.
- **File upload** (order attachments, portfolio picture): the browser pane has no file picker. Covered
  by `PortfolioTest` and the order tests.
- **Logout, login throttle, email**: logout was used on every role switch and works. The login throttle
  has no test. No emails are sent in this version.

## 3. Bug report

| ID | Module | Description | Steps to repeat | Severity | Status |
|----|--------|-------------|-----------------|----------|--------|
| BUG-01 | Order activity history | The history lists order placed, payments, project, submissions and reviews, but **not** "offer sent", "offer accepted", "preview sent" or "preview approved". The orders table has no time column for those events, so the history cannot show them. | Admin sends an offer on a new order, then open the order: the history still shows only "Order placed". | Low | Open (needs a new events table or time columns; left for a later week) |
| BUG-02 | Admin project page | When the correction note was too short, the error message appeared under **every** submitted task, the "Request corrections" box stayed closed, and the typed text was lost. | Open a project with two Submitted tasks, send a 1-character note for one task. | Medium | **Fixed**: the form now sends `task_id`, the error and the text show only under that task and its box opens. New test `test_the_correction_error_shows_only_under_the_task_that_was_sent`. |
| OBS-01 | Contact page | Address is placeholder text ("House 00, Road 00, Dhaka 1200"). | Open /contact. | Low | Open (set the real address before launch) |
| OBS-02 | Demo data | In the seeded history, payments (07 Dec) appear newer than the task approvals (06 Dec) because the seeder stamps payments with "now". | Open admin order #13 history. | Low | Open (demo data only) |
| OBS-03 | Team member | There is no /team/tasks list URL (the list is /team); it gives the custom 404 page. | Open /team/tasks. | Info | Not a bug |

## 4. Summary

- 28 manual steps: 27 passed first time, 1 found a real bug (fixed).
- 2 bugs found: 1 fixed (Medium), 1 open (Low). 2 low observations, 1 info.
- `php artisan test` after the fix: see the last run in the Day 44 report.
