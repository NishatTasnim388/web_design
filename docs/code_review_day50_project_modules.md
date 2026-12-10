# Code Review, Day 50: Project, Task, Submission and Revision Modules

Goal of the day: match the **design** (database design Day 9, class diagram) with the **code**, and check the Eloquent relationships.

Files read: models `Project`, `Task`, `TaskSubmission`, `RevisionRequest`; controllers `Admin\ProjectController`, `Admin\TaskController`, `Admin\TaskReviewController`,
`Admin\RevisionController`, `Admin\PreviewController`, `Team\TaskController`, `Customer\PreviewController`; requests `TaskRequest`, `SubmitTaskRequest`, `UpdateTaskProgressRequest`;
the four migrations; `docs/database_design_day9.md`, `docs/class_diagram_and_patterns.md`.

## 1. The relationships (all checked in both directions by `ProjectRelationshipsTest`)

| Design (ER / class diagram) | Eloquent code | Database |
|-----------------------------|---------------|----------|
| Order 1 - 0..1 Project | `Order::project()` hasOne, `Project::order()` belongsTo | `projects.order_id` **UNIQUE** |
| Project 1 - 1..* Task | `Project::tasks()` hasMany, `Task::project()` belongsTo | `tasks.project_id`, ON DELETE CASCADE |
| User 1 - 0..* Task | `User::assignedTasks()`, `Task::assignee()` | `tasks.assigned_to` -> users |
| Task 1 - 0..* Submission | `Task::submissions()` hasMany, `TaskSubmission::task()`; extra: `Task::latestSubmission()` (hasOne latestOfMany) | `task_submissions.task_id`, ON DELETE CASCADE |
| User 1 - 0..* Submission | `User::submissions()`, `TaskSubmission::submitter()` | `submitted_by` -> users |
| (Week 7) Admin reviews a submission | `TaskSubmission::reviewer()` | `reviewed_by` -> users, NULL until reviewed |
| Order 1 - 0..* RevisionRequest | `Order::revisionRequests()`, `RevisionRequest::order()` | `revision_requests.order_id` -> orders |

All the relationship names follow Laravel's naming, so `$task->assignee->name`, `$project->tasks`, `$order->project->tasks` read like the diagram.
`with([...])` is used on the list pages (`order.customer`, `tasks.assignee`, `order.project.tasks`) so a page does not run one query per row.

## 2. Design vs code, attribute by attribute

| Table | Design says | Code has | Result |
|-------|-------------|----------|--------|
| projects | id, order_id (unique), title, start_date | same | Match |
| tasks | project_id, assigned_to (a team member), title, description, due_date, status (5 values, default To Do), progress 0-100 default 0, correction_note | same columns; `assigned_to` must be an **active team member** (`TaskRequest`); progress 0-100 checked by `UpdateTaskProgressRequest`, set to 0 / 100 by the code | Match (the 0-100 rule is in the code, not a database CHECK) |
| task_submissions | task_id, submitted_by, note, work_link (valid URL), submitted_at | same, **plus** `reviewed_by`, `reviewed_at`, `review_result` (Week 7); `work_link` uses the `url` rule | Code is newer: **design doc updated** (section 9 of `database_design_day9.md`) |
| revision_requests | order_id, comments, status Open / Resolved (default Open) | same | Match |

Class diagram operations vs code (the diagram's methods are split between models and controllers, as MVC does it):

| Diagram | Where it is in the code |
|---------|-------------------------|
| `Project.createTask()` | `Admin\TaskController@store` (and `RevisionController@storeTask` for correction tasks) |
| `Project.isReadyForPreview()` | `Project::canSendPreview()` (every task Approved **and** the order is Advance Paid) and `allTasksApproved()` |
| `Task.assign()` | `Admin\TaskController@store` / `update` (`assigned_to`) |
| `Task.updateProgress()` | `Team\TaskController@updateProgress` |
| `Task.approve()` / `requestCorrection()` | `Admin\TaskReviewController@approve` / `requestCorrections` |
| `Submission.create()` | `Team\TaskController@submit` |
| `RevisionRequest.resolve()` | `Admin\PreviewController@send` (sending a new preview sets all Open revisions to Resolved) |

## 3. The task life (status changes)

| From | To | Who | Code |
|------|----|-----|------|
| (new) | To Do, 0% | Admin adds a task | `Admin\TaskController@store`; also `RevisionController@storeTask` |
| To Do / In Progress / Correction Needed | To Do or In Progress | Team member (own task) | `Team\TaskController@updateProgress` (progress above 0 turns To Do into In Progress) |
| To Do / In Progress / Correction Needed | Submitted, 100% | Team member | `Team\TaskController@submit` (saves a submission; clears the old correction note) |
| Submitted | Approved, 100% | Admin | `TaskReviewController@approve` |
| Submitted | Correction Needed (+ note) | Admin | `TaskReviewController@requestCorrections` |

Guards: a member can change only **own** tasks (`checkMine`, 404 otherwise) and only while `memberCanUpdate()` (not Submitted, not Approved).
The admin can review only a Submitted task that has a submission waiting (`waitingSubmission`). An Approved task cannot be edited or deleted.
Every submission keeps who reviewed it, when, and the result, so one task can show its whole history (submit, correction, submit again, approved).

## 4. The project and revision loop

1. The admin starts the project (`ProjectController@store`) only after the advance is paid, once per order.
2. Tasks are done and approved. When all are Approved the admin sends the preview: `Advance Paid -> Preview Sent`.
3. The customer asks for changes: an **Open** revision request is saved and the order goes back to `Advance Paid`.
4. The admin sees it on **Revisions**, adds correction tasks (`storeTask`), they are done and approved, and the admin sends a new preview:
   the Open revisions become **Resolved**.
5. Project progress is the average of the task progress (`Project::progress()`), rounded.

## 5. Proof

`tests/Feature/ProjectRelationshipsTest.php` (9 tests, 41 assertions):
- every relationship in both directions, including `latestSubmission` and the reviewer;
- one project per order (a second project for the same order is refused by the database);
- a task needs a real project and a real member (foreign keys);
- cascades: deleting a task deletes its submissions, deleting a project deletes its tasks and their submissions;
- defaults: a new task is To Do, 0%, no note; a new revision is Open;
- project progress (average, rounded) and the ready-for-preview rule, including "no tasks is not ready" and "wrong order status is not ready";
- `isOverdue()` (due today is not late, finished work is never late) and `memberCanUpdate()` for all five statuses.

It was checked by breaking the code on purpose (the "has at least one task" part of `allTasksApproved`): the test failed, and the file was restored.
The workflows themselves are tested by `ProjectTaskTest`, `TaskSubmissionTest`, `TaskReviewTest`, `RevisionTest`, `PreviewTest`, `FullWorkflowTest`.

## 6. What was added to the code (comments only)

Docblocks on every method that had none in the four models and the four controllers listed above (relations, casts, `statusColor`, all `ProjectController`,
`Admin\TaskController`, `TaskReviewController` and `Team\TaskController` actions). `docs/database_design_day9.md` got a new section 9, "Changes after this design".

## 7. Review notes

| # | Note | Severity | Action |
|---|------|----------|--------|
| T1 | `Admin\TaskController@store` has no check on the order's status, so a task can also be added to a project whose order is already Completed. It does no harm (nothing reads it after delivery) but it is odd. | Low | Open. Idea: allow it only for `Order::PROJECT_STATUSES`. |
| T2 | The admin can change the `assigned_to` of a **Submitted** task. The old submission still names the first member, and the new member sees a Submitted task he cannot change. | Low | Open. Idea: block the member change while a task is Submitted. |
| T3 | Statuses of revision requests (`'Open'`, `'Resolved'`) and the submission result (`'Approved'`) are plain strings in several files; tasks and orders have constants. | Info | Open. Idea: constants `RevisionRequest::OPEN` / `RESOLVED`. |
| T4 | `projects.order_id` and `revision_requests.order_id` have no cascade. This is safe because the admin's order delete refuses orders with a project and deletes the revisions itself in a transaction. | Info | None |
| T5 | The ER diagram and class diagram drawings (`.drawio`) were not redrawn; the Markdown design doc has the Week 7 change in section 9. | Info | Redraw if the report needs the new columns. |
