<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The admin adds work to a task (also a finished one) and the team member gets a notification. */
class TaskNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_work_to_an_approved_task_opens_it_and_notifies_the_member(): void
    {
        [$task, $member, $admin] = $this->task(Task::APPROVED);

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/add-work', ['note' => 'Add a gallery page too.'])
            ->assertSessionHas('success');

        $task->refresh();
        $this->assertEquals(Task::IN_PROGRESS, $task->status);
        $this->assertTrue($task->has_news);

        $this->actingAs($member)->get('/team')->assertSee('1 new notification')->assertSee('NEW');
        $this->actingAs($member)->get('/team/tasks/'.$task->id)->assertSee('Add a gallery page too.')->assertSee('NEW');
        // Opened once: read, but the text stays
        $this->assertFalse($task->fresh()->has_news);
        $this->actingAs($member)->get('/team/tasks/'.$task->id)->assertSee('Add a gallery page too.')->assertDontSee('>NEW<', false);
        $this->actingAs($member)->get('/team')->assertSee('0 new notification');
    }

    public function test_a_file_alone_is_enough_and_waiting_work_goes_back(): void
    {
        Storage::fake('local');
        [$task, $member, $admin] = $this->task(Task::SUBMITTED);
        $submission = TaskSubmission::create(['task_id' => $task->id, 'submitted_by' => $member->id, 'note' => 'Done.', 'work_link' => 'https://example.com/w', 'submitted_at' => now()]);

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/add-work', ['attachments' => [UploadedFile::fake()->create('brief.pdf', 20, 'application/pdf')]])
            ->assertSessionHas('success');

        $this->assertEquals(1, $task->attachments()->count());
        $this->assertEquals(Task::IN_PROGRESS, $task->fresh()->status);
        $this->assertEquals(Task::CORRECTION_NEEDED, $submission->fresh()->review_result);
    }

    public function test_empty_form_is_refused_and_only_the_admin_can_send_it(): void
    {
        [$task, $member, $admin] = $this->task(Task::APPROVED);

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/add-work', [])->assertSessionHasErrors('note', null, 'work'.$task->id);
        $this->actingAs($member)->post('/admin/tasks/'.$task->id.'/add-work', ['note' => 'Hack'])->assertRedirect();

        $this->assertEquals(Task::APPROVED, $task->fresh()->status);
        $this->assertFalse($task->fresh()->has_news);
    }

    public function test_editing_a_task_tells_what_changed_and_saving_without_change_tells_nothing(): void
    {
        [$task, $member, $admin] = $this->task(Task::IN_PROGRESS);
        $data = ['title' => $task->title, 'description' => $task->description, 'due_date' => $task->due_date->format('Y-m-d'), 'assigned_to' => $member->id];

        $this->actingAs($admin)->put('/admin/tasks/'.$task->id, $data)->assertSessionHas('success');
        $this->assertFalse($task->fresh()->has_news);

        $this->actingAs($admin)->put('/admin/tasks/'.$task->id, array_merge($data, ['description' => 'Now with a blog.']));
        $this->assertTrue($task->fresh()->has_news);
        $this->assertStringContainsString('description', $task->fresh()->news_text);
    }

    private function task(string $status): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id, 'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.', 'status' => Order::ADVANCE_PAID,
            'price' => 20000, 'deadline' => now()->addDays(30)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $task = Task::create([
            'project_id' => $project->id, 'assigned_to' => $member->id, 'title' => 'Design', 'description' => 'Design it.',
            'due_date' => now()->addDays(7)->toDateString(), 'status' => $status, 'progress' => 100,
        ]);

        return [$task, $member, User::factory()->create(['role' => User::ROLE_ADMIN])];
    }
}
