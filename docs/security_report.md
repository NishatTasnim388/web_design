# Security Check Report (Plan Day 45)

Date: 2026-12-09. Method: read the code (all controllers, requests, views, routes, models), then
prove each point with an automated test in `tests/Feature/SecurityTest.php` (15 tests).
One test was checked by breaking the code on purpose (escaping turned off in a view): the test failed, then the view was restored.

## 1. Results

| # | Area | What was checked | Result |
|---|------|------------------|--------|
| 1 | XSS | No `{!! !!}` anywhere in `resources/views`. A `<script>` typed in requirements, reference links or a customer name is shown as text to admin and customer | Pass |
| 2 | XSS via links | Every link field uses the `url` rule. `javascript:` and `data:` links are refused (delivery link tested) | Pass |
| 3 | SQL injection | Only Eloquent / bound queries. The two `orderByRaw` calls are fixed text with no user input. `' OR 1=1` in login and in the status/member filters changes nothing | Pass |
| 4 | Mass assignment | Registration ignores `role`/`status` (AuthTest). A customer cannot set price, status, owner or delivery link when placing an order | Pass |
| 5 | Access: roles | Each role area is closed to the others (RouteAccessTest) | Pass |
| 6 | Access: other people's data | Another customer gets 404 on view, accept, decline, pay, preview, approve and revision of someone else's order | Pass |
| 7 | Attachments | Private storage; a visitor is sent to login, another customer and an unrelated member get 404; owner and admin get the file with `nosniff` | Pass |
| 8 | Upload: order files | `.php`, `.html`, `.svg`, `.exe` refused; only PDF, Word and pictures | Pass |
| 9 | Upload: portfolio picture | `.php` and `.svg` refused; saved with a random name | Pass |
| 10 | Passwords | Stored hashed (AuthTest); never printed in a page; same message for wrong email and wrong password | Pass |
| 11 | Brute force | 10 tries a minute on login, admin login and register; the 11th gets 429 | Pass (new test) |
| 12 | Session | Session id changes at login (no session fixation) | Pass |
| 13 | CSRF | Every form has `@csrf`; the bKash payment callback is a GET in `routes/api.php` on purpose (the browser comes back from bKash) and is checked on the server (transaction id, currency, amount) | Pass (by design; Laravel turns CSRF off inside tests, so it is not unit tested) |
| 14 | Headers | Added `SecurityHeaders` middleware: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` on every response, also 404 pages | **Fixed / added** |
| 15 | Secrets in git | `.env` is git-ignored; only `.env.example` is tracked | Pass |

## 2. Found and changed

| ID | Finding | Severity | Status |
|----|---------|----------|--------|
| SEC-01 | No security headers were sent (clickjacking / content sniffing). | Low | Fixed: `app/Http/Middleware/SecurityHeaders.php`, test added. First version only covered routed pages; the test showed unknown URLs (404) had no headers, so it was made global. |
| SEC-02 | The login throttle had no test. | Low | Test added. |

## 3. Still to do before going live (not code bugs)

The development `.env` has `APP_DEBUG=true`, `APP_ENV=local` and an unencrypted session. That is right for
development and **wrong for a real server**. The list to change is in the README, section
"Before you put it on a real server". Also: HTTPS is needed for secure cookies, the demo passwords must be changed
(or the demo seeders not run), and the real bKash keys are not set yet.

## 4. Not covered

- No Content-Security-Policy header (the pages use inline Alpine/Tailwind styles; a strict policy needs more work).
- No penetration test tool was run; this is a code review plus tests.
- No two-factor login (not in the plan). Password reset by email now exists (see section 5).

## 5. Added later: new features and how each one is protected (2026-12-15)

| Feature | Protection | Test |
|---|---|---|
| Forgot password | Laravel's password broker: random token, only a **hash** is saved, the link works **once** and for **60 minutes**. The answer is the same for a known and an unknown email (nobody can list accounts). New password must be 8+ characters with letters and numbers. Throttled (10 per minute). | PasswordAndProfileTest |
| Profile | The user comes from the session, never from the address, so nobody can edit another person. Only name and phone can be changed (email and role are ignored even if sent). Changing the password needs the **current** password. | PasswordAndProfileTest |
| Order messages | Same rule as the order files (`Order::canBeSeenBy`): the order's customer, the admin, a team member with a task on it; anyone else 404. Author is always the logged-in user. Text is escaped in Blade (`<script>` is shown as text). Max 2000 characters, 30 messages a minute. | OrderMessageTest |
| Receipts | Only for a **Paid** payment, only the order's customer and the admin; others 404. Numbers come from the database, nothing from the address. | ReceiptTest |
| Admin: services and company details | Admin routes only (role middleware). Demo link must start with `http://` or `https://` (no `javascript:`). Services are hidden, never deleted, so old orders keep working. | AdminServiceSettingTest |
| Search and filters | Parameter binding (no SQL injection); `%` and `_` typed by the user are escaped; the status must be one of the known names; a customer searches only inside his or her own orders. | SearchTest |
| Reports | Admin only. Counts only `Paid` payments, so a pending or failed payment never raises the income. | ReportTest |
| Reviews | Own order only (404), only after `Completed`, only once (unique `order_id`), rating 1 to 5. Shown publicly only with the customer's tick, and with the **first name only**. | ReviewTest |
| Change requests (screenshots) | Pictures only (JPG, PNG, WEBP, checked by content), 10 MB, max 5, private folder, random file names, opened only through `AttachmentController` (order's customer, admin, team member with a task). | ChangeRequestTest |

### What protects the whole system (summary)

1. **Login and roles:** hashed passwords, session id renewed at login, `auth`, `active` and `role:` middleware on every area; a deactivated user is logged out; throttle on login, register and password reset.
2. **Other people's data:** every order, payment, file and message page checks the owner and answers **404** (not 403), so the existence is not revealed.
3. **Forms:** `@csrf` in every form, server-side validation (Form Requests), mass assignment limited by `$fillable`, price and status never taken from a customer form.
4. **Payments:** the amount is calculated on the server (30% / 70%), the result is verified with the gateway, a payment is marked Paid in a database transaction with a lock (no double count).
5. **Files:** private storage, random names, type checked by content, `nosniff` header, size and count limits.
6. **Output:** Blade escapes all text (XSS); security headers on every response (`X-Frame-Options`, `nosniff`, `Referrer-Policy`).
7. **Database:** Eloquent / query builder with bound parameters (no SQL injection); foreign keys.
8. **AI assistant:** API key only on the server, privacy notice, 30 messages a day, the AI's answer is validated before it fills the form.
9. **Not done:** Content-Security-Policy, two-factor login, real HTTPS (needs the server), live gateway keys.
