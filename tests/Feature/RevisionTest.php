<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 34: the admin sees the customer's revision comments and makes correction tasks.
 * Both review loops are tested:
 *   loop 1 (internal)  task Submitted -> Correction Needed -> Submitted -> Approved
 *   loop 2 (customer)  Preview Sent -> revision -> correction task -> approved -> new preview
 */
class RevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_sees_the_revision_comments(): void
    {
        [$order] = $this->makeOrderWithRevision();

        $this->actingAs($this->admin())->get('/admin/revisions')
            ->assertOk()
            ->assertSee('Please make the header blue.')
            ->assertSee($order->customer->name)
            ->assertSee('Open');
    }

    public function test_the_revisions_page_is_for_the_admin_only(): void
    {
        $this->makeOrderWithRevision();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)->get('/admin/revisions')->assertRedirect('/customer');
    }

    public function test_admin_can_add_a_correction_task_and_give_it_to_a_member(): void
    {
        [$order, $revision] = $this->makeOrderWithRevision();
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($this->admin())->post('/admin/revisions/'.$revision->id.'/task', [
            'title' => 'Make the header blue',
            'description' => 'The customer wants a blue header.',
            'due_date' => now()->addDays(3)->toDateString(),
            'assigned_to' => $member->id,
        ])->assertSessionHas('success');

        $task = Task::where('title', 'Make the header blue')->first();
        $this->assertEquals($order->project->id, $task->project_id);
        $this->assertEquals($member->id, $task->assigned_to);
        $this->assertEquals(Task::TO_DO, $task->status);
        $this->assertEquals(0, $task->progress);
    }

    public function test_the_correction_task_form_is_checked(): void
    {
        [, $revision] = $this->makeOrderWithRevision();

        $this->actingAs($this->admin())->post('/admin/revisions/'.$revision->id.'/task', [
            'title' => '',
            'description' => '',
            'due_date' => '',
            'assigned_to' => '',
        ])->assertSessionHasErrors(['title', 'description', 'due_date', 'assigned_to']);
    }

    public function test_the_new_task_blocks_the_next_preview_until_it_is_approved(): void
    {
        [$order, $revision] = $this->makeOrderWithRevision();
        $admin = $this->admin();
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($admin)->post('/admin/revisions/'.$revision->id.'/task', [
            'title' => 'Make the header blue',
            'description' => 'Blue header.',
            'due_date' => now()->addDays(3)->toDateString(),
            'assigned_to' => $member->id,
        ]);
        $project = $order->project;

        // The new task is not approved yet, so no new preview
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/v2',
        ])->assertSessionHas('error');

        // Loop 1: the member submits, the admin sends it back once, then approves
        $task = Task::where('title', 'Make the header blue')->first();
        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'All done now.', 'work_link' => 'https://example.com/1']);
        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/corrections', ['correction_note' => 'A darker blue please.']);
        $this->assertEquals(Task::CORRECTION_NEEDED, $task->fresh()->status);

        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'Darker blue now.', 'work_link' => 'https://example.com/2']);
        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/approve');
        $this->assertEquals(Task::APPROVED, $task->fresh()->status);

        // Loop 2: now the second preview can go out, and the revision request is Resolved
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/v2',
        ])->assertSessionHas('success');

        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
        $this->assertEquals('Resolved', $revision->fresh()->status);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** An order that went back to development after a revision request. Returns [order, revision]. */
    private function makeOrderWithRevision(): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
            'preview_link' => 'https://preview.example.com/v1',
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Build the pages',
            'description' => 'All pages.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => Task::APPROVED,
            'progress' => 100,
        ]);
        $revision = RevisionRequest::create([
            'order_id' => $order->id,
            'comments' => 'Please make the header blue.',
            'status' => 'Open',
        ]);

        return [$order, $revision];
    }
}
