# Demo Script (Day 57): the full workflow in about 10 minutes

**Goal:** show one order going through every stage: Order, Admin Approval, 30% Advance Payment, Task Assignment, Work Submission, Admin Review,
Customer Approval, 70% Final Payment and Delivery. Passwords are in the README ("Demo logins").

## Before the demo (once)
1. XAMPP Apache and MySQL are running; `php artisan migrate:fresh --seed` (or import `database/webdesign_company_ms.sql`), then `npm run build`.
2. `.env` has the bKash **sandbox** keys (`BKASH_USERNAME`, `BKASH_PASSWORD`, `BKASH_APP_KEY`, `BKASH_APP_SECRET`). bKash sends the customer's own browser back to `APP_URL`, so this also works on localhost.
   Keep the sandbox test wallet number, OTP and PIN ready. Without keys the pay button shows a message: then play steps 4 and 8 from the test (`php artisan test --filter=PaymentFlowTest`).
3. Open **three browser profiles or windows**: Customer, Admin, Team member (so no one logs out). Use `customer@webdesign.test`, `admin@webdesign.test` (login at `/admin/login`) and `team@webdesign.test`.
4. Keep a small image or PDF ready for the order attachment.

## The script
| # | Who | What to do and show | Say |
|---|-----|---------------------|-----|
| 1 | Customer | Open `/services`, choose **Business Website**, press order. Fill the requirements, add a budget idea, attach the file, **Place order**. | "The order starts as Pending. The customer cannot set a price." Show the stage tracker: stage 2. |
| 2 | Admin | Dashboard shows 1 new order. Open it, check the requirements and file, enter **price 20000** and a **deadline**, **Send offer to customer**. | "Only the admin sets price and deadline." Status Offered. |
| 3 | Customer | Open the order: price, 30% (6,000) and 70% (14,000) shown. Press **Accept offer**. | Status Accepted; the tracker moves to stage 4. |
| 4 | Customer | Press **Pay 6,000 BDT with bKash**, pay on the bKash sandbox page with the test wallet number, OTP and PIN. | "The payment is checked on the server with bKash, not just by the browser." Banner "Payment successful", status Advance Paid. |
| 5 | Admin | Open the order, **Start project**. On the project page add a task "Build the pages", assign it to the team member, due date, **Add task**. | "Only after the advance is verified the project can start." |
| 6 | Team | My Tasks shows the task (only own tasks). Open it, set In Progress 50%, then **Submit for review** with a note and a work link. | Status Submitted. Try opening another member's task address: 404. |
| 7 | Admin | Project page: open the submission, first press **Request corrections** with a note. Team member sees the note, submits again. Admin **Approve**. | Shows the internal review loop. All tasks approved, then add a preview link and **Send preview**. |
| 8 | Customer | Order shows **Review the preview**. Open it: first **Request changes** (a comment), admin sees it on **Revisions**, adds a correction task, team does it, admin approves and sends the preview again. Customer **Approve**, tick the portfolio permission. | Shows the customer review loop and the permission checkbox. |
| 9 | Customer | Press **Pay 14,000 BDT with bKash**, pay in the sandbox. | Status Fully Paid. |
| 10 | Admin | Order page: enter the **delivery link**, **Deliver to customer**. Then **Portfolio** page: add the project with a picture. | "Delivery is possible only when the final payment is verified." Status Completed. |
| 11 | Customer / Public | Customer order page shows the delivery link; open `/portfolio`: the project is there. | The workflow ends. |

## Quick extras if there is time (one minute each)
- Customer tries `/admin`: sent away (role check). A customer opens another customer's order address: 404.
- Admin **Projects** overview with filters and the activity history.
- `php artisan test` finishes green (301 tests).

## Plan B if something fails live
Use the seeded orders: Farhana Akter's project (Advance Paid, one task Submitted), Tanvir Alam's order #12 (Preview Sent) and order #13 (Fully Paid, ready to deliver). All steps from 7 to 11 work on them.
The same flow is checked by `FullWorkflowTest` and `SeededReviewLoopsTest`.

## Video recording (Day 57)
Record the screen with Xbox Game Bar (`Win+G`) or OBS: the three windows side by side, the steps above in order, about 8 to 10 minutes, voice on. Name it `demo_full_workflow.mp4` and keep a copy outside the project folder.
