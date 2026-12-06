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
 * Day 36: the customer's dashboard shows the stage tracker, the progress and the payment status.
 */
class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_status_maps_to_the_right_stage(): void
    {
        $expected = [
            Order::PENDING => 2, Order::OFFERED => 3, Order::ACCEPTED => 4,
            Order::PREVIEW_SENT => 8, Order::PREVIEW_APPROVED => 9, Order::FULLY_PAID => 10,
            Order::COMPLETED => 12, Order::REJECTED => 0, Order::CANCELLED => 0,
        ];

        foreach ($expected as $status => $stage) {
            $order = $this->makeOrder(User::factory()->create(['role' => User::ROLE_CUSTOMER]), $status);
            $this->assertEquals($stage, $order->workflowStage(), 'status '.$status);
        }
    }

    public function test_the_advance_paid_stage_follows_the_tasks(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $order = $this->makeOrder($customer, Order::ADVANCE_PAID);

        // No project yet: planning
        $this->assertEquals(5, $order->workflowStage());

        // A project with a task being worked on: development
        $project = Project::create(['order_id' => $order->id, 'title' => 'P', 'start_date' => now()->toDateString()]);
        $task = $this->makeTask($project, Task::IN_PROGRESS);
        $this->assertEquals(6, $order->fresh()->workflowStage());

        // A task waiting for the admin: internal review
        $task->status = Task::SUBMITTED;
        $task->save();
        $this->assertEquals(7, $order->fresh()->workflowStage());

        // Every task approved: still internal review (the admin sends the preview next)
        $task->status = Task::APPROVED;
        $task->save();
        $this->assertEquals(7, $order->fresh()->workflowStage());
    }

    public function test_the_percent_grows_with_the_stage(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->assertEquals(9, $this->makeOrder($customer, Order::PENDING)->workflowPercent());
        $this->assertEquals(73, $this->makeOrder($customer, Order::PREVIEW_APPROVED)->workflowPercent()); // 8 of 11 stages done
        $this->assertEquals(100, $this->makeOrder($customer, Order::COMPLETED)->workflowPercent());
        $this->assertEquals(0, $this->makeOrder($customer, Order::REJECTED)->workflowPercent());
    }

    public function test_the_dashboard_shows_my_projects_with_the_payment_status(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->makeOrder($customer, Order::PREVIEW_APPROVED);
        Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_ADVANCE, 'amount' => 6000,
            'status' => Payment::PAID, 'transaction_id' => 'WDC-'.$order->id.'-A', 'paid_at' => now(),
        ]);

        $this->actingAs($customer)->get('/customer')
            ->assertOk()
            ->assertSee('My projects')
            ->assertSee('Final payment')          // a stage name from the tracker
            ->assertSee('30% advance: Paid')
            ->assertSee('70% final: Not paid');
    }

    public function test_finished_and_closed_orders_are_not_in_my_projects(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->makeOrder($customer, Order::COMPLETED);
        $this->makeOrder($customer, Order::REJECTED);

        $this->actingAs($customer)->get('/customer')->assertOk()->assertDontSee('My projects');
    }

    public function test_another_customers_order_is_not_shown(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->makeOrder($other, Order::ACCEPTED);

        $this->actingAs($customer)->get('/customer')->assertOk()->assertDontSee('My projects');
    }

    private function makeOrder(User $customer, string $status): Order
    {
        $service = Service::firstOrCreate(
            ['name' => 'Business Website'],
            ['description' => 'A company website.', 'is_active' => true]
        );

        return Order::create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function makeTask(Project $project, string $status): Task
    {
        return Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Task '.uniqid(),
            'description' => 'Something to do.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'progress' => 0,
        ]);
    }
}
