# Change requests (bug reports and change wishes)

A customer can report a bug or ask for a design or content change on a project, with screenshots.
The admin gives it to a team member, who sees the customer's words and pictures on the task.

## The flow

1. **Customer.** Order page, box "Report a problem or ask for a change" (shown when the order is Advance Paid, Preview Sent, Preview Approved, Fully Paid or Completed).
   Fields: type (Bug, Design change, Content change, Other), description (min 10 characters), page address (optional, must start with http:// or https://), up to 5 screenshots (JPG, PNG, WEBP, 10 MB each).
   The order status does **not** change, so it also works after delivery.
2. **Admin.** Menu "Revisions" (the revisions center). Filter: All, Not assigned, Assigned, Resolved. Each request shows type, text, page, screenshots, the tasks made for it and who has them.
   "Give it to a team member" makes a task (title, description, due date, team member). "Mark as resolved" closes a request that needs no work.
3. **Team member.** The task page shows the box "Customer's ... report" with the text, the page and the screenshots.
4. **Closing.** When the admin approves the last task of a request, the request becomes **Resolved** by itself. The customer sees the state (Open, Assigned, Resolved) and the name of the team member on the order page.

The old "Request changes" button on the preview page still works the same (type "Preview feedback"); it also sends the order back to development.

## Code

| Part | File |
|---|---|
| Table columns | `database/migrations/2026_12_14_000001_add_change_request_columns.php` (`revision_requests.type`, `page_url`, `tasks.revision_request_id`, `order_attachments.revision_request_id`) |
| Model | `app/Models/RevisionRequest.php` (`statusLabel()`, `resolveIfAllTasksApproved()`) |
| Customer form check | `app/Http/Requests/Customer/StoreChangeRequestRequest.php` |
| Customer controller | `app/Http/Controllers/Web/Customer/ChangeRequestController.php` |
| Admin center | `app/Http/Controllers/Web/Admin/RevisionController.php`, `resources/views/admin/revisions/index.blade.php` |
| Team view | `resources/views/team/tasks/show.blade.php` |
| Screenshots | `resources/views/components/screenshots.blade.php`; files open through `AttachmentController` (same access rule as order files) |
| Tests | `tests/Feature/ChangeRequestTest.php` (18 tests) |

## Rules worth knowing

- Screenshots are saved like order files (private folder, random name) and are **not** listed as the order's own attachments (`attachments.revision_request_id` is empty for those).
- Only the customer's own order is accepted (404 otherwise). Only the admin sees the revisions center.
- A team member can open a screenshot only when they have a task on that order.
