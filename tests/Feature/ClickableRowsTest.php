<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** In the admin order tables the whole row is a link: the number, the name, the service and the status, not only "View". */
class ClickableRowsTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id, 'requirements' => 'A shop with twenty products.', 'status' => Order::PENDING,
        ]);
    }

    public function test_every_cell_of_a_row_links_to_the_order_on_the_admin_dashboard_and_the_orders_list(): void
    {
        $order = $this->order();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $link = 'href="'.url('/admin/orders/'.$order->id).'"';

        // The dashboard table has 4 cells with a link (number, customer + service, status, Review), the phone list 1 more
        $this->assertGreaterThanOrEqual(4, substr_count($this->actingAs($admin)->get('/admin')->getContent(), $link));
        // The orders list: number, customer, service, price, status, Review = 6 cells with a link (plus the phone card)
        $this->assertGreaterThanOrEqual(6, substr_count($this->actingAs($admin)->get('/admin/orders')->getContent(), $link));
    }
}
