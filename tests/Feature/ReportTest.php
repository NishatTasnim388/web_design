<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The admin's reports page: the numbers must match the payments and orders. */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_numbers_are_correct(): void
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = Order::create([
            'customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A shop with twenty products.',
            'status' => Order::ADVANCE_PAID, 'price' => 20000, 'deadline' => now()->addDays(20)->toDateString(),
        ]);
        // 6,000 Paid this month; a Pending and a Failed payment must NOT be counted
        Payment::create(['order_id' => $order->id, 'type' => 'advance', 'amount' => 6000, 'status' => 'Paid', 'transaction_id' => 'A1', 'paid_at' => now()]);
        Payment::create(['order_id' => $order->id, 'type' => 'final', 'amount' => 14000, 'status' => 'Pending', 'transaction_id' => 'A2']);
        Payment::create(['order_id' => $order->id, 'type' => 'final', 'amount' => 14000, 'status' => 'Failed', 'transaction_id' => 'A3']);
        // an old payment: in the total, not in this month
        Payment::create(['order_id' => $order->id, 'type' => 'advance', 'amount' => 1000, 'status' => 'Paid', 'transaction_id' => 'A4', 'paid_at' => now()->subMonths(2)]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->get('/admin/reports')->assertOk();

        $response->assertViewHas('totalIncome', 7000);
        $response->assertViewHas('thisMonthIncome', 6000);
        $response->assertViewHas('outstanding', 13000); // 20,000 price - 7,000 paid
        $response->assertSee('Online Shop');
        $this->assertEquals(1, $response->viewData('months')[now()->format('Y-m')]['orders']);
    }

    public function test_the_page_works_with_no_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('No orders yet.');
    }

    public function test_only_the_admin_can_open_it(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->get('/admin/reports')->assertRedirect('/admin/login');
        $this->actingAs($customer)->get('/admin/reports')->assertRedirect();
        $this->actingAs($member)->get('/admin/reports')->assertRedirect();
    }
}
