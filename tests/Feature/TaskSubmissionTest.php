<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 31: a team member hands in a task (a short note and a link to the work).
 */
class TaskSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_submit_the_task(): void
    {
        $task = $this->makeTask(Task::IN_PROGRESS, 60);

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Home page is ready.',
            'work_link' => 'https://drive.google.com/home-page',
        ])->assertRedirect('/team/tasks/'.$task->id);

        $task->refresh();
        $this->assertEquals(Task::SUBMITTED, $task->status);
        $this->assertEquals(100, $task->progress);

        $submission = $task->submissions()->first();
        $this->assertEquals($task->assigned_to, $submission->submitted_by);
        $this->assertEquals('https://drive.google.com/home-page', $submission->work_link);
        $this->assertNull($submission->review_result);
    }

    public function test_the_submit_form_is_checked(): void
    {
        $task = $this->makeTask();

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => '',
            'work_link' => 'not a link',
        ])->assertSessionHasErrors(['note', 'work_link']);

        $this->assertEquals(0, $task->submissions()->count());
    }

    public function test_a_member_cannot_submit_another_members_task(): void
    {
        $task = $this->makeTask();
        $other = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($other)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Done.',
            'work_link' => 'https://example.com/work',
        ])->assertNotFound();

        $this->assertEquals(0, $task->submissions()->count());
    }

    public function test_a_submitted_task_cannot_be_submitted_again(): void
    {
        $task = $this->makeTask(Task::SUBMITTED, 100);

        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Again.',
            'work_link' => 'https://example.com/work',
        ])->assertSessionHas('error');

        $this->assertEquals(0, $task->submissions()->count());
    }

    public function test_the_task_page_shows_the_submit_form(): void
    {
        $task = $this->makeTask();

        $this->actingAs($task->assignee)->get('/team/tasks/'.$task->id)
            ->assertOk()
            ->assertSee('Submit for review');
    }

    private function makeTask(string $status = Task::TO_DO, int $progress = 0): Task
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

        return Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Design the home page',
            'description' => 'Hero, services and contact section.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'progress' => $progress,
        ]);
    }
}
