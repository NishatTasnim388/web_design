<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo projects and tasks (plan Week 6), so the admin's Projects page and the team members'
 * My Tasks page have something to show. Every order whose 30% advance is paid gets a project
 * with three tasks for different team members.
 *
 * Running it again is safe: updateOrCreate() finds the same project / task and updates it.
 */
class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // Team members by email (made by UserSeeder)
        $designer = User::where('email', 'sadia@webdesign.test')->first();
        $frontend = User::where('email', 'team@webdesign.test')->first();
        $backend = User::where('email', 'arif@webdesign.test')->first();
        if (! $designer || ! $frontend || ! $backend) {
            return; // UserSeeder has not run
        }

        $orders = Order::with(['service', 'customer'])
            ->whereIn('status', Order::PROJECT_STATUSES)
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
                    $justStarted ? Task::IN_PROGRESS : Task::APPROVED, $justStarted ? 60 : 100],
                ['Build the pages', 'Turn the approved design into responsive pages.', $frontend, 12,
                    $justStarted ? Task::TO_DO : Task::APPROVED, $justStarted ? 0 : 100],
                ['Set up the admin panel and database', 'Products, orders and the admin login.', $backend, 15,
                    $justStarted ? Task::IN_PROGRESS : Task::APPROVED, $justStarted ? 25 : 100],
            ];

            foreach ($tasks as $task) {
                Task::updateOrCreate(
                    ['project_id' => $project->id, 'title' => $task[0]],
                    [
                        'description' => $task[1],
                        'assigned_to' => $task[2]->id,
                        'due_date' => $project->start_date->copy()->addDays($task[3])->toDateString(),
                        'status' => $task[4],
                        'progress' => $task[5],
                    ]
                );
            }
        }
    }
}
