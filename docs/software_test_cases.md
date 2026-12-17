# Software Test Cases (Plan Day 41)

Web Design Company Management System (Laravel + Blade). This table is the base of Chapter 8 (System Quality and Testing).

**How to read it**
- **Actual result** and **Status** come from a real run, not from the plan: `php artisan test` ran all **301 tests (all passed)** on 2026-12-15. The last column names the PHPUnit test file and test that checks the case, so anyone can run it again (`php artisan test --filter=<file name>`).
- **Pass** = the automated test passed. **Pass (manual)** = checked by hand in the browser. **Not tested yet** = no test exists, so no result is claimed; these are listed under "Gaps" at the end.
- The plan mentioned a Postman collection. The pages are now Blade pages with session login (no JSON API), so the same checks are written as feature tests that send real requests to the routes. Only the bKash callback in `routes/api.php` is called from outside.
- The AI assistant is not built in the Blade version, so it has no test cases yet.

Test input values are examples; the exact data is in the test file.

---

## 1. Public website (module PUB)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-PUB-01 | Open the home page `/` | Page opens (200) | Opened | Pass | ExampleTest: the application returns a successful response |
| TC-PUB-02 | Open the home and portfolio pages when services have a live demo | The live demo websites are featured | Featured | Pass | ServicePageTest: the live websites are featured on the home and portfolio pages |
| TC-PUB-03 | A service with a demo URL | The demo link is shown | Shown | Pass | ServicePageTest: a service with a demo shows the demo link |
| TC-PUB-04 | A service the admin has hidden | It is not shown to visitors | Not shown | Pass | ServicePageTest: a hidden service is not shown |

## 2. Login, roles and access (module AUTH)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-AUTH-01 | Register a new customer with valid data | Account is created as a customer, customer is logged in and sent to `/customer` | As expected | Pass | AuthTest: a visitor can register as a customer and is logged in |
| TC-AUTH-02 | Register with a wrong or missing value (no name, bad email, bad phone, short password, password without a number, passwords that do not match) | Errors are shown, no account is created | Errors shown, nothing saved | Pass | AuthTest: the register form is checked |
| TC-AUTH-03 | Log in with a valid team member account | Sent to `/team` | Sent to `/team` | Pass | TeamManagementTest: admin can add a team member who can then log in |
| TC-AUTH-04 | Log in with a wrong password | Error on the email field, not logged in | Error shown, not logged in | Pass | AuthTest: a wrong password is refused |
| TC-AUTH-05 | Log in with a deactivated account | Login refused with an error | Refused | Pass | TeamManagementTest: a deactivated member cannot log in |
| TC-AUTH-06 | A member is deactivated while logged in, then opens a page | Logged out and sent to `/login` | Logged out | Pass | TeamManagementTest: a member who is deactivated while logged in is logged out |
| TC-AUTH-07 | A deactivated account is activated again | The member can log in again | Logged in | Pass | TeamManagementTest: admin can activate the account again |
| TC-AUTH-08 | A visitor who is not logged in opens any private page (every private route is tried) | Sent to `/login` (`/admin/login` for admin pages) | Sent to the login page on every route | Pass | RouteAccessTest: a visitor who is not logged in is sent to login on every private route |
| TC-AUTH-09 | A user opens a page of another role (every private route, every other role) | Sent to his or her own page or 404, never the page itself | Always 302 or 404 | Pass | RouteAccessTest: a user with the wrong role never gets into a page of another role |
| TC-AUTH-10 | A customer opens `/team` pages | Not allowed | Sent away | Pass | ProjectTaskTest: customers cannot open team pages |
| TC-AUTH-11 | Register with an email that is already used | Error, no second account | Error shown | Pass | AuthTest: an email that is already used is refused |
| TC-AUTH-12 | After registering, look at the saved password | It is saved hashed, not as typed | Hashed | Pass | AuthTest: the password is saved hashed |
| TC-AUTH-13 | Register and send an extra `role=admin` field | The account is still a customer | Customer | Pass | AuthTest: nobody can register as admin by adding a role field |
| TC-AUTH-14 | Log in as a customer, a team member and an admin | Each is sent to `/customer`, `/team`, `/admin` | As expected | Pass | AuthTest: each role is sent to its own start page after login |
| TC-AUTH-15 | Log in with an unknown email, and with a wrong password | The same message for both, so no one can find out which emails exist | Same message | Pass | AuthTest: an unknown email gets the same message as a wrong password |
| TC-AUTH-16 | Log in with empty email and password | Errors on both fields | Errors shown | Pass | AuthTest: the login form is checked |
| TC-AUTH-17 | A visitor opens a private page, then logs in | Sent back to the page that was wanted | As expected | Pass | AuthTest: after login the user goes back to the page he wanted |
| TC-AUTH-18 | A logged-in user opens `/login` or `/register` | Sent to his or her own start page | As expected | Pass | AuthTest: a logged in user who opens login or register goes to his own page |
| TC-AUTH-19 | The admin logs in on `/admin/login` | Sent to `/admin` | As expected | Pass | AuthTest: the admin can log in on the admin page |
| TC-AUTH-20 | A customer or a team member (correct password) uses `/admin/login` | Refused | Refused | Pass | AuthTest: a customer or member is refused on the admin login page |
| TC-AUTH-21 | Press Logout, then open a private page | Logged out, the private page asks for login | As expected | Pass | AuthTest: logout ends the session |
| TC-AUTH-22 | Open the Login, Admin Login, Register and Contact pages | All open | Opened | Pass | AuthTest: the login register and contact pages open |

## 3. Team management (module TEAM)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-TEAM-01 | Admin adds a team member with valid data | Member is saved and can log in | Saved, logged in | Pass | TeamManagementTest: admin can add a team member who can then log in |
| TC-TEAM-02 | Add form with empty or wrong values | Errors are shown, nothing saved | Errors shown | Pass | TeamManagementTest: the add form is checked |
| TC-TEAM-03 | A customer or a team member tries to manage the team | Not allowed | Sent away | Pass | TeamManagementTest: only the admin can manage the team |
| TC-TEAM-04 | Admin opens the Team page | All members are listed | Listed | Pass | TeamManagementTest: the team page lists the members |
| TC-TEAM-05 | Admin tries to deactivate a customer or the admin | Refused | Refused | Pass | TeamManagementTest: customers and the admin cannot be deactivated here |

## 4. Orders: customer side (module ORD)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-ORD-01 | Customer places an order (service + requirements of 20+ characters) | Order saved as Pending, no price yet | Saved as Pending | Pass | OrderWorkflowTest: customer can place an order |
| TC-ORD-02 | Order form with a missing service or too short requirements | Errors, nothing saved | Errors shown | Pass | OrderWorkflowTest: order form is checked |
| TC-ORD-03 | Order for a service the admin has hidden | Refused | Refused | Pass | OrderWorkflowTest: a hidden service cannot be ordered |
| TC-ORD-04 | A visitor who is not logged in places an order | Sent to `/login` | Sent to `/login` | Pass | OrderWorkflowTest: visitor must log in before placing an order |
| TC-ORD-05 | Admin or team member places an order | Not allowed (customers only) | Sent away | Pass | OrderWorkflowTest: only a customer can place an order |
| TC-ORD-06 | Customer opens My Orders | Only his or her own orders are listed | Only own orders | Pass | OrderWorkflowTest: customer sees only his or her own orders |

## 5. Order attachments (module ATT)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-ATT-01 | Attach a PDF, a Word file and a picture | All three are saved | Saved | Pass | AttachmentTest: customer can attach pdf, word and picture files |
| TC-ATT-02 | Place an order without files | Order is saved | Saved | Pass | AttachmentTest: an order without files still works |
| TC-ATT-03 | Attach a file of another type | Refused | Refused | Pass | AttachmentTest: other file types are refused |
| TC-ATT-04 | Attach a file over 10 MB | Refused | Refused | Pass | AttachmentTest: a file over 10 MB is refused |
| TC-ATT-05 | Attach more than 5 files | Refused | Refused | Pass | AttachmentTest: at most 5 files |
| TC-ATT-06 | The customer or the admin opens a file | File opens | Opened | Pass | AttachmentTest: the customer and the admin can open the file |
| TC-ATT-07 | A team member with a task on the order opens a file | File opens | Opened | Pass | AttachmentTest: a team member with a task on the order can open the file |
| TC-ATT-08 | Another customer or another member opens a file | 404 | 404 | Pass | AttachmentTest: nobody else can open the file |
| TC-ATT-09 | A visitor who is not logged in opens a file link | Sent to `/login` | Sent to `/login` | Pass | AttachmentTest: a visitor must log in to open a file |
| TC-ATT-10 | A cancelled order is deleted | Its files are deleted too | Deleted | Pass | AttachmentTest: deleting a cancelled order deletes its files |

## 6. Admin review of orders and the offer (module OFF)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-OFF-01 | Admin approves a Pending order with price and deadline | Order becomes Offered with the price and deadline | Offered | Pass | OrderWorkflowTest: admin can approve an order with price and deadline |
| TC-OFF-02 | Approve with price 0 or a deadline that is not in the future | Errors, order stays Pending | Errors shown | Pass | OrderWorkflowTest: approve needs a valid price and a future deadline |
| TC-OFF-03 | Admin rejects a Pending order with a reason | Order becomes Rejected, the customer sees the reason | Rejected | Pass | OrderWorkflowTest: admin can reject an order with a reason |
| TC-OFF-04 | Review an order that is not Pending | Refused | Refused | Pass | OrderWorkflowTest: only a pending order can be reviewed |
| TC-OFF-05 | A customer or a member reviews an order | Not allowed | Sent away | Pass | OrderWorkflowTest: only the admin can review orders |
| TC-OFF-06 | Admin filters orders by status | Only that status is listed | Filtered | Pass | OrderWorkflowTest: admin can filter orders by status |
| TC-OFF-07 | Customer accepts the offer | Order becomes Accepted | Accepted | Pass | OrderWorkflowTest: customer can accept the offer |
| TC-OFF-08 | Customer declines the offer | Order becomes Cancelled | Cancelled | Pass | OrderWorkflowTest: customer can decline the offer |
| TC-OFF-09 | Accept an order that is not Offered | Refused | Refused | Pass | OrderWorkflowTest: only an offered order can be accepted |
| TC-OFF-10 | Answer another customer's offer | 404 | 404 | Pass | OrderWorkflowTest: customer cannot answer someone else's offer |
| TC-OFF-11 | Admin deletes a Rejected or Cancelled order | Order is deleted | Deleted | Pass | OrderWorkflowTest: admin can delete a rejected or cancelled order |
| TC-OFF-12 | Delete an order in progress, or one with a paid payment | Refused, order is kept | Refused | Pass | OrderWorkflowTest: an order in progress cannot be deleted; an order with a paid payment is never deleted |

## 7. Payment: 30% advance and 70% final (module PAY)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-PAY-01 | Pay before the offer is accepted | Refused | Refused | Pass | OrderWorkflowTest: no payment before the offer is accepted |
| TC-PAY-02 | Customer starts the advance on an Accepted order | A Pending payment of 30% is saved and the gateway page opens | 30% payment, gateway opened | Pass | PaymentTest: advance payment is 30 percent and opens the gateway |
| TC-PAY-03 | The price is split | Advance 30%, final 70% | 30% and 70% | Pass | OrderWorkflowTest: advance is 30 percent and final is 70 percent |
| TC-PAY-04 | The gateway keys are not set in `.env` | A message, no payment page | Message shown | Pass | PaymentTest: no advance payment when the gateway is not set up |
| TC-PAY-05 | Pay the advance twice | Second payment refused | Refused | Pass | PaymentTest: advance cannot be paid twice |
| TC-PAY-06 | bKash confirms a valid advance | Payment Paid, order becomes Advance Paid | Advance Paid | Pass | PaymentTest: a completed advance payment moves the order to advance paid |
| TC-PAY-07 | bKash answers with a wrong amount | Payment is not accepted | Not accepted | Pass | PaymentVerificationTest: an advance with the wrong amount is not accepted |
| TC-PAY-08 | Execute gives no answer, but the money was taken | The system asks bKash (query) and confirms the payment | Confirmed | Pass | PaymentTest: when execute gives no answer the payment is confirmed by asking bkash |
| TC-PAY-09 | The same confirmation arrives twice | Counted once | Counted once | Pass | PaymentTest: the same payment is never confirmed twice |
| TC-PAY-10 | The customer fails or cancels on the bKash page | The payment is closed and no money is taken | Closed | Pass | PaymentTest: failure and cancel close the payment without taking money |
| TC-PAY-11 | bKash does not answer at all | The payment stays Pending; a second payment is refused until bKash answers | As expected | Pass | PaymentTest: an unconfirmed payment stays pending and is settled before paying again |
| TC-PAY-12 | An unconfirmed payment took no money | The customer can pay again | New payment opened | Pass | PaymentTest: after an unconfirmed payment that took no money the customer can pay again |
| TC-PAY-13 | Two payment pages are open and the customer pays on both | The money is taken only once | Taken once | Pass | PaymentFlowTest: paying on two open payment pages takes the money only once |
| TC-PAY-14 | Pay the 70% before the preview is approved | Refused | Refused | Pass | PaymentTest: final payment only after the preview is approved |
| TC-PAY-15 | Pay the 70% after approval | The amount is 70% | 70% | Pass | PaymentTest: final payment is 70 percent |
| TC-PAY-16 | The gateway confirms a valid final payment | Order becomes Fully Paid | Fully Paid | Pass | PaymentTest: a valid final payment moves the order to fully paid |
| TC-PAY-17 | Pay the 70% twice | Second payment refused | Refused | Pass | PaymentTest: final payment cannot be paid twice |
| TC-PAY-18 | Pay for another customer's order (advance or final) | 404 | 404 | Pass | OrderWorkflowTest: customer cannot pay for someone else's order; PaymentTest: customer cannot pay for someone else's final payment |
| TC-PAY-19 | Open the order page at each status | The final payment button shows only after the preview is approved | As expected | Pass | PaymentTest: the order page shows the final payment button only after preview approval |
| TC-PAY-20 | The gateway confirms a payment in another currency (USD) | Not accepted, payment Failed, order unchanged | Not accepted | Pass | PaymentVerificationTest: an answer in another currency is not accepted |
| TC-PAY-21 | The gateway confirms a payment that belongs to another transaction | Not accepted | Not accepted | Pass | PaymentVerificationTest: an answer for another transaction is not accepted |
| TC-PAY-22 | Someone types status=success in the callback address | Nothing is confirmed | Nothing confirmed | Pass | PaymentVerificationTest: typing status success in the address confirms nothing |
| TC-PAY-23 | The callback with a transaction we never made | Nothing changes | Nothing changed | Pass | PaymentVerificationTest: a callback for an unknown transaction changes nothing |
| TC-PAY-24 | The 70% payment is confirmed with the amount of the 30% | Not accepted, order stays Preview Approved | Not accepted | Pass | PaymentVerificationTest: a final payment with the wrong amount does not make the order fully paid |
| TC-PAY-25 | The gateway answers "6000.00", our database has 6000 | Counted as the same money, payment accepted | Accepted | Pass | PaymentVerificationTest: a valid answer is accepted when the amount has decimals |
| TC-PAY-26 | An advance comes back for an order that is no longer Accepted | No money is taken and the order does not change | Order unchanged | Pass | PaymentVerificationTest: no money is taken for an order that is not waiting for the payment |
| TC-PAY-27 | The browser comes back from bKash after the login has expired | The callback answers; no redirect to `/login` | Answered | Pass | PaymentVerificationTest: the payment callback needs no login |

## 8. Projects and tasks (module PRJ)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-PRJ-01 | Start a project before the advance is paid | Refused | Refused | Pass | ProjectTaskTest: a project cannot start before the advance is paid |
| TC-PRJ-02 | Start a project after the advance | Project is created with today's date | Created | Pass | ProjectTaskTest: admin can start the project after the advance |
| TC-PRJ-03 | Start a second project for the same order | Refused, one project per order | Refused | Pass | ProjectTaskTest: an order has only one project |
| TC-PRJ-04 | A customer or a member opens the project pages | Not allowed | Sent away | Pass | ProjectTaskTest: only the admin can open projects |
| TC-PRJ-05 | Admin adds a task for one team member | Task saved as To Do, 0% | Saved | Pass | ProjectTaskTest: admin adds a task for one team member |
| TC-PRJ-06 | Task for a deactivated user or with a past due date | Errors, nothing saved | Errors shown | Pass | ProjectTaskTest: a task must go to an active team member and not be due in the past |
| TC-PRJ-07 | Admin edits and re-assigns a task | Changes saved | Saved | Pass | ProjectTaskTest: admin can edit and reassign a task |
| TC-PRJ-08 | Admin deletes a task; deletes an Approved task | A normal task is deleted; an Approved one is refused | As expected | Pass | ProjectTaskTest: admin can delete a task but not an approved one |
| TC-PRJ-09 | Open the project page | Every task and its status are shown | Shown | Pass | ProjectTaskTest: the project page shows every task and its status |
| TC-PRJ-10 | A member opens My Tasks | Only his or her own tasks | Only own tasks | Pass | ProjectTaskTest: a team member sees only his or her own tasks |
| TC-PRJ-11 | A member sets the progress of his or her task | Saved | Saved | Pass | ProjectTaskTest: a team member updates the progress of his or her task |
| TC-PRJ-12 | Progress above 0 on a To Do task | Task becomes In Progress | In Progress | Pass | ProjectTaskTest: progress above zero means the work has started |
| TC-PRJ-13 | A member changes another member's task | 404 | 404 | Pass | ProjectTaskTest: a team member cannot change another member's task |
| TC-PRJ-14 | Progress below 0 or above 100 | Error | Error shown | Pass | ProjectTaskTest: the progress form is checked |
| TC-PRJ-15 | A member changes an Approved task | Refused | Refused | Pass | ProjectTaskTest: an approved task cannot be changed by the member |
| TC-PRJ-16 | Admin edits an Approved task | Refused, task unchanged | Refused | Pass | WorkflowRulesTest: an approved task cannot be edited by the admin |
| TC-PRJ-17 | Admin deletes a task that has submissions | The task and its submissions are deleted | Both deleted | Pass | WorkflowRulesTest: deleting a task deletes its submissions |
| TC-PRJ-18 | A member keeps working on a Correction Needed task (progress 60) | Saved, task In Progress, the correction note stays | As expected | Pass | WorkflowRulesTest: a member can keep working on a task that needs corrections |

## 9. Submission and internal review (module REV)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-REV-01 | Member submits a task with a note and a link | Submission saved (who, when), task becomes Submitted at 100% | As expected | Pass | TaskSubmissionTest: member can submit the task |
| TC-REV-02 | Submit with an empty note or a link that is not a web address | Errors, nothing saved | Errors shown | Pass | TaskSubmissionTest: the submit form is checked |
| TC-REV-03 | A member submits another member's task | 404 | 404 | Pass | TaskSubmissionTest: a member cannot submit another member's task |
| TC-REV-04 | Submit a task that is already Submitted | Refused | Refused | Pass | TaskSubmissionTest: a submitted task cannot be submitted again |
| TC-REV-05 | Member opens the task page | The submit form is shown | Shown | Pass | TaskSubmissionTest: the task page shows the submit form |
| TC-REV-06 | Admin approves a Submitted task | Task Approved; reviewer, time and result saved | As expected | Pass | TaskReviewTest: admin can approve a submitted task |
| TC-REV-07 | Admin sends a task back with a correction note | Task becomes Correction Needed, the member sees the note | As expected | Pass | TaskReviewTest: admin can send the task back with a correction note |
| TC-REV-08 | Correction note left empty | Error, task stays Submitted | Error shown | Pass | TaskReviewTest: the correction note is required |
| TC-REV-09 | The member fixes the work and submits again | Task is Submitted again, 2 submissions are kept | As expected | Pass | TaskReviewTest: the member can work again and submit after corrections |
| TC-REV-10 | Review a task that is not Submitted | Refused | Refused | Pass | TaskReviewTest: only a submitted task can be reviewed |
| TC-REV-11 | A member tries to review | Not allowed | Sent away | Pass | TaskReviewTest: only the admin can review |
| TC-REV-12 | Admin opens the project page | The submission (note and link) is shown with Approve and Request corrections | Shown | Pass | TaskReviewTest: the project page shows the submission to review |
| TC-REV-13 | A member submits an Approved task | Refused, no submission saved | Refused | Pass | WorkflowRulesTest: a member cannot submit an approved task |
| TC-REV-14 | A member submits again after corrections | The old correction note is cleared | Cleared | Pass | WorkflowRulesTest: a new submission clears the correction note |

## 10. Preview and customer revisions (module PRV)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-PRV-01 | Send the preview when every task is Approved | Order becomes Preview Sent with the link | Preview Sent | Pass | PreviewTest: admin can send the preview when every task is approved |
| TC-PRV-02 | Send the preview while a task is not Approved | Refused | Refused | Pass | PreviewTest: the preview cannot be sent while a task is not approved |
| TC-PRV-03 | Preview link is empty or not a web address | Error | Error shown | Pass | PreviewTest: the preview link must be a web address |
| TC-PRV-04 | Customer opens the preview page | Link, Approve and Request revisions are shown | Shown | Pass | PreviewTest: the customer sees the preview page |
| TC-PRV-05 | Customer approves and ticks the portfolio box | Order becomes Preview Approved, permission saved as yes | As expected | Pass | PreviewTest: the customer can approve and allow the portfolio |
| TC-PRV-06 | Customer approves without the box | Permission is no | As expected | Pass | PreviewTest: without the checkbox there is no portfolio permission |
| TC-PRV-07 | Customer asks for revisions with a comment | Revision saved as Open, order back to Advance Paid | As expected | Pass | PreviewTest: the customer can ask for revisions |
| TC-PRV-08 | Revision comment left empty | Error, order stays Preview Sent | Error shown | Pass | PreviewTest: the revision comment is required |
| TC-PRV-09 | Customer answers when no preview was sent | Refused | Refused | Pass | PreviewTest: the customer cannot answer when no preview was sent |
| TC-PRV-10 | Another customer opens or answers the preview | 404 | 404 | Pass | PreviewTest: another customer cannot open or answer the preview |
| TC-PRV-11 | Admin opens the revisions page | The comments are listed, open ones first | Listed | Pass | RevisionTest: the admin sees the revision comments |
| TC-PRV-12 | A customer opens the revisions page | Not allowed | Sent away | Pass | RevisionTest: the revisions page is for the admin only |
| TC-PRV-13 | Admin adds a correction task from a comment | Task created in the project, To Do, given to the member | Created | Pass | RevisionTest: admin can add a correction task and give it to a member |
| TC-PRV-14 | Correction task form left empty | Errors | Errors shown | Pass | RevisionTest: the correction task form is checked |
| TC-PRV-15 | Both review loops: internal corrections, then a customer revision | The new task blocks the next preview until approved; then the preview goes out and the revision becomes Resolved | As expected | Pass | RevisionTest: the new task blocks the next preview until it is approved |
| TC-PRV-16 | Send a preview while one is already out (Preview Sent) | Refused, the first link stays | Refused | Pass | WorkflowRulesTest: the preview cannot be sent twice in a row |
| TC-PRV-17 | Send a preview for a project with no tasks | Refused | Refused | Pass | WorkflowRulesTest: the preview cannot be sent for a project without tasks |
| TC-PRV-18 | The customer asks for revisions a second time, after the second preview | A new Open revision; the first stays Resolved; order back to Advance Paid | As expected | Pass | WorkflowRulesTest: a second round of revisions keeps the first one resolved |
| TC-PRV-19 | After approving the preview, the customer approves again or asks for revisions | Both refused, nothing saved | Refused | Pass | WorkflowRulesTest: the customer cannot answer a preview twice |


### Change requests: bug reports and change wishes with screenshots (module CHG)

| ID | Test case | Expected result | Actual result | Status | Checked by |
|---|---|---|---|---|---|
| TC-CHG-01 | Customer reports a bug with 2 screenshots | Request saved (Open), 2 pictures kept, order status unchanged | As expected | Pass | ChangeRequestTest: customer can report a bug with screenshots |
| TC-CHG-02 | Customer sends a request after delivery | Accepted, order stays Completed | As expected | Pass | ChangeRequestTest: it also works after delivery |
| TC-CHG-03 | Customer sends a request before the work started | Refused with a message | Refused | Pass | ChangeRequestTest: it is refused before the work has started |
| TC-CHG-04 | Missing type, short text, bad page address, a PDF or 6 screenshots | Errors, nothing saved | Errors shown | Pass | ChangeRequestTest: the form is checked |
| TC-CHG-05 | Another customer's order | 404 | 404 | Pass | ChangeRequestTest: a customer cannot use another customers order |
| TC-CHG-06 | Visitor or admin uses the customer form | Sent away, nothing saved | Sent away | Pass | ChangeRequestTest: only customers reach the form |
| TC-CHG-07 | Customer opens the order page | Form shown, request listed with its status | As expected | Pass | ChangeRequestTest: the order page shows the form... |
| TC-CHG-08 | Admin opens Revisions and uses the filter | Type, text, screenshot shown; filter works; unknown filter shows all | As expected | Pass | ChangeRequestTest: admin sees the request... |
| TC-CHG-09 | Admin gives a request to a team member | Task made and linked, request is Assigned | As expected | Pass | ChangeRequestTest: admin gives a request to a team member |
| TC-CHG-10 | Task for a customer or on a Resolved request | Refused | Refused | Pass | ChangeRequestTest: a task needs an active team member / no task can be added to a resolved request |
| TC-CHG-11 | Admin closes a request by hand | Resolved | Resolved | Pass | ChangeRequestTest: admin can close a request by hand |
| TC-CHG-12 | Customer or team member opens the revisions center | Not allowed | Sent away | Pass | ChangeRequestTest: customers and team members cannot use... |
| TC-CHG-13 | Team member opens the task | Customer's words and screenshot shown; may open the picture | As expected | Pass | ChangeRequestTest: the team member sees... |
| TC-CHG-14 | Another team member opens the screenshot | 404 | 404 | Pass | ChangeRequestTest: another team member cannot open the screenshot |
| TC-CHG-15 | Admin approves the last task of a request | Request becomes Resolved | As expected | Pass | ChangeRequestTest: the request is resolved when all its tasks are approved |
## 11. Delivery (module DEL)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-DEL-01 | Deliver after the 70% is paid | Order becomes Completed with the link | Completed | Pass | DeliveryTest: admin can deliver after the full payment |
| TC-DEL-02 | Deliver before the 70% is paid | Refused | Refused | Pass | DeliveryTest: delivery is refused before the final payment |
| TC-DEL-03 | Order says Fully Paid but no Paid final payment exists | Refused | Refused | Pass | DeliveryTest: delivery is refused when the order says fully paid but no payment is paid |
| TC-DEL-04 | Delivery link empty or not a web address | Error | Error shown | Pass | DeliveryTest: the delivery link is required and must be a web address |
| TC-DEL-05 | Admin opens the order page | The delivery form shows only after full payment | As expected | Pass | DeliveryTest: the delivery form shows only after the full payment |
| TC-DEL-06 | Customer opens the order page | The link shows only when the order is Completed | As expected | Pass | DeliveryTest: the customer sees the delivery link only after delivery |
| TC-DEL-07 | A customer or a member delivers | Not allowed | Sent away | Pass | DeliveryTest: only the admin can deliver |
| TC-DEL-08 | The admin delivers the same order a second time | Refused, the first link stays | Refused | Pass | WorkflowRulesTest: an order is delivered only once |
| TC-DEL-09 | Another customer opens a delivered order | 404, the delivery link is not shown | 404 | Pass | WorkflowRulesTest: another customer cannot see the delivery |

## 12. Dashboards, overview and history (module DSH)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-DSH-01 | Each order status | Maps to the right one of the 11 stages | Correct stage | Pass | CustomerDashboardTest: each status maps to the right stage |
| TC-DSH-02 | Advance Paid order: no project, task in progress, task submitted, all approved | Planning, Development, Internal review, Internal review | As expected | Pass | CustomerDashboardTest: the advance paid stage follows the tasks |
| TC-DSH-03 | The progress percent at different stages | Grows with the stage, 100% when Completed, 0% when Rejected | As expected | Pass | CustomerDashboardTest: the percent grows with the stage |
| TC-DSH-04 | Customer opens the dashboard | My projects shows the tracker and the payment status | Shown | Pass | CustomerDashboardTest: the dashboard shows my projects with the payment status |
| TC-DSH-05 | Completed or Rejected orders | Not listed under My projects | Not listed | Pass | CustomerDashboardTest: finished and closed orders are not in my projects |
| TC-DSH-06 | Another customer's order | Not shown | Not shown | Pass | CustomerDashboardTest: another customer's order is not shown |
| TC-DSH-07 | Admin opens Projects | Every project with its task statuses and team | Shown | Pass | AdminOverviewTest: the overview shows every project with its task statuses |
| TC-DSH-08 | Filter by order status, by team member, and both | Only matching projects; a message when none match | As expected | Pass | AdminOverviewTest: filter by order status; filter by team member; both filters work together |
| TC-DSH-09 | A wrong status or member in the address | Refused, all projects shown with a message | Refused | Pass | AdminOverviewTest: a wrong filter is refused |
| TC-DSH-10 | A member opens the overview | Not allowed | Sent away | Pass | AdminOverviewTest: only the admin sees the overview |
| TC-DSH-11 | Open an order and a project page | The activity history lists order, payments, project, submissions and reviews | Listed | Pass | AdminOverviewTest: the activity history lists what happened |

## 13. Portfolio (module POR)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-POR-01 | Add a Completed project whose customer gave permission | Saved with the picture | Saved | Pass | PortfolioTest: admin can add a project with permission |
| TC-POR-02 | Add a project without the customer's permission | Refused | Refused | Pass | PortfolioTest: a project without permission cannot be added |
| TC-POR-03 | Add a project that is not delivered yet | Refused | Refused | Pass | PortfolioTest: a project that is not delivered cannot be added |
| TC-POR-04 | Add the same project twice | Second refused | Refused | Pass | PortfolioTest: a project is added only once |
| TC-POR-05 | Empty form; a PDF instead of a picture | Errors | Errors shown | Pass | PortfolioTest: the form is checked |
| TC-POR-06 | A visitor opens `/portfolio` after adding | The project is shown | Shown | Pass | PortfolioTest: the added project shows on the public portfolio page |
| TC-POR-07 | Admin opens the Portfolio page | Only projects that may be added are offered | As expected | Pass | PortfolioTest: the admin page lists only projects that may be added |
| TC-POR-08 | A customer tries to add | Not allowed | Sent away | Pass | PortfolioTest: only the admin can add to the portfolio |

## 14. Error pages and the whole workflow (module SYS)

| ID | Test case (input) | Expected result | Actual result | Status | Automated test |
|----|-------------------|-----------------|---------------|--------|----------------|
| TC-SYS-01 | Open an address that does not exist | Our 404 page (not Laravel's) | Our 404 page | Pass | RouteAccessTest: an unknown address shows our 404 page |
| TC-SYS-02 | A customer opens another customer's order | The 404 page | 404 page | Pass | RouteAccessTest: another customer's order shows the 404 page |
| TC-SYS-03 | Error pages 404, 403, 419, 429, 500, 503 | Each has its own message and buttons | As expected | Pass | RouteAccessTest: every error page has its own message |
| TC-SYS-04 | The 404 page on a phone (375 px wide) | Readable, buttons fit | Readable | Pass (manual) | Checked in the browser |
| TC-SYS-05 | Admin menu with 6 links on a phone | The bottom menu fits | Fits | Pass (manual) | Checked in the browser |
| TC-SYS-06 | The whole workflow, order to portfolio | Every step works in order | Every step worked | Pass | FullWorkflowTest: the whole workflow from order to portfolio |
| TC-SYS-07 | Run the demo seeder twice | No error, nothing added twice | As expected | Pass | DemoDataTest (2 tests) |

---

## Gaps (honest list)

These still have no test. Day 42 closed the registration, login, logout and contact page gaps (`AuthTest`). Day 43 added the payment verification rules and the rules between the workflow steps (`PaymentVerificationTest`, `WorkflowRulesTest`).

1. No manual walk through every page in the browser yet (only the pages named as "Pass (manual)"). This is Day 44.
2. Security checks (XSS text in forms, SQL injection text, one user opening another user's data on every module) are planned for Day 45; only the "another user's order/file/preview gives 404" cases above are covered now.
3. Login is limited to 10 tries a minute (`throttle:10,1`), but no test checks it.
4. The AI assistant has no test cases because it is not built in the Blade version.
