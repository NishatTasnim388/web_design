<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 37: the admin overview of all projects (filters by status and team member)
 * and the short activity history of an order.
 */
class AdminOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_overview_shows_every_project_with_its_task_statuses(): void
    {
        $member = $this->member('Arif Hossain');
        $this->makeProject('Shop Site', Order::ADVANCE_PAID, [[$member, Task::SUBMITTED], [$member, Task::APPROVED]]);

        $this->actingAs($this->admin())->get('/admin/projects')
            ->assertOk()
            ->assertSee('Shop Site')
            ->assertSee('Submitted: 1')
            ->assertSee('Approved: 1')
            ->assertSee('Arif Hossain');
    }

    public function test_filter_by_order_status(): void
    {
        $member = $this->member('Arif Hossain');
        $this->makeProject('Working Site', Order::ADVANCE_PAID, [[$member, Task::IN_PROGRESS]]);
        $this->makeProject('Preview Site', Order::PREVIEW_SENT, [[$member, Task::APPROVED]]);

        $this->actingAs($this->admin())->get('/admin/projects?status=Preview Sent')
            ->assertOk()
            ->assertSee('Preview Site')
            ->assertDontSee('Working Site');
    }

    public function test_filter_by_team_member(): void
    {
        $arif = $this->member('Arif Hossain');
        $sadia = $this->member('Sadia Islam');
        $this->makeProject('Arifs Site', Order::ADVANCE_PAID, [[$arif, Task::IN_PROGRESS]]);
        $this->makeProject('Sadias Site', Order::ADVANCE_PAID, [[$sadia, Task::IN_PROGRESS]]);

        $this->actingAs($this->admin())->get('/admin/projects?member='.$sadia->id)
            ->assertOk()
            ->assertSee('Sadias Site')
            ->assertDontSee('Arifs Site');
    }

    public function test_both_filters_work_together_and_an_empty_result_has_a_message(): void
    {
        $arif = $this->member('Arif Hossain');
        $this->makeProject('Arifs Site', Order::ADVANCE_PAID, [[$arif, Task::IN_PROGRESS]]);

        $this->actingAs($this->admin())->get('/admin/projects?status=Preview Sent&member='.$arif->id)
            ->assertOk()
            ->assertSee('No project matches these filters.');
    }

    public function test_a_wrong_filter_is_refused(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/projects?status=Nonsense')->assertRedirect('/admin/projects');
        $this->actingAs($admin)->get('/admin/projects?member=99999')->assertRedirect('/admin/projects');
    }

    public function test_only_the_admin_sees_the_overview(): void
    {
        $this->actingAs($this->member('Arif Hossain'))->get('/admin/projects')->assertRedirect('/team');
    }

    public function test_the_activity_history_lists_what_happened(): void
    {
        $arif = $this->member('Arif Hossain');
        $admin = $this->admin();
        $project = $this->makeProject('History Site', Order::ADVANCE_PAID, [[$arif, Task::APPROVED]]);
        $order = $project->order;

        Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_ADVANCE, 'amount' => 6000,
            'status' => Payment::PAID, 'transaction_id' => 'WDC-'.$order->id.'-A', 'paid_at' => now(),
        ]);
        $task = $project->tasks()->first();
        TaskSubmission::create([
            'task_id' => $task->id, 'submitted_by' => $arif->id, 'note' => 'Done it.',
            'work_link' => 'https://example.com/w', 'submitted_at' => now(),
            'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'review_result' => 'Approved',
        ]);

        $texts = $order->fresh()->activityHistory()->pluck('text')->implode(' | ');
        $this->assertStringContainsString('Order placed by', $texts);
        $this->assertStringContainsString('Advance payment of 6,000 BDT received', $texts);
        $this->assertStringContainsString('Project started', $texts);
        $this->assertStringContainsString('Arif Hossain submitted', $texts);
        $this->assertStringContainsString($admin->name.': "'.$task->title.'" approved', $texts);

        // The history shows on the order page and the project page
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertSee('Activity history')->assertSee('Project started');
        $this->actingAs($admin)->get('/admin/projects/'.$project->id)->assertSee('Activity history');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function member(string $name): User
    {
        return User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'name' => $name]);
    }

    /** A project with one task for every [member, status] pair. */
    private function makeProject(string $title, string $orderStatus, array $tasks): Project
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $orderStatus,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => $title, 'start_date' => now()->toDateString()]);

        foreach ($tasks as $number => [$member, $status]) {
            Task::create([
                'project_id' => $project->id,
                'assigned_to' => $member->id,
                'title' => 'Task '.($number + 1).' of '.$title,
                'description' => 'Something to do.',
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => $status,
                'progress' => 50,
            ]);
        }

        return $project;
    }
}
