# New features (2026-12-15)

| Feature | Who | Where | Code |
|---|---|---|---|
| Forgot password (email link, 60 minutes, one use) | everyone | Login page link, `/forgot-password` | `PasswordResetController`, `views/auth/forgot-password`, `reset-password` |
| My profile (name, phone, password) | every role | click the name in the top bar, `/profile` | `ProfileController`, `ProfileRequest`, `views/profile/show` |
| Messages inside an order | customer, admin, team member of the order | order page / task page | `OrderMessageController`, `OrderMessage`, `components/order-messages` |
| Payment receipt (print or save as PDF) | customer, admin | "Receipt" next to a Paid payment | `ReceiptController`, `views/receipts/show` |
| Services and company details editor | admin | menu "Services", "Company details" | `Admin\ServiceController`, `Admin\SettingController`, `Setting`, `LoadCompanySettings` middleware |
| Search and filters | admin (orders, projects), customer (own orders) | search box above the list | `Support\Search`, `components/search-box` |
| Reports (money, orders per month, status, top services) | admin | menu "Reports" | `Admin\ReportController`, `views/admin/reports` |
| Review and rating after delivery | customer writes, admin reads, home page shows public ones | order page (Completed) | `Customer\ReviewController`, `Review`, `ReviewSeeder` |

New tables: `order_messages`, `settings`, `reviews` (and the change-request columns). Run `php artisan migrate`.
On this computer mail goes to `storage/logs/laravel.log` (`MAIL_MAILER=log`): the reset link is in that file. For a real server set the MAIL_* values in `.env`.
Tests: 301 (new files: PasswordAndProfileTest, OrderMessageTest, ReceiptTest, AdminServiceSettingTest, SearchTest, ReportTest, ReviewTest).
