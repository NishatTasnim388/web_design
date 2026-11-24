<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 20: feature tests for the order workflow (Week 4).
 *
 *   1. Place Order      a customer places an order -> Pending
 *   2. Admin Review     the admin approves (price + deadline) -> Offered, or rejects -> Rejected
 *   3. Offer Answer     the customer accepts -> Accepted, or declines -> Cancelled
 *   4. Business rules   no payment before the offer is accepted; nobody can touch another person's order
 *
 * Run them with:  php artisan test
 * RefreshDatabase gives every test a fresh, empty test database (SQLite in memory, see phpunit.xml).
 */
class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // 1. Place Order
    // ---------------------------------------------------------------------

    public function test_customer_can_place_an_order(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $service = $this->makeService();

        $response = $this->actingAs($customer)->post('/customer/orders', [
            'service_id' => $service->id,
            'requirements' => 'I need a five page company website with a contact form.',
            'reference_links' => 'https://example.com',
            'budget_idea' => '20000 BDT',
        ]);

        $order = Order::first();
        $response->assertRedirect('/customer/orders/'.$order->id);
        $response->assertSessionHas('success');

        // Every new order starts as Pending, belongs to the logged-in customer and has no price yet.
        $this->assertEquals(Order::PENDING, $order->status);
        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertNull($order->price);
        $this->assertNull($order->deadline);
    }

    public function test_order_form_is_checked(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        // No service and a too short description.
        $response = $this->actingAs($customer)->post('/customer/orders', [
            'requirements' => 'Too short',
        ]);

        $response->assertSessionHasErrors(['service_id', 'requirements']);
        $this->assertEquals(0, Order::count());
    }

    public function test_a_hidden_service_cannot_be_ordered(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $hiddenService = $this->makeService(false);

        $response = $this->actingAs($customer)->post('/customer/orders', [
            'service_id' => $hiddenService->id,
            'requirements' => 'I need a five page company website with a contact form.',
        ]);

        $response->assertSessionHasErrors('service_id');
        $this->assertEquals(0, Order::count());
    }

    public function test_visitor_must_log_in_before_placing_an_order(): void
    {
        $service = $this->makeService();

        $response = $this->post('/customer/orders', [
            'service_id' => $service->id,
            'requirements' => 'I need a five page company website with a contact form.',
        ]);

        $response->assertRedirect('/login');
        $this->assertEquals(0, Order::count());
    }

    public function test_only_a_customer_can_place_an_order(): void
    {
        $service = $this->makeService();
        $data = [
            'service_id' => $service->id,
            'requirements' => 'I need a five page company website with a contact form.',
        ];

        // An admin and a team member are sent to their own start page.
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->post('/customer/orders', $data)->assertRedirect('/admin');
        $this->actingAs($this->makeUser(User::ROLE_TEAM_MEMBER))->post('/customer/orders', $data)->assertRedirect('/team');

        $this->assertEquals(0, Order::count());
    }

    public function test_customer_sees_only_his_or_her_own_orders(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $myOrder = $this->makeOrder(Order::PENDING, $customer);
        $otherOrder = $this->makeOrder(Order::PENDING);

        $this->actingAs($customer)->get('/customer/orders/'.$myOrder->id)->assertOk();

        // Someone else's order: 404, so we do not even admit it exists.
        $this->actingAs($customer)->get('/customer/orders/'.$otherOrder->id)->assertNotFound();
    }

    // ---------------------------------------------------------------------
    // 2. Admin Review: approve or reject
    // ---------------------------------------------------------------------

    public function test_admin_can_approve_an_order_with_price_and_deadline(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $order = $this->makeOrder(Order::PENDING);
        $deadline = now()->addDays(30)->toDateString();

        $response = $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 25000,
            'deadline' => $deadline,
        ]);

        $response->assertSessionHas('success');
        $order->refresh();
        $this->assertEquals(Order::OFFERED, $order->status);
        $this->assertEquals(25000, $order->price);
        $this->assertEquals($deadline, $order->deadline->toDateString());
    }

    public function test_approve_needs_a_valid_price_and_a_future_deadline(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $order = $this->makeOrder(Order::PENDING);

        $response = $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 0,
            'deadline' => now()->subDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['price', 'deadline']);
        $this->assertEquals(Order::PENDING, $order->fresh()->status);
    }

    public function test_admin_can_reject_an_order_with_a_reason(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $order = $this->makeOrder(Order::PENDING);

        // Without a reason: refused.
        $this->actingAs($admin)
            ->post('/admin/orders/'.$order->id.'/reject', [])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertEquals(Order::PENDING, $order->fresh()->status);

        // With a reason: Rejected, and the customer can read the reason.
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/reject', [
            'rejection_reason' => 'We do not build mobile apps.',
        ]);

        $order->refresh();
        $this->assertEquals(Order::REJECTED, $order->status);
        $this->assertEquals('We do not build mobile apps.', $order->rejection_reason);
    }

    public function test_only_a_pending_order_can_be_reviewed(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $order = $this->makeOrder(Order::OFFERED); // already reviewed: price 20000

        $response = $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 99999,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $order->refresh();
        $this->assertEquals(Order::OFFERED, $order->status);
        $this->assertEquals(20000, $order->price); // the old price is kept
    }

    public function test_only_the_admin_can_review_orders(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $order = $this->makeOrder(Order::PENDING, $customer);

        // The customer tries to approve his or her own order with a tiny price.
        $response = $this->actingAs($customer)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 1,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $response->assertRedirect('/customer');
        $this->assertEquals(Order::PENDING, $order->fresh()->status);
    }

    public function test_admin_can_filter_orders_by_status(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $pending = $this->makeOrder(Order::PENDING);
        $rejected = $this->makeOrder(Order::REJECTED);

        $response = $this->actingAs($admin)->get('/admin/orders?status=Pending');

        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertCount(1, $orders);
        $this->assertEquals($pending->id, $orders->first()->id);

        // A status that does not exist is refused.
        $this->actingAs($admin)->get('/admin/orders?status=Nonsense')->assertRedirect('/admin/orders');
    }

    // ---------------------------------------------------------------------
    // 3. The customer answers the offer
    // ---------------------------------------------------------------------

    public function test_customer_can_accept_the_offer(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $order = $this->makeOrder(Order::OFFERED, $customer);

        $this->actingAs($customer)
            ->post('/customer/orders/'.$order->id.'/accept')
            ->assertSessionHas('success');

        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_customer_can_decline_the_offer(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $order = $this->makeOrder(Order::OFFERED, $customer);

        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/decline');

        $this->assertEquals(Order::CANCELLED, $order->fresh()->status);
    }

    public function test_only_an_offered_order_can_be_accepted(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $pendingOrder = $this->makeOrder(Order::PENDING, $customer);    // no price yet
        $rejectedOrder = $this->makeOrder(Order::REJECTED, $customer);

        $this->actingAs($customer)->post('/customer/orders/'.$pendingOrder->id.'/accept')->assertSessionHas('error');
        $this->actingAs($customer)->post('/customer/orders/'.$rejectedOrder->id.'/accept')->assertSessionHas('error');

        $this->assertEquals(Order::PENDING, $pendingOrder->fresh()->status);
        $this->assertEquals(Order::REJECTED, $rejectedOrder->fresh()->status);
    }

    public function test_customer_cannot_answer_someone_elses_offer(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $otherOrder = $this->makeOrder(Order::OFFERED);

        $this->actingAs($customer)->post('/customer/orders/'.$otherOrder->id.'/accept')->assertNotFound();

        $this->assertEquals(Order::OFFERED, $otherOrder->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 4. Business rule: no payment before the offer is accepted
    // ---------------------------------------------------------------------

    public function test_no_payment_before_the_offer_is_accepted(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        foreach ([Order::PENDING, Order::OFFERED, Order::REJECTED, Order::CANCELLED] as $status) {
            $order = $this->makeOrder($status, $customer);

            $this->actingAs($customer)
                ->post('/customer/orders/'.$order->id.'/pay-advance')
                ->assertSessionHas('error');

            $this->assertEquals($status, $order->fresh()->status);
        }

        $this->assertEquals(0, Payment::count());
    }

    public function test_customer_cannot_pay_for_someone_elses_order(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $otherOrder = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($customer)->post('/customer/orders/'.$otherOrder->id.'/pay-advance')->assertNotFound();

        $this->assertEquals(0, Payment::count());
    }

    public function test_advance_is_30_percent_and_final_is_70_percent(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED); // price 20000

        $this->assertEquals(6000, $order->advanceAmount());
        $this->assertEquals(14000, $order->finalAmount());
    }

    public function test_the_whole_flow_from_order_to_accepted_offer(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $service = $this->makeService();

        // Customer places the order -> Pending
        $this->actingAs($customer)->post('/customer/orders', [
            'service_id' => $service->id,
            'requirements' => 'I need an online shop with cart and payment.',
        ]);
        $order = Order::first();
        $this->assertEquals(Order::PENDING, $order->status);

        // Admin approves -> Offered
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 50000,
            'deadline' => now()->addDays(45)->toDateString(),
        ]);
        $this->assertEquals(Order::OFFERED, $order->fresh()->status);

        // Customer accepts -> Accepted, and the order page now shows the 30% advance (15,000 BDT)
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/accept');
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);

        $this->actingAs($customer)
            ->get('/customer/orders/'.$order->id)
            ->assertOk()
            ->assertSee('15,000');
    }

    // ---------------------------------------------------------------------
    // 5. Delete (admin only, only Rejected or Cancelled orders)
    // ---------------------------------------------------------------------

    public function test_admin_can_delete_a_rejected_or_cancelled_order(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $rejected = $this->makeOrder(Order::REJECTED);
        $cancelled = $this->makeOrder(Order::CANCELLED);

        $this->actingAs($admin)->delete('/admin/orders/'.$rejected->id)
            ->assertRedirect('/admin/orders')
            ->assertSessionHas('success');
        $this->actingAs($admin)->delete('/admin/orders/'.$cancelled->id)
            ->assertSessionHas('success');

        $this->assertEquals(0, Order::count());
    }

    public function test_an_order_in_progress_cannot_be_deleted(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        // Pending (must be reviewed), Offered (the customer is deciding) and every later status stay.
        foreach ([Order::PENDING, Order::OFFERED, Order::ACCEPTED, Order::ADVANCE_PAID, Order::COMPLETED] as $status) {
            $order = $this->makeOrder($status);

            $this->actingAs($admin)->delete('/admin/orders/'.$order->id)->assertSessionHas('error');
            $this->assertNotNull($order->fresh(), $status.' order was deleted');
        }
    }

    public function test_an_order_with_a_paid_payment_is_never_deleted(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $order = $this->makeOrder(Order::CANCELLED);
        Payment::create([
            'order_id' => $order->id,
            'type' => Payment::TYPE_ADVANCE,
            'amount' => 6000,
            'status' => Payment::PAID,
            'transaction_id' => 'WDC-TEST-PAID',
        ]);

        $this->actingAs($admin)->delete('/admin/orders/'.$order->id)->assertSessionHas('error');

        $this->assertNotNull($order->fresh());
        $this->assertEquals(1, Payment::count());
    }

    public function test_only_the_admin_can_delete_orders(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $order = $this->makeOrder(Order::REJECTED, $customer);

        // The customer is sent to his or her own dashboard; the order stays.
        $this->actingAs($customer)->delete('/admin/orders/'.$order->id)->assertRedirect('/customer');

        $this->assertNotNull($order->fresh());
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this test file)
    // ---------------------------------------------------------------------

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makeService(bool $isActive = true): Service
    {
        return Service::create([
            'name' => 'Business Website',
            'description' => 'A professional website for your company.',
            'is_active' => $isActive,
        ]);
    }

    /** An order in the given status. Offered and later orders already have a price of 20000. */
    private function makeOrder(string $status, ?User $customer = null): Order
    {
        if (! $customer) {
            $customer = $this->makeUser(User::ROLE_CUSTOMER);
        }

        $hasOffer = ! in_array($status, [Order::PENDING, Order::REJECTED]);

        return Order::create([
            'customer_id' => $customer->id,
            'service_id' => $this->makeService()->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => $hasOffer ? 20000 : null,
            'deadline' => $hasOffer ? now()->addDays(30)->toDateString() : null,
        ]);
    }
}
