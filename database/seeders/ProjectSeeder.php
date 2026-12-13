<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo projects and tasks (plan Week 6), so the admin's Projects page and the team members'
 * My Tasks page have something to show. Every order whose 30% advance is paid (also the delivered ones) gets a project
 * with three tasks for different team members. Week 7 adds a submission waiting for review,
 * reviewed submissions for the approved tasks, and one resolved revision request.
 *
 * Running it again is safe: updateOrCreate() finds the same project / task and updates it.
 */
class ProjectSeeder extends Seeder
{
    /** Normally empty (all orders). Set it to work on some statuses only, e.g. [Order::COMPLETED], so other projects are not reset. */
    public array $onlyStatuses = [];

    public function run(): void
    {
        // Team members by email (made by UserSeeder)
        $designer = User::where('email', 'sadia@webdesign.test')->first();
        $frontend = User::where('email', 'team@webdesign.test')->first();
        $backend = User::where('email', 'arif@webdesign.test')->first();
        if (! $designer || ! $frontend || ! $backend) {
            return; // UserSeeder has not run
        }

        $admin = User::where('email', 'admin@webdesign.test')->first();

        $orders = Order::with(['service', 'customer'])
            ->whereIn('status', $this->statuses())
            ->whereHas('payments', function ($query) {
                $query->where('type', Payment::TYPE_ADVANCE)->where('status', Payment::PAID);
            })
            ->get();

        foreach ($orders as $order) {
            $project = Project::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'title' => $order->service->name.' for '.$order->customer->name,
                    'start_date' => $order->updated_at->toDateString(),
                ]
            );

            // Just started: the work is going on. Later stages: all tasks are finished.
            $justStarted = $order->status == Order::ADVANCE_PAID;

            $tasks = [
                // [title, description, team member, days after the start, status, progress]
                ['Design the main pages', 'Make the design for the home, product and contact pages in Figma.', $designer, 5,
                    $justStarted ? Task::SUBMITTED : Task::APPROVED, 100],
                ['Build the pages', 'Turn the approved design into responsive pages.', $frontend, 12,
                    $justStarted ? Task::TO_DO : Task::APPROVED, $justStarted ? 0 : 100],
                ['Set up the admin panel and database', 'Products, orders and the admin login.', $backend, 15,
                    $justStarted ? Task::IN_PROGRESS : Task::APPROVED, $justStarted ? 25 : 100],
            ];

            foreach ($tasks as $task) {
                $saved = Task::updateOrCreate(
                    ['project_id' => $project->id, 'title' => $task[0]],
                    [
                        'description' => $task[1],
                        'assigned_to' => $task[2]->id,
                        'due_date' => $project->start_date->copy()->addDays($task[3])->toDateString(),
                        'status' => $task[4],
                        'progress' => $task[5],
                    ]
                );

                $this->saveSubmission($saved, $admin);
            }

            $this->saveRevision($order);
        }
    }

    // Helper methods

    /** The orders that get a project: work started, plus delivered orders (their tasks are all approved). */
    private function statuses(): array
    {
        if ($this->onlyStatuses) {
            return $this->onlyStatuses;
        }

        return array_merge(Order::PROJECT_STATUSES, [Order::COMPLETED]);
    }

    /**
     * A Submitted task has a submission waiting for review; an Approved task has a reviewed one
     * (plan Week 7), so the review screens and the History list have something to show.
     */
    private function saveSubmission(Task $task, ?User $admin): void
    {
        if (! in_array($task->status, [Task::SUBMITTED, Task::APPROVED])) {
            return;
        }

        $approved = $task->status == Task::APPROVED;

        TaskSubmission::updateOrCreate(
            ['task_id' => $task->id, 'work_link' => 'https://example.com/work/'.$task->id],
            [
                'submitted_by' => $task->assigned_to,
                'note' => 'The work is ready, please check it.',
                'submitted_at' => now()->subDays(2),
                'reviewed_by' => $approved && $admin ? $admin->id : null,
                'reviewed_at' => $approved ? now()->subDay() : null,
                'review_result' => $approved ? 'Approved' : null,
            ]
        );
    }

    /** An order with a preview sent has already had one revision, now resolved (the second preview is out). */
    private function saveRevision(Order $order): void
    {
        if ($order->status != Order::PREVIEW_SENT) {
            return;
        }

        RevisionRequest::updateOrCreate(
            ['order_id' => $order->id, 'comments' => 'Please make the logo bigger and the menu easier to read.'],
            ['status' => 'Resolved']
        );
    }
}
