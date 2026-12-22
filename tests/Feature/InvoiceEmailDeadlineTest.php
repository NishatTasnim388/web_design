<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The invoice, the notification email and the deadline warning. */
class InvoiceEmailDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_and_the_admin_see_the_invoice(): void
    {
        [$admin, $customer, $order] = $this->order(Order::ADVANCE_PAID);
        $url = '/orders/'.$order->id.'/invoice';

        $this->actingAs($customer)->get($url)->assertSee('Amount due')->assertSee('20,000.00');
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_CUSTOMER]))->get($url)->assertNotFound();

        $order->update(['status' => Order::REJECTED]);
        $this->actingAs($customer)->get($url)->assertNotFound();
    }

    public function test_a_notification_is_also_emailed(): void
    {
        Mail::shouldReceive('raw')->once();
        [, $customer] = $this->order(Order::ADVANCE_PAID);

        Alert::send($customer->id, 'Your preview is ready.', '/customer/orders');
    }

    public function test_a_broken_mail_server_does_not_stop_the_work(): void
    {
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('no mail server'));
        [, $customer] = $this->order(Order::ADVANCE_PAID);

        Alert::send($customer->id, 'Hello.', '/customer/orders');
        $this->assertEquals(1, Alert::count());
    }

    public function test_the_admin_dashboard_warns_about_a_near_deadline(): void
    {
        [$admin, , $order] = $this->order(Order::ADVANCE_PAID);
        $this->actingAs($admin)->get('/admin')->assertDontSee('Deadline warning');

        $order->update(['deadline' => now()->addDay()->toDateString()]);
        $this->actingAs($admin)->get('/admin')->assertSee('Deadline warning')->assertSee('Order #'.$order->id);
    }

    private function order(string $status): array
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create(['customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A website.', 'status' => $status, 'price' => 20000, 'deadline' => now()->addDays(30)->toDateString()]);

        return [User::factory()->create(['role' => User::ROLE_ADMIN]), $customer, $order];
    }
}
