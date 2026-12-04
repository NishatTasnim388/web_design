<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 28-30: projects, tasks and the team member's own tasks.
 *
 *   1. Project       only after the 30% advance, only one per order
 *   2. Tasks         the admin adds, edits, re-assigns and deletes tasks; each goes to one active member
 *   3. Team member   sees only his or her own tasks and updates their progress; never another member's
 */
class ProjectTaskTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // 1. Project
    // ---------------------------------------------------------------------

    public function test_a_project_cannot_start_before_the_advance_is_paid(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED, false);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/project')->assertSessionHas('error');

        $this->assertEquals(0, Project::count());
    }

    public function test_admin_can_start_the_project_after_the_advance(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID, true);

        $response = $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/project');

        $project = Project::first();
        $response->assertRedirect('/admin/projects/'.$project->id);
        $this->assertEquals($order->id, $project->order_id);
        $this->assertEquals(now()->toDateString(), $project->start_date->toDateString());
    }

    public function test_an_order_has_only_one_project(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID, true);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/project');
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/project')->assertSessionHas('error');

        $this->assertEquals(1, Project::count());
    }

    public function test_only_the_admin_can_open_projects(): void
    {
        $project = $this->makeProject();

        $this->actingAs($this->makeUser(User::ROLE_CUSTOMER))->get('/admin/projects/'.$project->id)->assertRedirect('/customer');
        $this->actingAs($this->makeUser(User::ROLE_TEAM_MEMBER))->get('/admin/projects')->assertRedirect('/team');
        $this->actingAs($this->admin())->get('/admin/projects/'.$project->id)->assertOk()->assertSee($project->title);
    }

    // ---------------------------------------------------------------------
    // 2. Tasks (admin)
    // ---------------------------------------------------------------------

    public function test_admin_adds_a_task_for_one_team_member(): void
    {
        $project = $this->makeProject();
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', [
            'title' => 'Design the home page',
            'description' => 'Hero, services and contact section.',
            'due_date' => now()->addDays(5)->toDateString(),
            'assigned_to' => $member->id,
        ])->assertRedirect('/admin/projects/'.$project->id);

        $task = Task::first();
        $this->assertEquals($member->id, $task->assigned_to);
        $this->assertEquals(Task::TO_DO, $task->status);
        $this->assertEquals(0, $task->progress);
    }

    public function test_a_task_must_go_to_an_active_team_member_and_not_be_due_in_the_past(): void
    {
        $project = $this->makeProject();
        $admin = $this->admin();
        $data = ['title' => 'Task', 'description' => 'Do it.', 'due_date' => now()->addDays(5)->toDateString()];

        // A customer, a deactivated member and nobody: all refused
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $inactive = $this->makeUser(User::ROLE_TEAM_MEMBER, ['status' => 'inactive']);
        foreach ([$customer->id, $inactive->id, ''] as $who) {
            $this->actingAs($admin)
                ->post('/admin/projects/'.$project->id.'/tasks', array_merge($data, ['assigned_to' => $who]))
                ->assertSessionHasErrors('assigned_to');
        }

        // A due date in the past
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);
        $this->actingAs($admin)
            ->post('/admin/projects/'.$project->id.'/tasks', array_merge($data, ['assigned_to' => $member->id, 'due_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('due_date');

        $this->assertEquals(0, Task::count());
    }

    public function test_admin_can_edit_and_reassign_a_task(): void
    {
        $task = $this->makeTask();
        $other = $this->makeUser(User::ROLE_TEAM_MEMBER);

        $this->actingAs($this->admin())->get('/admin/tasks/'.$task->id.'/edit')->assertOk()->assertSee($task->title);

        $this->actingAs($this->admin())->put('/admin/tasks/'.$task->id, [
            'title' => 'New title',
            'description' => 'New description.',
            'due_date' => now()->addDays(9)->toDateString(),
            'assigned_to' => $other->id,
        ])->assertRedirect('/admin/projects/'.$task->project_id);

        $task->refresh();
        $this->assertEquals('New title', $task->title);
        $this->assertEquals($other->id, $task->assigned_to);
    }

    public function test_admin_can_delete_a_task_but_not_an_approved_one(): void
    {
        $task = $this->makeTask();
        $approved = $this->makeTask(Task::APPROVED, 100);
        $admin = $this->admin();

        $this->actingAs($admin)->delete('/admin/tasks/'.$task->id);
        $this->actingAs($admin)->delete('/admin/tasks/'.$approved->id)->assertSessionHas('error');

        $this->assertNull(Task::find($task->id));
        $this->assertNotNull(Task::find($approved->id));
    }

    public function test_the_project_page_shows_every_task_and_its_status(): void
    {
        $task = $this->makeTask(Task::IN_PROGRESS, 40);

        $this->actingAs($this->admin())
            ->get('/admin/projects/'.$task->project_id)
            ->assertSee($task->title)
            ->assertSee($task->assignee->name)
            ->assertSee('In Progress')
            ->assertSee('40%');
    }

    // ---------------------------------------------------------------------
    // 3. Team member
    // ---------------------------------------------------------------------

    public function test_a_team_member_sees_only_his_or_her_own_tasks(): void
    {
        $mine = $this->makeTask();
        $mine->title = 'My own task';
        $mine->save();
        $others = $this->makeTask();
        $others->title = 'Someone elses task';
        $others->save();

        $this->actingAs($mine->assignee)
            ->get('/team')
            ->assertOk()
            ->assertSee('My own task')
            ->assertDontSee('Someone elses task');

        $this->actingAs($mine->assignee)->get('/team/tasks/'.$mine->id)->assertOk();
        $this->actingAs($mine->assignee)->get('/team/tasks/'.$others->id)->assertNotFound();
    }

    public function test_a_team_member_updates_the_progress_of_his_or_her_task(): void
    {
        $task = $this->makeTask();

        $this->actingAs($task->assignee)
            ->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::IN_PROGRESS, 'progress' => 60])
            ->assertSessionHas('success');

        $task->refresh();
        $this->assertEquals(Task::IN_PROGRESS, $task->status);
        $this->assertEquals(60, $task->progress);
    }

    public function test_progress_above_zero_means_the_work_has_started(): void
    {
        $task = $this->makeTask();

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::TO_DO, 'progress' => 20]);

        $this->assertEquals(Task::IN_PROGRESS, $task->fresh()->status);
    }

    public function test_a_team_member_cannot_change_another_members_task(): void
    {
        $task = $this->makeTask();
        $other = $this->makeUser(User::ROLE_TEAM_MEMBER);

        $this->actingAs($other)
            ->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::IN_PROGRESS, 'progress' => 90])
            ->assertNotFound();

        $this->assertEquals(0, $task->fresh()->progress);
    }

    public function test_the_progress_form_is_checked(): void
    {
        $task = $this->makeTask();

        // 150% and a status the member may not choose (Approved is the admin's decision)
        $this->actingAs($task->assignee)
            ->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::APPROVED, 'progress' => 150])
            ->assertSessionHasErrors(['status', 'progress']);

        $this->assertEquals(Task::TO_DO, $task->fresh()->status);
    }

    public function test_an_approved_task_cannot_be_changed_by_the_member(): void
    {
        $task = $this->makeTask(Task::APPROVED, 100);

        $this->actingAs($task->assignee)
            ->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::IN_PROGRESS, 'progress' => 10])
            ->assertSessionHas('error');

        $this->assertEquals(Task::APPROVED, $task->fresh()->status);
        $this->assertEquals(100, $task->fresh()->progress);
    }

    public function test_customers_cannot_open_team_pages(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->makeUser(User::ROLE_CUSTOMER))->get('/team/tasks/'.$task->id)->assertRedirect('/customer');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this test file)
    // ---------------------------------------------------------------------

    private function makeUser(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $extra));
    }

    private function admin(): User
    {
        return $this->makeUser(User::ROLE_ADMIN);
    }

    /** An order in the given status; $advancePaid adds a Paid 30% payment. */
    private function makeOrder(string $status, bool $advancePaid): Order
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => $this->makeUser(User::ROLE_CUSTOMER)->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);

        if ($advancePaid) {
            Payment::create([
                'order_id' => $order->id,
                'type' => Payment::TYPE_ADVANCE,
                'amount' => 6000,
                'status' => Payment::PAID,
                'transaction_id' => 'WDC-'.$order->id.'-'.uniqid(),
                'paid_at' => now(),
            ]);
        }

        return $order;
    }

    private function makeProject(): Project
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID, true);

        return Project::create(['order_id' => $order->id, 'title' => 'Business Website for a customer', 'start_date' => now()->toDateString()]);
    }

    /** A task in a new project, given to a new team member. */
    private function makeTask(string $status = Task::TO_DO, int $progress = 0): Task
    {
        return Task::create([
            'project_id' => $this->makeProject()->id,
            'assigned_to' => $this->makeUser(User::ROLE_TEAM_MEMBER)->id,
            'title' => 'Design the home page '.uniqid(),
            'description' => 'Hero, services and contact section.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'progress' => $progress,
        ]);
    }
}
