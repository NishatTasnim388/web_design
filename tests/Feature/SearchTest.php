<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Search boxes: admin orders, admin projects, customer orders. */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function setUpOrders(): array
    {
        $shop = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);
        $blog = Service::create(['name' => 'Blog Site', 'description' => 'A blog.', 'is_active' => true]);
        $rahim = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Rahim Uddin', 'email' => 'rahim@mail.test']);
        $nusrat = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Nusrat Jahan', 'email' => 'nusrat@mail.test']);
        $o1 = Order::create(['customer_id' => $rahim->id, 'service_id' => $shop->id, 'requirements' => 'A shop with twenty products.', 'status' => Order::ADVANCE_PAID, 'price' => 1000, 'deadline' => now()->addDays(20)->toDateString()]);
        $o2 = Order::create(['customer_id' => $nusrat->id, 'service_id' => $blog->id, 'requirements' => 'A blog about travel and food.', 'status' => Order::PENDING]);
        Project::create(['order_id' => $o1->id, 'title' => 'Online Shop for Rahim Uddin', 'start_date' => now()->toDateString()]);

        return [$rahim, $nusrat, $o1, $o2, User::factory()->create(['role' => User::ROLE_ADMIN])];
    }

    public function test_admin_searches_orders_by_customer_service_and_number(): void
    {
        [, , $o1, $o2, $admin] = $this->setUpOrders();

        $this->actingAs($admin)->get('/admin/orders?q=Nusrat')->assertSee('Nusrat Jahan')->assertDontSee('Rahim Uddin');
        $this->actingAs($admin)->get('/admin/orders?q=rahim@mail')->assertSee('Rahim Uddin')->assertDontSee('Nusrat Jahan');
        $this->actingAs($admin)->get('/admin/orders?q=Blog')->assertSee('Nusrat Jahan')->assertDontSee('Rahim Uddin');
        $this->actingAs($admin)->get('/admin/orders?q=%23'.$o1->id)->assertSee('Rahim Uddin')->assertDontSee('Nusrat Jahan');
        $this->actingAs($admin)->get('/admin/orders?q=nobody-here')->assertSee('No orders found');
    }

    public function test_search_and_status_filter_work_together(): void
    {
        [, , , , $admin] = $this->setUpOrders();

        $this->actingAs($admin)->get('/admin/orders?q=Nusrat&status=Advance Paid')->assertDontSee('Nusrat Jahan');
        $this->actingAs($admin)->get('/admin/orders?q=Nusrat&status=Pending')->assertSee('Nusrat Jahan');
    }

    public function test_percent_and_underscore_are_only_letters(): void
    {
        [, , , , $admin] = $this->setUpOrders();

        // "%" must not match everything
        $this->actingAs($admin)->get('/admin/orders?q=%25')->assertSee('No orders found');
        $this->actingAs($admin)->get('/admin/orders?q=R_him')->assertSee('No orders found');
    }

    public function test_admin_searches_projects(): void
    {
        [, , , , $admin] = $this->setUpOrders();

        $this->actingAs($admin)->get('/admin/projects?q=Rahim')->assertSee('Online Shop for Rahim Uddin');
        $this->actingAs($admin)->get('/admin/projects?q=zzz')->assertDontSee('Online Shop for Rahim Uddin');
    }

    public function test_customer_searches_and_filters_only_own_orders(): void
    {
        [$rahim, $nusrat, $o1] = $this->setUpOrders();
        Order::create(['customer_id' => $rahim->id, 'service_id' => Service::where('name', 'Blog Site')->first()->id, 'requirements' => 'A second order for a blog.', 'status' => Order::PENDING]);

        $this->actingAs($rahim)->get('/customer/orders?q=Blog')->assertSee('Blog Site')->assertDontSee('Online Shop');
        $this->actingAs($rahim)->get('/customer/orders?status=Pending')->assertSee('Blog Site')->assertDontSee('Online Shop');
        // never another customer's order
        $this->actingAs($rahim)->get('/customer/orders?q=Nusrat')->assertSee('No order matches');
        $this->actingAs($nusrat)->get('/customer/orders?q=Online')->assertSee('No order matches');
        // an unknown status is ignored
        $this->actingAs($rahim)->get('/customer/orders?status=Hack')->assertOk()->assertSee('Online Shop');
    }

    public function test_the_pages_are_ready_for_live_search(): void
    {
        [$rahim, , , , $admin] = $this->setUpOrders();

        // The search box (data-live-search) and the part that changes while typing (id="live-results")
        foreach ([[$admin, '/admin/orders'], [$admin, '/admin/projects'], [$rahim, '/customer/orders']] as [$user, $url]) {
            $this->actingAs($user)->get($url)->assertSee('data-live-search', false)->assertSee('id="live-results"', false);
        }
    }
}
