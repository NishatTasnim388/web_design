<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The admin gets a draft list of tasks, edits it and adds the ticked ones. */
class TaskDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_draft_comes_from_the_service_list_and_saves_nothing(): void
    {
        config(['services.gemini.key' => null]);
        [$admin, , $project] = $this->project("Logo page | Make the logo page.");

        $this->actingAs($admin)->get('/admin/projects/'.$project->id.'/suggest-tasks')->assertOk()->assertSee('Logo page')->assertSee('Make the logo page.');
        $this->assertEquals(0, Task::count());
    }

    public function test_with_a_key_the_ai_writes_the_draft_and_a_bad_answer_falls_back(): void
    {
        config(['services.gemini.key' => 'test-key']);
        [$admin, , $project] = $this->project("Template task | From the list.");
        Http::fakeSequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => '[{"title":"AI gallery","description":"Build a gallery."}]']]]]]])
            ->push('broken', 500);

        $this->actingAs($admin)->get('/admin/projects/'.$project->id.'/suggest-tasks')->assertSee('AI gallery');
        $this->actingAs($admin)->get('/admin/projects/'.$project->id.'/suggest-tasks')->assertSee('Template task');
    }

    public function test_only_the_ticked_tasks_are_added_and_the_member_is_told(): void
    {
        [$admin, $member, $project] = $this->project(null);
        $row = ['title' => 'Home', 'description' => 'Build it.', 'due_date' => now()->addDays(3)->format('Y-m-d'), 'assigned_to' => $member->id];

        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/suggest-tasks', ['tasks' => [$row + ['selected' => 1], array_merge($row, ['title' => 'Not wanted'])]])
            ->assertSessionHas('success');

        $this->assertEquals(['Home'], Task::pluck('title')->all());
        $this->assertTrue(Task::first()->has_news);
    }

    public function test_only_the_admin_can_use_it_and_a_past_date_is_refused(): void
    {
        [$admin, $member, $project] = $this->project(null);
        $row = ['selected' => 1, 'title' => 'Home', 'description' => 'x', 'due_date' => now()->subDay()->format('Y-m-d'), 'assigned_to' => $member->id];

        $this->actingAs($member)->get('/admin/projects/'.$project->id.'/suggest-tasks')->assertDontSee('Add selected tasks');
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/suggest-tasks', ['tasks' => [$row]])->assertSessionHasErrors();
        $this->assertEquals(0, Task::count());
    }

    public function test_a_saved_draft_can_be_opened_edited_and_the_unticked_rows_stay(): void
    {
        config(['services.gemini.key' => null]);
        [$admin, $member, $project] = $this->project(null);
        $url = '/admin/projects/'.$project->id.'/suggest-tasks';
        $row = ['title' => 'Home', 'description' => 'Build it.', 'due_date' => now()->addDays(3)->format('Y-m-d'), 'assigned_to' => $member->id];

        $this->actingAs($admin)->post($url, ['action' => 'save', 'tasks' => [$row, array_merge($row, ['title' => 'My gallery idea'])]])->assertSessionHas('success');
        $this->assertEquals(0, Task::count());
        $this->actingAs($admin)->get($url)->assertSee('My gallery idea')->assertSee('saved draft');
        $this->actingAs($admin)->get('/admin/projects/'.$project->id)->assertSee('Open draft list');

        $this->actingAs($admin)->post($url, ['action' => 'add', 'tasks' => [$row + ['selected' => 1], array_merge($row, ['title' => 'My gallery idea'])]]);
        $this->assertEquals(1, Task::count());
        $this->assertStringContainsString('My gallery idea', $project->fresh()->task_draft);
        $this->assertStringNotContainsString('"Home"', $project->fresh()->task_draft);
    }

    private function project(?string $template): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true, 'task_template' => $template]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id, 'service_id' => $service->id,
            'requirements' => 'A company website with a gallery.', 'status' => Order::ADVANCE_PAID, 'price' => 20000, 'deadline' => now()->addDays(20)->toDateString(),
        ]);

        return [
            User::factory()->create(['role' => User::ROLE_ADMIN]),
            User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]),
            Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]),
        ];
    }
}
