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
 * Day 33: the admin sends the preview; the customer approves it or asks for revisions.
 */
class PreviewTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // 1. Admin sends the preview
    // ---------------------------------------------------------------------

    public function test_admin_can_send_the_preview_when_every_task_is_approved(): void
    {
        [$order, $project] = $this->makeProject(Order::ADVANCE_PAID, [Task::APPROVED, Task::APPROVED]);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/site',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(Order::PREVIEW_SENT, $order->status);
        $this->assertEquals('https://preview.example.com/site', $order->preview_link);
    }

    public function test_the_preview_cannot_be_sent_while_a_task_is_not_approved(): void
    {
        [$order, $project] = $this->makeProject(Order::ADVANCE_PAID, [Task::APPROVED, Task::SUBMITTED]);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'https://preview.example.com/site',
        ])->assertSessionHas('error');

        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_the_preview_link_must_be_a_web_address(): void
    {
        [$order, $project] = $this->makeProject(Order::ADVANCE_PAID, [Task::APPROVED]);

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/send-preview', [
            'preview_link' => 'hello',
        ])->assertSessionHasErrors('preview_link');

        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 2. Customer decides
    // ---------------------------------------------------------------------

    public function test_the_customer_sees_the_preview_page(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id.'/preview')
            ->assertOk()
            ->assertSee('https://preview.example.com/site')
            ->assertSee('Approve the preview')
            ->assertSee('Request revisions');
    }

    public function test_the_customer_can_approve_and_allow_the_portfolio(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/approve-preview', [
            'portfolio_permission' => '1',
        ])->assertRedirect('/customer/orders/'.$order->id);

        $order->refresh();
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->status);
        $this->assertTrue($order->portfolio_permission);
    }

    public function test_without_the_checkbox_there_is_no_portfolio_permission(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/approve-preview');

        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);
        $this->assertFalse($order->fresh()->portfolio_permission);
    }

    public function test_the_customer_can_ask_for_revisions(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/request-revision', [
            'comments' => 'Please make the header blue.',
        ])->assertSessionHas('success');

        // The work goes back to development and the comment is saved
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
        $revision = $order->revisionRequests()->first();
        $this->assertEquals('Please make the header blue.', $revision->comments);
        $this->assertEquals('Open', $revision->status);
    }

    public function test_the_revision_comment_is_required(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/request-revision', [
            'comments' => '',
        ])->assertSessionHasErrors('comments');

        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
    }

    public function test_the_customer_cannot_answer_when_no_preview_was_sent(): void
    {
        [$order] = $this->makeProject(Order::ADVANCE_PAID, [Task::IN_PROGRESS]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/approve-preview')
            ->assertSessionHas('error');

        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_another_customer_cannot_open_or_answer_the_preview(): void
    {
        [$order] = $this->makeProject(Order::PREVIEW_SENT, [Task::APPROVED]);
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($other)->get('/customer/orders/'.$order->id.'/preview')->assertNotFound();
        $this->actingAs($other)->post('/customer/orders/'.$order->id.'/approve-preview')->assertNotFound();

        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** An order with a project and one task for each status in the list. Returns [order, project]. */
    private function makeProject(string $orderStatus, array $taskStatuses): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $orderStatus,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
            'preview_link' => $orderStatus == Order::PREVIEW_SENT ? 'https://preview.example.com/site' : null,
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        foreach ($taskStatuses as $number => $status) {
            Task::create([
                'project_id' => $project->id,
                'assigned_to' => $member->id,
                'title' => 'Task '.($number + 1),
                'description' => 'Something to do.',
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => $status,
                'progress' => $status == Task::APPROVED ? 100 : 50,
            ]);
        }

        return [$order, $project];
    }
}
