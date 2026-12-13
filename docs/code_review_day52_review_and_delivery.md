# Code Review, Day 52: Review, Revision and Delivery Flow (with the demo data)

Files read: `Admin\TaskReviewController`, `Team\TaskController@submit`, `Customer\PreviewController`, `Admin\PreviewController`, `Admin\RevisionController`,
`Admin\DeliveryController`, `Order::canBeDelivered()`, `Project::canSendPreview()`, `database/seeders/ProjectSeeder.php`.

## 1. The demo data used (`php artisan db:seed`)

| Demo item | State | Used for |
|-----------|-------|----------|
| Project of order #11 (E-commerce for Farhana Akter), order **Advance Paid** | task "Design the main pages" is **Submitted** (one submission, not reviewed), one task To Do, one In Progress | Loop 1 |
| Order #12 (Business Website for Tanvir Alam), order **Preview Sent** | all 3 tasks Approved, one earlier revision request already **Resolved** | Loop 2 and the delivery refusal |
| Order #13 (Portfolio Website for Tanvir Alam), order **Fully Paid** | advance 5,400 and final 12,600 both **Paid**, all tasks Approved | Delivery |

The seeder can run twice without adding anything twice (`updateOrCreate`), proved by `DemoDataTest`.

## 2. Loop 1, the internal review (admin and team member)

Runs while the order is **Advance Paid**. Every round is one row in `task_submissions`.

1. **Submitted.** The member sends a note and a link: task `Submitted`, 100%, one new submission (not reviewed). *(Team\TaskController@submit)*
2. **Admin reviews.** The project page shows the work, the note and the link with two choices.
   - **Approve** -> task `Approved`, 100%, correction note cleared; the submission gets `reviewed_by`, `reviewed_at`, `review_result = Approved`.
   - **Request corrections** (note of 5+ characters) -> task `Correction Needed` with the note; the submission gets the review with result `Correction Needed`.
3. **Back to the member.** The task page shows the admin's note. A `Correction Needed` task can be updated and **submitted again** (the same two forms),
   which creates a **second** submission, clears the note and returns to step 1.
4. The loop ends when the admin approves. The history keeps every round: who submitted, who reviewed, when, and the result.

Guards: only the **assigned** member can submit (404 otherwise), only while the task is To Do / In Progress / Correction Needed, and the admin can review only a `Submitted`
task that has an unreviewed submission. An Approved task cannot be edited or deleted.

## 3. Loop 2, the customer review (customer and admin)

Starts when **every** task is Approved and the admin sends the preview (`Advance Paid -> Preview Sent`, `Project::canSendPreview()`).

1. **Customer opens the preview** (`/customer/orders/{id}/preview`, only while `Preview Sent`).
2. **Customer asks for changes** (10+ characters): a revision request `Open` is saved and the order goes **back** to `Advance Paid`.
3. **Admin sees it** on the **Revisions** page (open ones first) and adds a **correction task** (`RevisionController@storeTask`): a normal task, To Do, for an active member.
4. **The new task blocks the next preview.** `canSendPreview()` is false until it is Approved, so Loop 1 runs again for the correction task.
5. **Admin sends the new preview.** The order is `Preview Sent` again and **every Open revision request becomes `Resolved`** (`PreviewController@send`).
6. **Customer approves** -> `Preview Approved` (and chooses whether the project may appear in the portfolio). If not happy, go to step 2 again; the loop can repeat.
7. The customer pays the 70% (Day 49) and the order becomes `Fully Paid`.

## 4. The delivery rule

`Order::canBeDelivered()` is true only when **both** are true:

1. the order status is **Fully Paid**, and
2. a **final (70%)** payment with status **Paid** exists (the gateway has verified it).

`Admin\DeliveryController@store` then needs a valid `https://...` link (`DeliverOrderRequest`), saves it and sets the order to **Completed**.
The delivery form is shown only when the rule is true, and the controller checks it again. A second delivery is refused (the order is no longer Fully Paid).
The customer sees the delivery link on the order page only when the order is `Completed`.

After delivery the admin may add the project to the portfolio, but only if the customer gave permission at the preview approval (Day 53 checks that rule).

## 5. Checked on the demo data: `tests/Feature/SeededReviewLoopsTest.php` (3 tests, 44 assertions)

| Test | What it does with the demo data | Result |
|------|---------------------------------|--------|
| Loop 1 | Takes the demo Submitted task: admin sends it back, the designer sees the note, submits again, admin approves. Checks status, progress, the cleared note and the history (`Approved`, then `Correction Needed`, both reviewed by the admin). | Pass |
| Loop 2 | Takes the demo Preview Sent order: the customer asks for changes (order back to Advance Paid, request Open); admin sees it, adds a correction task; sending a preview is refused; member submits, admin approves; preview sent again (Open requests are now Resolved: 0 Open, 2 Resolved); customer approves with the portfolio permission. | Pass |
| Delivery rule | Preview Sent order: delivery refused. Fully Paid order with its 70% payment set back to Pending: refused. Payment Paid again: delivered, the customer sees the link. A second delivery is refused and the first link stays. | Pass |

Checked by breaking the code on purpose (the line that resolves the revision requests in `PreviewController@send` was disabled): loop 2 failed
(*1 matches expected 0*), and the file was restored.
`FullWorkflowTest` runs the same loops on newly made data, so the flow is now proved on both fresh and demo data.

## 6. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| R1 | Both loops are limited only by the task and order statuses. There is no limit on how many times a task can be sent back, or how many revisions a customer can ask for. | Info | Business decision; the plan does not set a limit. |
| R2 | When the admin sends the preview, **all** Open revisions become Resolved together, even if only some were handled by correction tasks. | Info | Fine for this size; a task-to-revision link would be needed to be exact. |
| R3 | The customer's revision comment and the admin's correction task are not linked in the database (the revisions page shows them side by side). | Info | Accepted (see R2). |
| R4 | See also T1 and T2 of the Day 50 review (tasks can be added to a Completed project; a Submitted task can be reassigned). | Low | Open |
