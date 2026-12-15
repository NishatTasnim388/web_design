<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The printable receipt of a paid payment: only the order's customer and the admin may open it. */
class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_and_the_admin_can_open_the_receipt_of_a_paid_payment(): void
    {
        $payment = $this->payment(Payment::PAID);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($payment->order->customer)->get('/payments/'.$payment->id.'/receipt')
            ->assertOk()->assertSee('R-'.now()->format('Y').'-'.str_pad($payment->id, 6, '0', STR_PAD_LEFT))->assertSee('6,000.00 BDT')->assertSee('14,000.00 BDT');
        $this->actingAs($admin)->get('/payments/'.$payment->id.'/receipt')->assertOk();
    }

    public function test_a_payment_that_is_not_paid_has_no_receipt(): void
    {
        foreach ([Payment::PENDING, Payment::FAILED] as $status) {
            $payment = $this->payment($status);
            $this->actingAs($payment->order->customer)->get('/payments/'.$payment->id.'/receipt')->assertNotFound();
        }
    }

    public function test_other_people_get_404_and_visitors_must_log_in(): void
    {
        $payment = $this->payment(Payment::PAID);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($otherCustomer)->get('/payments/'.$payment->id.'/receipt')->assertNotFound();
        $this->actingAs($member)->get('/payments/'.$payment->id.'/receipt')->assertNotFound();
        auth()->logout();
        $this->get('/payments/'.$payment->id.'/receipt')->assertRedirect('/login');
    }

    public function test_the_order_pages_show_the_receipt_link(): void
    {
        $payment = $this->payment(Payment::PAID);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($payment->order->customer)->get('/customer/orders/'.$payment->order_id)->assertSee('/payments/'.$payment->id.'/receipt', false);
        $this->actingAs($admin)->get('/admin/orders/'.$payment->order_id)->assertSee('/payments/'.$payment->id.'/receipt', false);
    }

    private function payment(string $status): Payment
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);

        return Payment::create([
            'order_id' => $order->id, 'type' => 'advance', 'amount' => 6000, 'status' => $status,
            'transaction_id' => 'TX-'.uniqid(), 'paid_at' => $status == Payment::PAID ? now() : null,
        ]);
    }
}
