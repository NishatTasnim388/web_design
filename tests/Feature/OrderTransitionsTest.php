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
 * Day 48: the order state machine, tested as a table.
 *
 * Ten actions are tried on an order in every one of the ten statuses (100 tries).
 * An action must change the status only from its one allowed status; from any other status
 * the status must stay exactly as it was. The table here is the same as the one in
 * docs/code_review_day48_order_module.md.
 */
class OrderTransitionsTest extends TestCase
{
    use RefreshDatabase;

    /** action => [allowed from status, status after]. */
    private const ALLOWED = [
        'admin approves (sends the offer)' => [Order::PENDING, Order::OFFERED],
        'admin rejects' => [Order::PENDING, Order::REJECTED],
        'customer accepts the offer' => [Order::OFFERED, Order::ACCEPTED],
        'customer declines the offer' => [Order::OFFERED, Order::CANCELLED],
        'advance 30% is paid' => [Order::ACCEPTED, Order::ADVANCE_PAID],
        'admin sends the preview' => [Order::ADVANCE_PAID, Order::PREVIEW_SENT],
        'customer approves the preview' => [Order::PREVIEW_SENT, Order::PREVIEW_APPROVED],
        'customer asks for revisions' => [Order::PREVIEW_SENT, Order::ADVANCE_PAID],
        'final 70% is paid' => [Order::PREVIEW_APPROVED, Order::FULLY_PAID],
        'admin delivers' => [Order::FULLY_PAID, Order::COMPLETED],
    ];

    public function test_every_action_works_only_from_its_own_status(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);

        $checked = 0;
        foreach (self::ALLOWED as $action => [$from, $to]) {
            foreach (Order::STATUSES as $status) {
                $order = $this->makeOrder($customer, $service, $status);

                $this->run_action($action, $order, $admin, $customer);

                $expected = ($status === $from) ? $to : $status;
                $this->assertEquals(
                    $expected,
                    $order->fresh()->status,
                    "Action \"$action\" on an order that is \"$status\" should give \"$expected\"."
                );
                $checked++;
            }
        }

        $this->assertEquals(100, $checked);
    }

    // ---------------------------------------------------------------------

    private function run_action(string $action, Order $order, User $admin, User $customer): void
    {
        $id = $order->id;

        switch ($action) {
            case 'admin approves (sends the offer)':
                $this->actingAs($admin)->post("/admin/orders/$id/approve", [
                    'price' => 20000, 'deadline' => now()->addDays(20)->toDateString(),
                ]);
                break;
            case 'admin rejects':
                $this->actingAs($admin)->post("/admin/orders/$id/reject", ['rejection_reason' => 'We cannot do this one.']);
                break;
            case 'customer accepts the offer':
                $this->actingAs($customer)->post("/customer/orders/$id/accept");
                break;
            case 'customer declines the offer':
                $this->actingAs($customer)->post("/customer/orders/$id/decline");
                break;
            case 'advance 30% is paid':
                $this->pendingPayment($order, Payment::TYPE_ADVANCE)->markAsPaid(['status' => 'VALID']);
                break;
            case 'admin sends the preview':
                $this->actingAs($admin)->post('/admin/projects/'.$order->project->id.'/send-preview', ['preview_link' => 'https://example.com/p']);
                break;
            case 'customer approves the preview':
                $this->actingAs($customer)->post("/customer/orders/$id/approve-preview");
                break;
            case 'customer asks for revisions':
                $this->actingAs($customer)->post("/customer/orders/$id/request-revision", ['comments' => 'Please change the colours of the menu.']);
                break;
            case 'final 70% is paid':
                $this->pendingPayment($order, Payment::TYPE_FINAL)->markAsPaid(['status' => 'VALID']);
                break;
            case 'admin delivers':
                $this->actingAs($admin)->post("/admin/orders/$id/deliver", ['delivery_link' => 'https://example.com/final']);
                break;
        }
    }

    /**
     * An order in the given status, with a project whose tasks are all approved
     * and a paid 70% payment, so that only the STATUS can stop an action.
     */
    private function makeOrder(User $customer, Service $service, string $status): Order
    {
        $order = Order::create([
            'customer_id' => $customer->id, 'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages and a contact form.',
            'status' => $status, 'price' => 20000, 'deadline' => now()->addDays(20)->toDateString(),
        ]);

        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Build', 'description' => 'Build the pages.', 'due_date' => now()->addDays(5)->toDateString(),
            'status' => Task::APPROVED, 'progress' => 100,
        ]);
        Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_FINAL, 'amount' => 14000,
            'status' => Payment::PAID, 'transaction_id' => 'PAID-'.$order->id, 'paid_at' => now(),
        ]);

        return $order->load('project');
    }

    private function pendingPayment(Order $order, string $type): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'type' => $type, 'amount' => $type === Payment::TYPE_ADVANCE ? 6000 : 14000,
            'status' => Payment::PENDING, 'transaction_id' => strtoupper($type).'-'.$order->id,
        ]);
    }
}
