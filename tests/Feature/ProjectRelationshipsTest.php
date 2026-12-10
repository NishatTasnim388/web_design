<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 50: the project, task, submission and revision tables match the design.
 * Each Eloquent relationship is read in both directions, and the database rules of the design
 * (one project per order, delete cascades) are checked (docs/database_design_day9.md, section 7).
 */
class ProjectRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_relationship_works_in_both_directions(): void
    {
        [$order, $project, $task, $member, $admin] = $this->makeChain();
        $old = $this->submission($task, $member, ['submitted_at' => now()->subDay()]);
        $new = $this->submission($task, $member, [
            'submitted_at' => now(), 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'review_result' => 'Approved',
        ]);
        $revision = RevisionRequest::create(['order_id' => $order->id, 'comments' => 'Make the logo bigger please.']);

        // Order 1 - 0..1 Project
        $this->assertEquals($project->id, $order->project->id);
        $this->assertEquals($order->id, $project->order->id);
        // Project 1 - 1..* Task
        $this->assertEquals([$task->id], $project->tasks->pluck('id')->all());
        $this->assertEquals($project->id, $task->project->id);
        // User 1 - 0..* Task (assigned_to)
        $this->assertEquals($member->id, $task->assignee->id);
        $this->assertEquals([$task->id], $member->assignedTasks->pluck('id')->all());
        // Task 1 - 0..* Submission, and the newest one
        $this->assertCount(2, $task->submissions);
        $this->assertEquals($new->id, $task->latestSubmission->id);
        $this->assertEquals($task->id, $old->task->id);
        // User 1 - 0..* Submission (submitted_by) and the reviewer
        $this->assertEquals($member->id, $new->submitter->id);
        $this->assertEquals($admin->id, $new->reviewer->id);
        $this->assertCount(2, $member->submissions);
        $this->assertNull($old->reviewer);
        // Order 1 - 0..* RevisionRequest
        $this->assertEquals([$revision->id], $order->revisionRequests->pluck('id')->all());
        $this->assertEquals($order->id, $revision->order->id);
    }

    public function test_an_order_can_have_only_one_project(): void
    {
        [$order] = $this->makeChain();

        $this->expectException(QueryException::class);
        Project::create(['order_id' => $order->id, 'title' => 'Second', 'start_date' => now()->toDateString()]);
    }

    public function test_a_task_needs_a_real_project_and_a_real_member(): void
    {
        [, $project, , $member] = $this->makeChain();

        $this->expectException(QueryException::class);
        Task::create([
            'project_id' => $project->id, 'assigned_to' => 99999, 'title' => 'X', 'description' => 'X',
            'due_date' => now()->addDay()->toDateString(),
        ]);
    }

    public function test_deleting_a_task_deletes_its_submissions_and_deleting_a_project_deletes_its_tasks(): void
    {
        [, $project, $task, $member] = $this->makeChain();
        $this->submission($task, $member);

        $task->delete();
        $this->assertEquals(0, TaskSubmission::count());

        $other = $this->task($project, $member);
        $this->submission($other, $member);
        $project->delete();
        $this->assertEquals(0, Task::count());
        $this->assertEquals(0, TaskSubmission::count());
    }

    public function test_a_new_task_has_the_default_status_and_progress(): void
    {
        [, $project, , $member] = $this->makeChain();

        $fresh = Task::create([
            'project_id' => $project->id, 'assigned_to' => $member->id, 'title' => 'New',
            'description' => 'New task.', 'due_date' => now()->addDay()->toDateString(),
        ])->fresh();

        $this->assertEquals(Task::TO_DO, $fresh->status);
        $this->assertEquals(0, $fresh->progress);
        $this->assertNull($fresh->correction_note);
    }

    public function test_a_revision_request_starts_open(): void
    {
        [$order] = $this->makeChain();

        $revision = RevisionRequest::create(['order_id' => $order->id, 'comments' => 'Change the menu please.'])->fresh();

        $this->assertEquals('Open', $revision->status);
    }

    public function test_project_progress_and_the_ready_for_preview_rule(): void
    {
        [$order, $project, $task, $member] = $this->makeChain();
        $task->update(['status' => Task::APPROVED, 'progress' => 100]);
        $second = $this->task($project, $member, ['status' => Task::IN_PROGRESS, 'progress' => 25]);

        // Average of 100 and 25 = 62.5, rounded to 63
        $this->assertEquals(63, $project->progress());
        $this->assertFalse($project->allTasksApproved());
        $this->assertFalse($project->canSendPreview());

        $second->update(['status' => Task::APPROVED, 'progress' => 100]);
        $this->assertEquals(100, $project->progress());
        $this->assertTrue($project->allTasksApproved());
        $this->assertTrue($project->canSendPreview());

        // Right tasks but the wrong order status: no preview
        $order->update(['status' => Order::FULLY_PAID]);
        $this->assertFalse($project->fresh()->canSendPreview());
    }

    public function test_a_project_without_tasks_is_not_ready_and_has_zero_progress(): void
    {
        [$order] = $this->makeChain();
        $empty = Project::create([
            'order_id' => $this->order(User::factory()->create(['role' => User::ROLE_CUSTOMER]))->id,
            'title' => 'Empty', 'start_date' => now()->toDateString(),
        ]);

        $this->assertEquals(0, $empty->progress());
        $this->assertFalse($empty->allTasksApproved());
    }

    public function test_task_helpers_overdue_and_who_may_update(): void
    {
        [, $project, , $member] = $this->makeChain();

        $late = $this->task($project, $member, ['due_date' => now()->subDays(2)->toDateString()]);
        $today = $this->task($project, $member, ['due_date' => now()->toDateString()]);
        $doneLate = $this->task($project, $member, ['due_date' => now()->subDays(2)->toDateString(), 'status' => Task::APPROVED]);

        $this->assertTrue($late->isOverdue());
        $this->assertFalse($today->isOverdue());   // due today is not late yet
        $this->assertFalse($doneLate->isOverdue()); // finished work is never late

        // The member can work on these three statuses, and not on the two that wait or are done
        foreach ([Task::TO_DO, Task::IN_PROGRESS, Task::CORRECTION_NEEDED] as $status) {
            $this->assertTrue($this->task($project, $member, ['status' => $status])->memberCanUpdate(), $status);
        }
        foreach ([Task::SUBMITTED, Task::APPROVED] as $status) {
            $this->assertFalse($this->task($project, $member, ['status' => $status])->memberCanUpdate(), $status);
        }
    }

    // ---------------------------------------------------------------------

    /** [order, project, task, member, admin] */
    private function makeChain(): array
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = $this->order($customer);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);

        return [$order, $project, $this->task($project, $member), $member, $admin];
    }

    private function order(User $customer): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => $customer->id, 'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID, 'price' => 20000, 'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function task(Project $project, User $member, array $extra = []): Task
    {
        return Task::create(array_merge([
            'project_id' => $project->id, 'assigned_to' => $member->id, 'title' => 'Build the pages',
            'description' => 'Build the pages.', 'due_date' => now()->addDays(5)->toDateString(),
            'status' => Task::TO_DO, 'progress' => 0,
        ], $extra));
    }

    private function submission(Task $task, User $member, array $extra = []): TaskSubmission
    {
        return TaskSubmission::create(array_merge([
            'task_id' => $task->id, 'submitted_by' => $member->id, 'note' => 'Ready',
            'work_link' => 'https://example.com/w/'.uniqid(), 'submitted_at' => now(),
        ], $extra));
    }
}
