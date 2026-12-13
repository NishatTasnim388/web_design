# Code Review, Day 54: Refactoring and Regression Test

The plan asks to move business logic from big controllers into **service classes** and run all tests again (the React hooks part does not apply: this project is Blade).

## 1. What was found

Controllers are small (largest: 150 lines). Two jobs inside them were not about pages or forms but about doing work:

| Where | Job |
|-------|-----|
| `Customer\OrderController@store` | build the order, save each attached file (name, path, type, size) |
| `Admin\OrderController@destroy` | delete payments, revision requests and the order in one transaction, then delete the files |

## 2. What was changed

New `app/Services/OrderService.php` (next to `SslCommerzService`) with two methods:

- `place(User $customer, array $data, array $files): Order`
- `delete(Order $order): void`

The controllers now only check the request, call the service and choose the page. Behaviour and messages are the same.
The unused `DB`, `Storage` and `OrderAttachment` imports were removed from the controllers.
The rule checks stay in the controller (`canBeDeleted()`, paid payment or project), so the service is only used after they pass.

## 3. Regression test

- Full suite before: 224 passed. After: **226 passed** (1489 assertions), the old order and delete tests unchanged.
- New `tests/Feature/OrderServiceTest.php`: `place` gives a Pending order of this customer with no price and a stored file; `delete` removes the order, its attachment rows and its file.

## 4. Not changed (on purpose)

| Place | Why left |
|-------|----------|
| `Customer\PaymentController` (`pay`, `canPay`, `newPayment`) | Already split in small private methods and covered by 4 payment-flow tests; a move later (`PaymentService`) is possible. |
| `Admin\ProjectController`, `TaskReviewController` | Short; the rules are in the models (`canSendPreview()`, `memberCanUpdate()`). |
| `DashboardController` counters | Plain queries, one per card (note D1 of Day 53). |
