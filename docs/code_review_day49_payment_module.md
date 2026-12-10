# Code Review, Day 49: Payment Module (SSLCOMMERZ)

Files read: `Services/SslCommerzService.php`, `Web/Customer/PaymentController.php`, `Http/Controllers/PaymentCallbackController.php`,
`Models/Payment.php`, `Models/Order.php` (amounts), `routes/api.php`, `config/services.php`.

## 1. The pieces

| Piece | Job |
|-------|-----|
| `Customer\PaymentController` | Starts a payment: checks, saves a **Pending** `Payment`, asks the gateway for a page, redirects the customer there. |
| `SslCommerzService` | The only code that talks to SSLCOMMERZ: `startSession()` and `validate()`. |
| `PaymentCallbackController` | Receives SSLCOMMERZ's answers: `success`, `fail`, `cancel` (the customer's browser) and `ipn` (SSLCOMMERZ's server). |
| `Payment::markAsPaid()` | Marks the payment Paid **and** moves the order, both or neither (database transaction + row lock). |
| `payments` table | One row per attempt: `order_id`, `type` (`advance` or `final`), `amount`, `status` (`Pending`, `Paid`, `Failed`), `transaction_id` (unique), `gateway_response`, `paid_at`. |
| `.env` | `SSLCZ_STORE_ID`, `SSLCZ_STORE_PASSWORD`, `SSLCZ_SANDBOX` (true = test money). The password never reaches a Blade page. |

Amounts: `Order::advanceAmount()` = 30% of the price (rounded to 2 decimals); `Order::finalAmount()` = price minus that, so the two **always add up to the price**.
Example: price 20,000 gives 6,000 and 14,000.

## 2. The 30% advance, step by step

1. **Accepted.** The order is `Accepted` (the customer accepted the offer). The page shows "Pay 6,000 BDT".
2. **Start.** `POST /customer/orders/{id}/pay-advance` -> `PaymentController@advance` -> `pay()`:
   1. `canPay()`: the order belongs to the logged-in customer (else 404), the status is **Accepted** (else an error message), and there is **no Paid advance** yet.
   2. `isConfigured()`: Store ID and password are in `.env`, otherwise *"Online payment is not set up yet."* and nothing is saved.
   3. A **Pending** payment is saved: type `advance`, amount 6,000, transaction id like `WDC-12-AB12CD34EF` (order id + 10 random characters).
   4. `startSession()` posts to `/gwprocess/v4/api.php` with the store keys, the amount, `BDT`, the transaction id, the four return addresses
      (`success_url`, `fail_url`, `cancel_url`, `ipn_url`) and the customer's details. The gateway answers `SUCCESS` and a `GatewayPageURL`.
      If it refuses, the payment becomes **Failed** (the reason is saved in `gateway_response`) and the customer sees *"Could not open the payment page."*
   5. The customer is redirected to the SSLCOMMERZ page (`redirect()->away`).
3. **The customer pays** on SSLCOMMERZ (card, bKash, Nagad, banking). Our website sees nothing of the card data.
4. **Two messages come back** (either one, or both):
   - **Browser:** `POST /api/payment/sslcommerz/success` with `tran_id` and `val_id`.
   - **Server:** `POST /api/payment/sslcommerz/ipn` with `tran_id`, `status`, `val_id`.
5. **Confirm** (same logic in both):
   1. Find the payment by `tran_id`. Not found: failed page (success) or 404 (IPN).
   2. Already `Paid`: do nothing, show success (so a refresh or the second message does no harm).
   3. IPN only: a `status` other than `VALID`, or no `val_id`, changes nothing.
   4. **`validate(val_id)`**: our server asks `validationserverAPI.php` "is this payment real?". Only `VALID` or `VALIDATED` counts.
      The browser's "success" alone is never trusted, because anyone can open that address.
   5. **`isGenuine()`**: the answer must have **our** `tran_id`, currency **BDT**, and the **same amount** (tolerance 0.01, so `6000` equals `"6000.00"`).
   6. All good: `markAsPaid()`. Otherwise `success` marks the payment **Failed**; the IPN answers 400 and changes nothing.
6. **`markAsPaid()`** (in one transaction): lock the payment row (`lockForUpdate`), if it is not yet Paid set `Paid`, `paid_at`, `gateway_response`;
   then if the type is `advance` **and the order is `Accepted`**, the order becomes **Advance Paid**. If anything fails, everything is undone.
7. **Back to the site:** `redirect()->away(/customer/orders?payment=success&order=12)`. The customer sees *"Payment successful."*
   `fail` and `cancel` mark a still-Pending payment Failed and show their own message.
8. The admin can now start the project (`Order::canStartProject` needs a Paid advance).

## 3. The 70% final payment, step by step

Same code path, three differences:

| | 30% advance | 70% final |
|---|-------------|-----------|
| Allowed when the order is | `Accepted` | `Preview Approved` |
| Amount | `advanceAmount()` | `finalAmount()` (price minus the advance) |
| After a confirmed payment | `Accepted` -> `Advance Paid` | `Preview Approved` -> `Fully Paid` |

The order reaches `Preview Approved` only when the admin sent a preview and the customer approved it (see Day 48). After `Fully Paid` the admin can deliver
(`Order::canBeDelivered` needs the order `Fully Paid` **and** a Paid final payment).

## 4. How duplicates and cheating are handled

| Risk | Protection |
|------|-----------|
| Paying the same step twice | `canPay()` refuses when a Paid payment of that type exists. |
| `success` and `ipn` both arrive, or the page is refreshed | The Paid check, then `lockForUpdate` in `markAsPaid`: the second one waits, sees Paid, stops. |
| Fake "success" in the browser | The payment is confirmed only by our own call to the validation API. No `val_id` means no change. |
| Valid payment of another order, or of a smaller amount, or in USD | `isGenuine()` checks `tran_id`, `BDT` and the amount. |
| Paying the 70% before the preview is approved, or someone else's order | `canPay()`: status check and owner check (404). |
| Paid but the order is in the wrong status | `markAsPaid` marks the payment Paid but moves the order only from the exact status. |
| Callback routes without login or CSRF | On purpose: they live in `routes/api.php`; the safety comes from the server-side validation, not from the session. |

## 5. Checked again with sandbox-style data: `tests/Feature/PaymentFlowTest.php`

The real sandbox needs a Store ID and password, which are **not set yet**, so a fake gateway plays SSLCOMMERZ (session call -> a page,
validation call -> VALID for the transaction it is asked about). No internet is used. Four tests:

1. **Both payments through the real routes:** an Accepted order of 20,000: start the 30% (a Pending payment of 6,000 with a well-formed transaction id,
   and the gateway is sent `BDT`, the amount, the transaction id and the success and IPN addresses) -> the browser comes back -> `Advance Paid`.
   The 70% is refused before the preview is approved. After approval the 70% is started, this time only the **IPN** arrives (the customer closed the browser)
   -> `Fully Paid`. The two Paid payments add up to 20,000 and the order can be delivered.
2. **A made-up failure does not block the real payment:** a fake `success` with a made-up `val_id` marks the Pending payment Failed, but the real IPN afterwards still confirms it.
3. **Two payment pages for the same step, both paid:** both are recorded Paid, the order moves only once (see P1).
4. **The gateway refuses to start:** the payment is Failed with the reason saved, the order stays `Accepted`.

The test was checked by breaking the code on purpose (currency changed to USD in `startSession`): it failed, and the file was restored.
Together with `PaymentTest` (17 tests of rules, amounts, IPN) and `PaymentVerificationTest` (8 tests: wrong amount, currency, transaction, missing `val_id`), the module is well covered.

**What still needs a real sandbox account (manual, later):** the exact field names of the live gateway answer, the redirect back from the real payment page, and the IPN reaching a public address
(it needs a tunnel such as ngrok, already allowed in `bootstrap/app.php`). Steps: put the test Store ID and password in `.env` with `SSLCZ_SANDBOX=true`, place an order, accept the offer, press Pay, use a sandbox test card.

## 6. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| P1 | The "already paid" check happens when a payment **starts**. If the customer opens two payment pages for the same step and pays on both, both payments are recorded Paid (the order moves only once). The extra money must be given back by hand. | Low | Open. Test `test_two_payment_pages_for_the_same_step...` documents it. Idea: refuse a second Pending payment of the same type while another is open. |
| P2 | Anyone who knows a `tran_id` can post a made-up `val_id` to `/success` and mark that Pending payment Failed. The id is random and secret, and a real IPN or success still confirms it later (tested), so the harm is small. | Info | Accepted. |
| P3 | `success` does not check that the payment belongs to the logged-in customer (there is no login there). It does not need to: it only confirms a real payment and sends the browser to My Orders. | Info | None |
| P4 | The `gateway_response` of a refused start stores the error text, not the secret keys. | Info | OK |
| P5 | There is no refund or manual "mark as paid" screen for the admin. | Info | Not in the plan. |
