<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 53: the numbers on the three dashboards are the same as the numbers in the database,
 * and the public portfolio shows only projects whose customer gave permission.
 * The path of the data is written in docs/code_review_day53_dashboards_and_portfolio.md.
 */
class DashboardNumbersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_cards_count_only_my_orders(): void
    {
        $me = $this->user(User::ROLE_CUSTOMER);
        $other = $this->user(User::ROLE_CUSTOMER);

        foreach ([Order::PENDING, Order::OFFERED, Order::ACCEPTED, Order::ADVANCE_PAID, Order::PREVIEW_SENT,
                  Order::PREVIEW_APPROVED, Order::FULLY_PAID, Order::COMPLETED, Order::REJECTED, Order::CANCELLED] as $status) {
            $this->order($me, $status);
        }
        $this->order($other, Order::OFFERED); // must not be counted for me

        $stats = $this->actingAs($me)->get('/customer')->assertOk()->viewData('stats');

        $this->assertEquals(10, $stats['total']);
        // Waiting for me: Offered, Accepted, Preview Sent, Preview Approved
        $this->assertEquals(4, $stats['action']);
        // Work going on: Advance Paid, Preview Sent, Preview Approved, Fully Paid
        $this->assertEquals(4, $stats['progress']);
        $this->assertEquals(1, $stats['completed']);
    }

    public function test_the_customer_active_list_holds_the_orders_on_the_way_in_newest_first_order(): void
    {
        $me = $this->user(User::ROLE_CUSTOMER);
        $first = $this->order($me, Order::OFFERED);
        $second = $this->order($me, Order::ADVANCE_PAID);
        $this->order($me, Order::COMPLETED);
        $this->order($me, Order::REJECTED);

        $active = $this->actingAs($me)->get('/customer')->viewData('activeOrders');

        $this->assertEquals([$second->id, $first->id], $active->pluck('id')->all());
    }

    public function test_the_admin_cards_count_the_company_and_add_up_only_paid_money(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        foreach ([Order::PENDING, Order::PENDING, Order::ADVANCE_PAID, Order::PREVIEW_SENT, Order::FULLY_PAID,
                  Order::COMPLETED, Order::COMPLETED, Order::REJECTED] as $status) {
            $order = $this->order($customer, $status);
        }
        $this->payment($order, Payment::TYPE_ADVANCE, 6000, Payment::PAID);
        $this->payment($order, Payment::TYPE_FINAL, 14000, Payment::PAID);
        $this->payment($order, Payment::TYPE_FINAL, 99999, Payment::PENDING); // not received
        $this->payment($order, Payment::TYPE_FINAL, 77777, Payment::FAILED);  // not received

        $stats = $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin')->assertOk()->viewData('stats');

        $this->assertEquals(2, $stats['pending']);
        $this->assertEquals(3, $stats['progress']);   // Advance Paid, Preview Sent, Fully Paid
        $this->assertEquals(2, $stats['completed']);
        $this->assertEquals(20000, $stats['received']);
    }

    public function test_the_admin_latest_orders_are_the_six_newest(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $ids = [];
        for ($i = 0; $i < 8; $i++) {
            $ids[] = $this->order($customer, Order::PENDING)->id;
        }

        $latest = $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin')->viewData('latestOrders');

        $this->assertEquals(array_reverse(array_slice($ids, 2)), $latest->pluck('id')->all());
    }

    public function test_the_team_cards_count_only_my_tasks(): void
    {
        $me = $this->user(User::ROLE_TEAM_MEMBER);
        $other = $this->user(User::ROLE_TEAM_MEMBER);
        $project = Project::create(['order_id' => $this->order($this->user(User::ROLE_CUSTOMER), Order::ADVANCE_PAID)->id, 'title' => 'P', 'start_date' => now()->toDateString()]);

        $this->task($project, $me, Task::TO_DO);
        $this->task($project, $me, Task::IN_PROGRESS);
        $this->task($project, $me, Task::IN_PROGRESS, now()->subDays(3)->toDateString()); // late
        $this->task($project, $me, Task::SUBMITTED);
        $this->task($project, $me, Task::APPROVED, now()->subDays(3)->toDateString());   // done: not late
        $this->task($project, $other, Task::IN_PROGRESS);                                 // not mine

        $stats = $this->actingAs($me)->get('/team')->assertOk()->viewData('stats');

        $this->assertEquals(4, $stats['open']);        // everything but Approved
        $this->assertEquals(2, $stats['in_progress']);
        $this->assertEquals(1, $stats['late']);
        $this->assertEquals(1, $stats['approved']);
    }

    // ---------------------------------------------------------------------
    // Portfolio permission rule (business rule 8.3)
    // ---------------------------------------------------------------------

    public function test_the_public_portfolio_shows_only_completed_projects_with_permission(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $shown = $this->portfolioOrder($customer, Order::COMPLETED, true, 'Shown Bakery Site');
        $this->portfolioOrder($customer, Order::COMPLETED, false, 'Hidden No Permission');
        $this->portfolioOrder($customer, Order::FULLY_PAID, true, 'Hidden Not Delivered');

        foreach (['/portfolio', '/'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Shown Bakery Site')
                ->assertDontSee('Hidden No Permission')
                ->assertDontSee('Hidden Not Delivered');
        }
        $this->assertNotNull($shown);
    }

    public function test_permission_is_given_only_when_the_customer_approves_the_preview(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);

        // Approve with the box ticked
        $yes = $this->order($customer, Order::PREVIEW_SENT);
        $this->actingAs($customer)->post('/customer/orders/'.$yes->id.'/approve-preview', ['portfolio_permission' => 1]);
        $this->assertTrue($yes->fresh()->portfolio_permission);

        // Approve with the box not ticked
        $no = $this->order($customer, Order::PREVIEW_SENT);
        $this->actingAs($customer)->post('/customer/orders/'.$no->id.'/approve-preview');
        $this->assertFalse($no->fresh()->portfolio_permission);

        // The customer cannot give or take it back at another time (the order is no longer Preview Sent)
        $this->actingAs($customer)->post('/customer/orders/'.$no->id.'/approve-preview', ['portfolio_permission' => 1]);
        $this->assertFalse($no->fresh()->portfolio_permission);
    }

    // ---------------------------------------------------------------------

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $extra));
    }

    private function order(User $customer, string $status, array $extra = []): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create(array_merge([
            'customer_id' => $customer->id, 'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.', 'status' => $status,
        ], $extra));
    }

    private function payment(Order $order, string $type, float $amount, string $status): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'type' => $type, 'amount' => $amount, 'status' => $status,
            'transaction_id' => 'T-'.uniqid(), 'paid_at' => $status == Payment::PAID ? now() : null,
        ]);
    }

    private function task(Project $project, User $member, string $status, ?string $due = null): Task
    {
        return Task::create([
            'project_id' => $project->id, 'assigned_to' => $member->id, 'title' => 'Task '.uniqid(),
            'description' => 'Do it.', 'due_date' => $due ?? now()->addDays(5)->toDateString(),
            'status' => $status, 'progress' => $status == Task::APPROVED ? 100 : 0,
        ]);
    }

    private function portfolioOrder(User $customer, string $status, bool $permission, string $title): PortfolioItem
    {
        $order = $this->order($customer, $status, ['portfolio_permission' => $permission]);

        return PortfolioItem::create([
            'order_id' => $order->id, 'title' => $title, 'description' => 'A website.',
            'image' => 'portfolio-uploads/none.jpg', 'published_at' => now(),
        ]);
    }
}
