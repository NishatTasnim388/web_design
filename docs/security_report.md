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
| 13 | CSRF | Every form has `@csrf`; the payment callbacks live in `routes/api.php` on purpose (they come from SSLCOMMERZ) and are checked on the server (tran_id, currency, amount) | Pass (by design; Laravel turns CSRF off inside tests, so it is not unit tested) |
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
(or the demo seeders not run), and the real SSLCOMMERZ keys are not set yet.

## 4. Not covered

- No Content-Security-Policy header (the pages use inline Alpine/Tailwind styles; a strict policy needs more work).
- No penetration test tool was run; this is a code review plus tests.
- No two-factor login and no password reset by email (not in the plan).
