<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Day 38: the admin adds a delivered project to the public portfolio,
 * only when the customer gave permission (business rule 8.3).
 */
class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    /** Pictures saved by a test, deleted again in tearDown. */
    private array $savedImages = [];

    protected function tearDown(): void
    {
        foreach ($this->savedImages as $path) {
            @unlink(public_path($path));
        }
        parent::tearDown();
    }

    public function test_admin_can_add_a_project_with_permission(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, true);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/portfolio', $this->data())
            ->assertRedirect('/admin/portfolio');

        $item = PortfolioItem::first();
        $this->savedImages[] = $item->image;
        $this->assertEquals($order->id, $item->order_id);
        $this->assertEquals('Green Leaf Restaurant', $item->title);
        $this->assertFileExists(public_path($item->image));
    }

    public function test_a_project_without_permission_cannot_be_added(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, false);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/portfolio', $this->data())
            ->assertSessionHas('error');

        $this->assertEquals(0, PortfolioItem::count());
    }

    public function test_a_project_that_is_not_delivered_cannot_be_added(): void
    {
        // The customer said yes, but the website is not delivered yet
        $order = $this->makeOrder(Order::FULLY_PAID, true);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/portfolio', $this->data())
            ->assertSessionHas('error');

        $this->assertEquals(0, PortfolioItem::count());
    }

    public function test_a_project_is_added_only_once(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, true);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', $this->data());
        $this->savedImages[] = PortfolioItem::first()->image;
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', $this->data())
            ->assertSessionHas('error');

        $this->assertEquals(1, PortfolioItem::count());
    }

    public function test_the_form_is_checked(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, true);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', [
            'title' => '', 'description' => '',
        ])->assertSessionHasErrors(['title', 'description', 'image']);

        // A PDF is not a picture
        $data = $this->data();
        $data['image'] = UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', $data)->assertSessionHasErrors('image');

        $this->assertEquals(0, PortfolioItem::count());
    }

    public function test_the_added_project_shows_on_the_public_portfolio_page(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, true);
        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/portfolio', $this->data());
        $this->savedImages[] = PortfolioItem::first()->image;

        $this->get('/portfolio')->assertOk()->assertSee('Green Leaf Restaurant');
    }

    public function test_the_admin_page_lists_only_projects_that_may_be_added(): void
    {
        $allowed = $this->makeOrder(Order::COMPLETED, true);
        $this->makeOrder(Order::COMPLETED, false);

        $this->actingAs($this->admin())->get('/admin/portfolio')
            ->assertOk()
            ->assertSee('Order #'.$allowed->id)
            ->assertDontSee('Order #'.($allowed->id + 1));
    }

    public function test_only_the_admin_can_add_to_the_portfolio(): void
    {
        $order = $this->makeOrder(Order::COMPLETED, true);

        $this->actingAs($order->customer)->post('/admin/orders/'.$order->id.'/portfolio', $this->data())
            ->assertRedirect('/customer');

        $this->assertEquals(0, PortfolioItem::count());
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function data(): array
    {
        return [
            'title' => 'Green Leaf Restaurant',
            'description' => 'Restaurant website with menu and table booking.',
            'image' => UploadedFile::fake()->image('site.jpg', 800, 500),
            'live_link' => 'https://example.com/green-leaf',
        ];
    }

    private function makeOrder(string $status, bool $permission): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
            'delivery_link' => $status == Order::COMPLETED ? 'https://example.com/delivered' : null,
            'portfolio_permission' => $permission,
        ]);
    }
}
