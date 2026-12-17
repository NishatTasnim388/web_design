# Code Review, Day 47: Authentication, Role Middleware, Validation

The plan mentions Sanctum, a React Auth Context, Axios interceptors and a Protected Route component.
This project now uses **Laravel session login with Blade**, so:

| Plan item | In this project |
|-----------|-----------------|
| Sanctum tokens | Not used. Laravel's `web` guard keeps the user in the **session** (a cookie). |
| React Auth Context | The server session. `auth()->user()` works in every controller and view. |
| Axios interceptor (401 -> login) | The `auth` middleware redirects a visitor to the login page (`bootstrap/app.php`, `redirectGuestsTo`). |
| Protected Route component | Route groups with `auth` and `role:...` in `routes/web.php`. |

Files read: `Web/AuthController.php`, `Requests/Auth/LoginRequest.php` and `RegisterRequest.php`,
`Middleware/EnsureRole.php`, `Models/User.php`, `routes/web.php`, `bootstrap/app.php`, `views/auth/login.blade.php`, `config/auth.php`.

## 1. The users table (what a role is)

`users`: `name`, `email` (unique, 150), `phone`, `password` (hashed by the `'hashed'` cast), `role` (enum `customer | admin | team_member`),
`status` (enum `active | inactive`), `skill` (team members only). A role is a column, not a separate table.
`User` has `isAdmin()`, `isTeamMember()`, `isActive()` and `homePath()` (`/admin`, `/team` or `/customer`).

## 2. Validation (FormRequest)

| Request | Rules |
|---------|-------|
| `LoginRequest` | email: required, valid email. password: required, string. |
| `RegisterRequest` | name required max 100. email required, valid, max 150, **unique**. phone required, Bangladesh mobile `01[3-9]` + 8 digits. password required, **confirmed**, min 8, letters and numbers. |

The register form has **no** `role` or `status` field and the controller sets them itself, so nobody can register as admin
(`AuthTest::test_nobody_can_register_as_admin_by_adding_a_role_field`).
The messages are friendly and the form is `novalidate`, so the server rules are what really protect the data.

## 3. The full login flow, from the form to the database

1. **Open the page.** `GET /login` (route `login`, group `guest`). A logged-in user is sent to his or her own home instead (`redirectUsersTo`).
   `GET /admin/login` is the same view with `$adminOnly = true`.
2. **Send the form.** `POST /login` (or `/admin/login`). The form has `@csrf`. The route has `throttle:10,1`: the 11th try in a minute gets 429.
3. **`LoginRequest`** checks that both fields are filled and the email looks like an email. On failure: back to the form with errors.
4. **`AuthController@attemptLogin`** runs these checks in this order:
   1. `User::where('email', ...)->first()` is the only database query (bound, so SQL injection is not possible).
      No user **or** `Hash::check` fails: the one message *"The email or password is incorrect."* (it never says which part was wrong).
   2. The account is not `active`: *"This account has been deactivated..."*. This is shown only **after** the password is right, so it cannot be used to find out which emails exist.
   3. `/admin/login` and the user is not an admin: refused with *"This login is for the admin only..."*. The customer is **not** logged in.
5. **Log in.** `Auth::login($user)` stores the user id in the session. `session()->regenerate()` gives a **new session id** (stops session fixation).
6. **Redirect.** `redirect()->intended($user->homePath())`: back to the private page the visitor first wanted, otherwise to `/admin`, `/team` or `/customer`.
7. **Every next request.** The session cookie comes back, Laravel loads the user (sessions are stored in the `sessions` table), and the route's middleware runs (section 4).
8. **Logout.** `POST /logout`: `Auth::logout()`, `session()->invalidate()` (the old session is destroyed), `regenerateToken()` (new CSRF token), redirect to home.

Register uses the same ending: save the user (role `customer`, status `active`), `Auth::login`, `session()->regenerate()`, redirect to `/customer`.

## 4. How each role is allowed or blocked

Two middleware work together. `auth` asks "are you logged in?" and `role:x` asks "are you the right role?".

`EnsureActive` (alias `active`, on the whole `auth` group): a logged-in user whose status is `inactive` is logged out at once
(session invalidated) and sent to Login with the deactivated message, even if the admin deactivated the account while the person was logged in.
It covers **every** logged-in URL, including `/attachments/{id}` and `/logout` (added after note A1).

`EnsureRole::handle()`:
1. No user, or the role is not in the list: a logged-in user is redirected to **his or her own home**; a visitor goes to Login.
2. Otherwise the request continues.

| Area | Middleware | Customer | Team member | Admin | Visitor |
|------|------------|----------|-------------|-------|---------|
| Home, Services, Portfolio, Contact | none | yes | yes | yes | yes |
| `/login`, `/register`, `/admin/login` | `guest` | to own home | to own home | to own home | yes |
| `/customer/...` (orders, pay, preview) | `auth` + `role:customer` | yes | to `/team` | to `/admin` | to Login |
| `/admin/...` | `auth` + `role:admin` | to `/customer` | to `/team` | yes | to Admin Login |
| `/team/...` (my tasks, submit) | `auth` + `role:team_member` | to `/customer` | yes | to `/admin` | to Login |
| `/attachments/{id}` | `auth` only | own orders | orders where he has a task | all | to Login |
| `POST /logout` | `auth` | yes | yes | yes | to Login |
| `/api/payment/bkash/callback/*` | none (the browser comes back from bKash; checked on the server) | | | | |

On top of the role, **the data** is checked in the controller or model:
- A customer sees only his own orders: `checkOwner()` gives **404** for another person's order.
- Attachments: `Order::canBeSeenBy()` (admin, owner, or a team member with a task in that order's project), otherwise 404.
- A team member sees only tasks assigned to him.
- Admin-only actions (approve, reject, deliver, portfolio, team management) are all inside `role:admin`.

Why "redirect" for a wrong role but "404" for someone else's data: the redirect is friendly for a normal mistake (a customer typing `/admin`),
and the 404 hides whether an order number exists.

These rules are proved by `AuthTest`, `RouteAccessTest`, `TeamManagementTest` and `SecurityTest`.

## 5. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| A1 | `EnsureRole` logged out a deactivated user, but `/attachments/{id}` and `/logout` were in the `auth` group without `role:`, so a member deactivated while logged in could still open a file (confirmed with a temporary test: 200). | Low | **Fixed**: new `EnsureActive` middleware (`active`) on the whole `auth` group; the duplicate check was removed from `EnsureRole`. Test: `SecurityTest::test_a_deactivated_user_cannot_open_an_attachment` (fails without the fix, passes with it). |
| A2 | When the email does not exist the code skips `Hash::check`, so that answer is a little faster than a wrong password (timing difference). The message is the same. | Info | Accepted for this project. |
| A3 | There is no "Remember me", no password reset by email and no email verification (`email_verified_at` exists but is not used). | Info | Not in the plan. |
| A4 | `intended()` may send a customer to an admin URL he saved earlier; `EnsureRole` then redirects him home, so nothing leaks. | Info | None |
| A5 | Throttling is per IP address (Laravel default for guests), so many people behind one office IP share the 10 tries. | Info | Fine for now. |
