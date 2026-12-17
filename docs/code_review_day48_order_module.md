# Code Review, Day 48: Order Module and Status Changes

Files read: `Models/Order.php`, `Models/Payment.php`, `Admin/OrderController`, `Admin/PreviewController`, `Admin/DeliveryController`,
`Admin/RevisionController`, `Customer/OrderController`, `Customer/PaymentController`, `Customer/PreviewController`, `Models/Project.php`,
`PaymentCallbackController`, and the request classes of these actions.

## 1. The ten statuses

`Pending`, `Offered`, `Accepted`, `Advance Paid`, `Preview Sent`, `Preview Approved`, `Fully Paid`, `Completed` (the happy path),
and `Rejected`, `Cancelled` (the two ways out). They are constants in `Order` (`Order::PENDING` ...), listed in `Order::STATUSES`.
The status is a plain string column, so **every change is a controller (or `Payment::markAsPaid`) setting `$order->status`**;
each one first checks the current status. There is no generic "set status" route.

```
 Pending --admin approve--> Offered --customer accept--> Accepted --advance 30% paid--> Advance Paid
    |                          |                                                          |   ^
 admin reject              customer decline                              admin sends preview   customer asks revisions
    v                          v                                                          v   |
 Rejected                  Cancelled                                                  Preview Sent
                                                                                          |
                                                                              customer approves preview
                                                                                          v
                          Completed <--admin delivers-- Fully Paid <--final 70% paid-- Preview Approved
```

## 2. Every allowed status change, and who can make it

| # | From | To | Who / what | Code | Extra condition |
|---|------|----|-----------|------|-----------------|
| 1 | (new) | Pending | Customer places the order | `Customer\OrderController@store` | Active service, requirements 20+ chars |
| 2 | Pending | Offered | **Admin** sends the offer | `Admin\OrderController@approve` | Price >= 1 and a future deadline |
| 3 | Pending | Rejected | **Admin** rejects | `Admin\OrderController@reject` | A reason of 5+ characters |
| 4 | Offered | Accepted | **Customer** (owner) accepts | `Customer\OrderController@accept` | |
| 5 | Offered | Cancelled | **Customer** (owner) declines | `Customer\OrderController@decline` | |
| 6 | Accepted | Advance Paid | **Payment** (confirmed by bKash, not a person) | `Payment::markAsPaid` | A verified 30% payment (transaction id, BDT, amount checked) |
| 7 | Advance Paid | Preview Sent | **Admin** sends the preview link | `Admin\PreviewController@send` | Every task of the project is Approved (`Project::canSendPreview`) |
| 8 | Preview Sent | Preview Approved | **Customer** (owner) approves | `Customer\PreviewController@approve` | Also saves the portfolio permission |
| 9 | Preview Sent | Advance Paid | **Customer** (owner) asks for revisions | `Customer\PreviewController@requestRevision` | Saves an Open revision request (10+ chars). The admin adds correction tasks; sending a new preview resolves the request |
| 10 | Preview Approved | Fully Paid | **Payment** (confirmed by bKash) | `Payment::markAsPaid` | A verified 70% payment |
| 11 | Fully Paid | Completed | **Admin** delivers | `Admin\DeliveryController@store` | A **Paid** final payment exists (`Order::canBeDelivered`) and a valid delivery link |

Row 9 is the only step **backwards**: the order returns to `Advance Paid` (development) and the loop 7 -> 9 -> 7 can repeat.

**Final statuses:** `Rejected`, `Cancelled` and `Completed` have no way out. Nothing in the code changes them again.

**Not status changes, but also order actions:**
- Start a project: **Admin**, only in a project status (Advance Paid .. Fully Paid) with a Paid advance, once per order (`Order::canStartProject`). Status stays the same.
- Delete an order: **Admin**, only Rejected or Cancelled, with no paid payment and no project (`Order::canBeDeleted` + checks). Done in a database transaction; attachments are removed too.
- Add to the portfolio: **Admin**, only Completed + permission given + not added before (`Order::canBeAddedToPortfolio`).

What the roles can **not** do: the **team member** never changes an order (only task progress/submission); the **customer** cannot set price, status or owner
(`store` sets only the allowed fields by hand, and `SecurityTest` sends price, status and owner as extra fields to prove they are ignored); a **visitor** can do nothing.

Payment transitions (rows 6 and 10) are written so that the same payment is never applied twice: `markAsPaid` locks the payment row
(`lockForUpdate`), does nothing if it is already `Paid`, and changes the order only from the exact expected status.

## 3. The proof: `tests/Feature/OrderTransitionsTest.php`

Ten actions (rows 2 to 11) are tried on an order in **each of the ten statuses**: 100 tries. For every try the test expects the status to change
**only** from the one allowed status (the table above) and to stay unchanged otherwise.
It passed against the real code, and it was checked by breaking a guard on purpose (the "is it Offered?" check in `accept`): the test failed
with *Action "customer accepts the offer" on an order that is "Pending" should give "Pending"*, and the file was restored.

Other tests that cover the same module from other sides: `OrderWorkflowTest`, `PaymentTest`, `PaymentVerificationTest`, `WorkflowRulesTest`,
`PreviewTest`, `RevisionTest`, `DeliveryTest`, `FullWorkflowTest`.

## 4. What was added to the code (comments only, nothing else changed)

Docblocks on every method that had none: `Customer\PreviewController` (`show`, `approve`, `requestRevision`), `Admin\PreviewController@send`,
`Admin\DeliveryController@store`, `Admin\RevisionController` (`index`, `storeTask`), the seven relation methods of `Order`
(`customer`, `service`, `aiConversation`, `payments`, `project`, `revisionRequests`, `portfolioItem`) and `Payment::order`.
Each docblock names the status change where there is one.

## 5. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| O1 | After the offer is accepted (Accepted) there is no way to cancel before paying; the order just waits. | Info | Not in the plan; the admin can still delete only Rejected/Cancelled orders. |
| O2 | The statuses are plain strings checked in each controller. A single `canTransitionTo()` method would be tidier, but the table test now guards every rule. | Info | None. |
| O3 | There is no log of *when* each status changed (see BUG-01 in the manual test report). | Low | Open, same as BUG-01. |
