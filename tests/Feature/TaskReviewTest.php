<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 32: the admin reviews submitted work: approve it, or send it back with corrections.
 */
class TaskReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_a_submitted_task(): void
    {
        [$task, $submission] = $this->makeSubmittedTask();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/approve')->assertSessionHas('success');

        $this->assertEquals(Task::APPROVED, $task->fresh()->status);

        // Who reviewed, when, and the result are recorded
        $submission->refresh();
        $this->assertEquals($admin->id, $submission->reviewed_by);
        $this->assertNotNull($submission->reviewed_at);
        $this->assertEquals('Approved', $submission->review_result);
    }

    public function test_admin_can_send_the_task_back_with_a_correction_note(): void
    {
        [$task, $submission] = $this->makeSubmittedTask();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/corrections', [
            'correction_note' => 'The logo is too small.',
        ])->assertSessionHas('success');

        $task->refresh();
        $this->assertEquals(Task::CORRECTION_NEEDED, $task->status);
        $this->assertEquals('The logo is too small.', $task->correction_note);
        $this->assertEquals('Correction Needed', $submission->fresh()->review_result);
        $this->assertEquals($admin->id, $submission->fresh()->reviewed_by);
    }

    public function test_the_correction_note_is_required(): void
    {
        [$task] = $this->makeSubmittedTask();

        $this->actingAs($this->admin())->post('/admin/tasks/'.$task->id.'/corrections', [
            'correction_note' => '',
        ])->assertSessionHasErrors('correction_note');

        $this->assertEquals(Task::SUBMITTED, $task->fresh()->status);
    }

    public function test_the_member_can_work_again_and_submit_after_corrections(): void
    {
        [$task] = $this->makeSubmittedTask();
        $this->actingAs($this->admin())->post('/admin/tasks/'.$task->id.'/corrections', [
            'correction_note' => 'Make the logo bigger.',
        ]);

        // The member sees the note and submits again
        $this->actingAs($task->assignee)->get('/team/tasks/'.$task->id)->assertSee('Make the logo bigger.');
        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Logo is bigger now.',
            'work_link' => 'https://example.com/v2',
        ]);

        $this->assertEquals(Task::SUBMITTED, $task->fresh()->status);
        $this->assertEquals(2, $task->submissions()->count());
    }

    public function test_only_a_submitted_task_can_be_reviewed(): void
    {
        [$task] = $this->makeSubmittedTask(Task::IN_PROGRESS);

        $this->actingAs($this->admin())->post('/admin/tasks/'.$task->id.'/approve')->assertSessionHas('error');

        $this->assertEquals(Task::IN_PROGRESS, $task->fresh()->status);
    }

    public function test_only_the_admin_can_review(): void
    {
        [$task] = $this->makeSubmittedTask();

        $this->actingAs($task->assignee)->post('/admin/tasks/'.$task->id.'/approve')->assertRedirect('/team');

        $this->assertEquals(Task::SUBMITTED, $task->fresh()->status);
    }

    public function test_the_project_page_shows_the_submission_to_review(): void
    {
        [$task, $submission] = $this->makeSubmittedTask();

        $this->actingAs($this->admin())->get('/admin/projects/'.$task->project_id)
            ->assertOk()
            ->assertSee($submission->work_link)
            ->assertSee('Request corrections');
    }

    /** Found in manual testing (BUG-02): the note error showed under every task, not only the one sent. */
    public function test_the_correction_error_shows_only_under_the_task_that_was_sent(): void
    {
        [$task] = $this->makeSubmittedTask();
        $other = Task::create([
            'project_id' => $task->project_id,
            'assigned_to' => $task->assigned_to,
            'title' => 'Build the pages',
            'description' => 'Turn the design into pages.',
            'due_date' => now()->addDays(9)->toDateString(),
            'status' => Task::SUBMITTED,
            'progress' => 100,
        ]);
        TaskSubmission::create([
            'task_id' => $other->id, 'submitted_by' => $task->assigned_to,
            'note' => 'Ready', 'work_link' => 'https://example.com/other', 'submitted_at' => now(),
        ]);

        $page = '/admin/projects/'.$task->project_id;
        $this->actingAs($this->admin())->from($page)->post('/admin/tasks/'.$task->id.'/corrections', [
            'task_id' => $task->id, 'correction_note' => 'x',
        ])->assertRedirect($page);

        // Exactly one error message on the page (not one per submitted task)
        $html = $this->get($page)->assertOk()->getContent();
        $this->assertEquals(1, substr_count($html, 'at least 5 characters'));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** A task with one submission waiting for review. Returns [task, submission]. */
    private function makeSubmittedTask(string $status = Task::SUBMITTED): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $task = Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Design the home page',
            'description' => 'Hero, services and contact section.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'progress' => 100,
        ]);
        $submission = TaskSubmission::create([
            'task_id' => $task->id,
            'submitted_by' => $task->assigned_to,
            'note' => 'Done.',
            'work_link' => 'https://example.com/work-'.$task->id,
            'submitted_at' => now(),
        ]);

        return [$task, $submission];
    }
}
