<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The admin edits the services and the company details (no code change needed). */
class AdminServiceSettingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_adds_a_service_and_it_shows_on_the_website_and_in_the_order_form(): void
    {
        $this->actingAs($this->admin())->post('/admin/services', [
            'name' => 'Landing Page', 'description' => 'One page to sell one thing.', 'is_active' => '1',
        ])->assertRedirect('/admin/services');

        $this->assertDatabaseHas('services', ['name' => 'Landing Page', 'is_active' => 1]);
        $this->get('/services')->assertSee('Landing Page');
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get('/customer/orders/new')->assertSee('Landing Page');
    }

    public function test_admin_edits_a_service(): void
    {
        $service = Service::create(['name' => 'Old name', 'description' => 'Old text here.', 'is_active' => true]);

        $this->actingAs($this->admin())->put('/admin/services/'.$service->id, [
            'name' => 'New name', 'description' => 'New text here.', 'demo_url' => 'https://shop.example.com', 'demo_category' => 'Online shops', 'is_active' => '1',
        ])->assertRedirect('/admin/services');

        $service->refresh();
        $this->assertEquals('New name', $service->name);
        $this->assertEquals('https://shop.example.com', $service->demo_url);
    }

    public function test_hiding_a_service_removes_it_from_the_order_form_but_old_orders_keep_working(): void
    {
        $service = Service::create(['name' => 'Old service', 'description' => 'Something old.', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = Order::create(['customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A simple website with five pages.', 'status' => Order::PENDING]);

        $this->actingAs($this->admin())->post('/admin/services/'.$service->id.'/toggle')->assertSessionHas('success');

        $this->assertFalse($service->fresh()->is_active);
        $this->flushSession(); // the green "is now hidden" message also contains the name
        $this->actingAs($customer)->get('/customer/orders/new')->assertDontSee('Old service');
        $this->actingAs($customer)->get('/customer/orders/'.$order->id)->assertOk()->assertSee('Old service');
    }

    public function test_the_service_form_is_checked(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/services', ['name' => '', 'description' => ''])->assertSessionHasErrors(['name', 'description']);
        $this->actingAs($admin)->post('/admin/services', ['name' => 'X', 'description' => 'Some text.', 'demo_url' => 'javascript:alert(1)'])->assertSessionHasErrors('demo_url');
        $this->assertEquals(0, Service::count());
    }

    public function test_company_details_saved_by_the_admin_show_on_the_contact_page(): void
    {
        $this->actingAs($this->admin())->post('/admin/settings', [
            'tagline' => 'We build sites.', 'address' => 'Road 5, Dhaka', 'phone' => '+880 1999-111222', 'email' => 'hello@company.test', 'hours' => 'Every day 9-5',
        ])->assertSessionHas('success');

        $this->get('/contact')->assertSee('+880 1999-111222')->assertSee('Road 5, Dhaka');
    }

    public function test_the_company_form_is_checked(): void
    {
        $this->actingAs($this->admin())->post('/admin/settings', ['tagline' => '', 'address' => '', 'phone' => '', 'email' => 'not-an-email', 'hours' => ''])
            ->assertSessionHasErrors(['tagline', 'address', 'phone', 'email', 'hours']);
    }

    public function test_only_the_admin_can_use_these_pages(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        foreach ([$customer, $member] as $user) {
            $this->actingAs($user)->get('/admin/services')->assertRedirect();
            $this->actingAs($user)->post('/admin/services', ['name' => 'Hack', 'description' => 'Hack text.'])->assertRedirect();
            $this->actingAs($user)->post('/admin/settings', ['phone' => '1'])->assertRedirect();
        }
        $this->assertEquals(0, Service::count());
    }
}
