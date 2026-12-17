# Code Review, Day 49: Payment Module (bKash)

*Updated on 17 December 2026: the payment gateway is now the bKash sandbox (Tokenized Checkout, API v2). It replaced SSLCOMMERZ.*

Files read: `Services/BkashService.php`, `Web/Customer/PaymentController.php`, `Http/Controllers/PaymentCallbackController.php`,
`Models/Payment.php`, `Models/Order.php` (amounts), `routes/api.php`, `config/services.php`.

## 1. The pieces

| Piece | Job |
|-------|-----|
| `Customer\PaymentController` | Starts a payment: checks, saves a **Pending** `Payment`, asks bKash for a page, redirects the customer there. |
| `BkashService` | The only code that talks to bKash: `createPayment()`, `executePayment()`, `queryPayment()`. |
| `PaymentCallbackController` | The customer's browser comes back here from bKash; it finishes the payment. |
| `Payment::markAsPaid()` | Marks the payment Paid **and** moves the order, both or neither (database transaction + row lock). |
| `payments` table | One row per attempt: `order_id`, `type` (`advance` or `final`), `amount`, `status` (`Pending`, `Paid`, `Failed`), `transaction_id` (unique), `gateway_response`, `paid_at`. |
| `.env` | `BKASH_BASE_URL` (sandbox address), `BKASH_USERNAME`, `BKASH_PASSWORD`, `BKASH_APP_KEY`, `BKASH_APP_SECRET`, `BKASH_CALLBACK_URL` (may stay empty). The keys never reach a Blade page. |

Amounts: `Order::advanceAmount()` = 30% of the price (rounded to 2 decimals); `Order::finalAmount()` = price minus that, so the two **always add up to the price**.
Example: price 20,000 gives 6,000 and 14,000.

## 2. The 30% advance, step by step

1. **Accepted.** The order is `Accepted` (the customer accepted the offer). The page shows "Pay 6,000 BDT with bKash".
2. **Start.** `POST /customer/orders/{id}/pay-advance` -> `PaymentController@advance` -> `pay()`:
   1. `canPay()`: the order belongs to the logged-in customer (else 404), the status is **Accepted** (else an error message), and there is **no Paid advance** yet.
   2. `isConfigured()`: the bKash keys are in `.env`, otherwise *"Online payment is not set up yet."* and nothing is saved.
   3. `checkUnconfirmed()`: if bKash did not answer last time, ask now what happened to that payment (see section 4).
   4. A **Pending** payment is saved: type `advance`, amount 6,000, transaction id like `WDC-12-AB12CD34EF` (order id + 10 random characters).
   5. `createPayment()` sends the amount, `BDT`, our transaction id and the callback address. bKash answers with its `paymentId` (saved in `gateway_response`) and the page address.
      If it refuses, the payment becomes **Failed** (the reason is saved) and the customer sees *"Could not open the payment page."*
   6. The customer is redirected to the bKash page.
3. **The customer approves** on the bKash page: wallet number, OTP, PIN. Our website sees none of them. No money has moved yet.
4. **The browser comes back** to `GET /api/payment/bkash/callback/{transactionId}?status=success` (or `failure`, `cancel`).
5. **Finish** (one callback at a time for an order, `Cache::lock`):
   1. Find the payment by its transaction id. Already `Paid`: do nothing, show success (so a refresh does no harm).
   2. `failure` or `cancel`: the payment becomes Failed. We do not call execute, so no money is taken.
   3. `isStillNeeded()`: the order must still be waiting for exactly this payment. If not, we do not execute.
   4. **`executePayment()`**: our server tells bKash to take the money. If the answer is lost or unclear, `queryPayment()` asks what happened.
   5. **`matches()`**: the answer must be `Completed`, with **our** transaction id, currency **BDT** and the **same amount**.
   6. All good: `markAsPaid()`. Otherwise the payment is **Failed**.
6. **`markAsPaid()`** (in one transaction): lock the payment row (`lockForUpdate`), if it is not yet Paid set `Paid`, `paid_at`, `gateway_response`;
   then if the type is `advance` **and the order is `Accepted`**, the order becomes **Advance Paid**. If anything fails, everything is undone.
7. **Back to the site:** `/customer/orders?payment=success&order=12`. The customer sees *"Payment successful."*
8. The admin can now start the project (`Order::canStartProject` needs a Paid advance).

**The login token.** Every bKash call needs an `id_token`. It lives for 60 minutes and bKash blocks an app that asks for more than two in one hour,
so `BkashService::token()` keeps it in the cache for 50 minutes.

## 3. The 70% final payment, step by step

Same code path, three differences:

| | 30% advance | 70% final |
|---|-------------|-----------|
| Allowed when the order is | `Accepted` | `Preview Approved` |
| Amount | `advanceAmount()` | `finalAmount()` (price minus the advance) |
| After a confirmed payment | `Accepted` -> `Advance Paid` | `Preview Approved` -> `Fully Paid` |

The order reaches `Preview Approved` only when the admin sent a preview and the customer approved it (see Day 48). After `Fully Paid` the admin can deliver
(`Order::canBeDelivered` needs the order `Fully Paid` **and** a Paid final payment).

## 4. How duplicates, lost answers and cheating are handled

| Risk | Protection |
|------|-----------|
| Paying the same step twice | `canPay()` refuses when a Paid payment of that type exists. |
| Two payment pages open, approved on both | Only the first is executed; `isStillNeeded()` stops the second before any money is taken. |
| The page is refreshed, or opened twice at the same moment | The lock lets one finish first; the second one sees Paid and stops. |
| bKash does not answer execute **and** query | The payment stays Pending and is marked `unconfirmed`; the customer sees "Please do not pay again". When they press Pay again, we first ask bKash: Completed -> the payment is confirmed; not completed -> a new payment can start; still no answer -> refused for now. |
| Fake `status=success` in the address | It only makes our server ask bKash. Without the customer's PIN bKash does not answer Completed. |
| An answer for another transaction, a smaller amount, or in USD | `matches()` checks the transaction id, `BDT` and the amount. |
| Paying the 70% before the preview is approved, or someone else's order | `canPay()`: status check and owner check (404). |
| The callback route has no login | On purpose: the login may have expired on the bKash page. The safety comes from the server-side check, not from the session. |

## 5. Tests

`PaymentFlowTest`, `PaymentTest` and `PaymentVerificationTest` use a pretend bKash (`tests/Concerns/FakesBkash.php`) that answers in the format of the official API v2 documentation.
No internet and no real money are used. They cover both payments from start to end, wrong amount, currency and transaction, cancel and failure, two open pages, and a bKash that does not answer.

**What still needs real sandbox keys (manual):** put the keys in `.env`, place an order, accept the offer, press Pay, and use the sandbox wallet number, OTP and PIN.
This works on localhost too, because bKash sends the customer's own browser back (there is no server-to-server message).

## 6. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| P1 | Paying on two open pages used to record two Paid payments. | Low | Fixed with the bKash version: the second one is never executed. |
| P2 | Anyone who knows a transaction id can open the callback with `status=cancel` and mark that Pending payment Failed. The id is random and secret, no money is taken, and the customer can pay again. | Info | Accepted. |
| P3 | The callback does not check that the payment belongs to the logged-in customer (there is no login there). It does not need to: it only confirms a real payment and sends the browser to My Orders. | Info | None |
| P4 | The `gateway_response` of a refused start stores the error text, not the secret keys. | Info | OK |
| P5 | There is no refund or manual "mark as paid" screen for the admin. | Info | Not in the plan. |
