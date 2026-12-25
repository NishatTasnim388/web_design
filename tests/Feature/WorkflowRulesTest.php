<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 43: the rules between the steps of the workflow that the other test files do not cover:
 * tasks (approved work is locked, corrections), the revision loop (second round, no answer twice)
 * and delivery (only once, only the right customer).
 */
class WorkflowRulesTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // 1. Tasks
    // ---------------------------------------------------------------------

    public function test_an_approved_task_cannot_be_edited_by_the_admin(): void
    {
        [, , $task] = $this->makeWork(Order::ADVANCE_PAID, Task::APPROVED);

        $this->actingAs($this->admin())->put('/admin/tasks/'.$task->id, [
            'title' => 'Changed',
            'description' => 'Changed.',
            'due_date' => now()->addDays(9)->toDateString(),
            'assigned_to' => $task->assigned_to,
        ])->assertSessionHas('error');

        $this->assertEquals('Design the home page', $task->fresh()->title);
    }

    public function test_deleting_a_task_deletes_its_submissions(): void
    {
        [, , $task] = $this->makeWork(Order::ADVANCE_PAID, Task::SUBMITTED);
        $this->submission($task);

        $this->actingAs($this->admin())->delete('/admin/tasks/'.$task->id)->assertSessionHas('success');

        $this->assertEquals(0, Task::count());
        $this->assertEquals(0, TaskSubmission::count());
    }

    public function test_a_member_cannot_submit_an_approved_task(): void
    {
        [, , $task] = $this->makeWork(Order::ADVANCE_PAID, Task::APPROVED);

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Once more.',
            'work_link' => 'https://example.com/again',
        ])->assertSessionHas('error');

        $this->assertEquals(0, $task->submissions()->count());
    }

    public function test_a_member_can_keep_working_on_a_task_that_needs_corrections(): void
    {
        [, , $task] = $this->makeWork(Order::ADVANCE_PAID, Task::CORRECTION_NEEDED);
        $task->correction_note = 'Fix the footer.';
        $task->progress = 100;
        $task->save();

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/progress', ['status' => 'In Progress', 'progress' => 60])
            ->assertSessionHas('success');

        $task->refresh();
        $this->assertEquals(Task::IN_PROGRESS, $task->status);
        $this->assertEquals(60, $task->progress);
        $this->assertEquals('Fix the footer.', $task->correction_note); // the note stays until the next submission
    }

    public function test_a_new_submission_clears_the_correction_note(): void
    {
        [, , $task] = $this->makeWork(Order::ADVANCE_PAID, Task::CORRECTION_NEEDED);
        $task->correction_note = 'Fix the footer.';
        $task->save();

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Footer fixed.',
            'work_link' => 'https://example.com/v2',
        ]);

        $this->assertNull($task->fresh()->correction_note);
    }

    // ---------------------------------------------------------------------
    // 2. Preview and revision loop
    // ---------------------------------------------------------------------

    public function test_the_preview_cannot_be_sent_twice_in_a_row(): void
    {
        [$order, $project] = $this->makeWork(Order::PREVIEW_SENT, Task::APPROVED);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/other',
        ])->assertSessionHas('error');

        $this->assertEquals('https://preview.example.com/first', $order->fresh()->preview_link);
    }

    public function test_the_preview_cannot_be_sent_for_a_project_without_tasks(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Empty', 'start_date' => now()->toDateString()]);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/x',
        ])->assertSessionHas('error');

        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_a_second_round_of_revisions_keeps_the_first_one_resolved(): void
    {
        [$order, $project] = $this->makeWork(Order::PREVIEW_SENT, Task::APPROVED);
        $customer = $order->customer;
        $admin = $this->admin();

        // Round 1: the customer asks, the work is done, the second preview goes out
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Make the logo bigger.']);
        $this->actingAs($admin)->post('/admin/revisions/'.RevisionRequest::first()->id.'/task', [
            'title' => 'Bigger logo', 'description' => 'Make the logo bigger.',
            'due_date' => now()->addDays(3)->toDateString(), 'assigned_to' => $project->tasks()->first()->assigned_to,
        ]);
        $fix = Task::where('title', 'Bigger logo')->first();
        $this->actingAs($fix->assignee)->post('/team/tasks/'.$fix->id.'/submit', ['note' => 'Logo is bigger.', 'work_link' => 'https://example.com/logo']);
        $this->actingAs($admin)->post('/admin/tasks/'.$fix->id.'/approve');
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://preview.example.com/second']);

        // Round 2: the customer asks again
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Now change the colours.']);

        $this->assertEquals(2, RevisionRequest::count());
        $this->assertEquals('Resolved', RevisionRequest::where('comments', 'Make the logo bigger.')->first()->status);
        $this->assertEquals('Open', RevisionRequest::where('comments', 'Now change the colours.')->first()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_the_customer_cannot_answer_a_preview_twice(): void
    {
        [$order] = $this->makeWork(Order::PREVIEW_SENT, Task::APPROVED);
        $customer = $order->customer;

        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/approve-preview');
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);

        // After the approval, neither a second approval nor a revision request is accepted
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/approve-preview')->assertSessionHas('error');
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Changed my mind, please change it.'])
            ->assertSessionHas('error');

        $this->assertEquals(0, RevisionRequest::count());
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 3. Delivery
    // ---------------------------------------------------------------------

    public function test_an_order_is_delivered_only_once(): void
    {
        $order = $this->makeOrder(Order::FULLY_PAID);
        Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_FINAL, 'amount' => 14000,
            'status' => Payment::PAID, 'transaction_id' => 'WDC-'.$order->id.'-F', 'paid_at' => now(),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'https://example.com/first'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'https://example.com/second'])
            ->assertSessionHas('error');

        $this->assertEquals('https://example.com/first', $order->fresh()->delivery_link);
    }

    public function test_another_customer_cannot_see_the_delivery(): void
    {
        $order = $this->makeOrder(Order::COMPLETED);
        $order->delivery_link = 'https://example.com/private-delivery';
        $order->save();
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($other)->get('/customer/orders/'.$order->id)->assertNotFound();
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function makeOrder(string $status): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
            'preview_link' => $status == Order::PREVIEW_SENT ? 'https://preview.example.com/first' : null,
        ]);
    }

    /** An order with a project and one task in the given status. Returns [order, project, task]. */
    private function makeWork(string $orderStatus, string $taskStatus): array
    {
        $order = $this->makeOrder($orderStatus);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $task = Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Design the home page',
            'description' => 'Hero, services and contact section.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $taskStatus,
            'progress' => $taskStatus == Task::APPROVED ? 100 : 50,
        ]);

        return [$order, $project, $task];
    }

    private function submission(Task $task): TaskSubmission
    {
        return TaskSubmission::create([
            'task_id' => $task->id,
            'submitted_by' => $task->assigned_to,
            'note' => 'Done.',
            'work_link' => 'https://example.com/work',
            'submitted_at' => now(),
        ]);
    }
}
