<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The customer rates a delivered website (1 to 5 stars), once. Public only with the customer's permission. */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status = Order::COMPLETED): Order
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Rahim Uddin'])->id,
            'service_id' => $service->id, 'requirements' => 'A shop with twenty products.', 'status' => $status,
            'price' => 20000, 'deadline' => now()->addDays(10)->toDateString(),
        ]);
    }

    public function test_the_customer_can_review_a_delivered_order(): void
    {
        $order = $this->order();

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 5, 'comment' => 'Great work, thank you.'])
            ->assertSessionHas('success');

        $review = Review::first();
        $this->assertEquals(5, $review->rating);
        $this->assertFalse($review->is_public, 'not public unless the customer ticks the box');
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertSee('Great work, thank you.')->assertSee('Only our team can see it');
    }

    public function test_only_one_review_per_order(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 5]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 1])->assertSessionHas('error');

        $this->assertEquals(1, Review::count());
        $this->assertEquals(5, Review::first()->rating);
    }

    public function test_no_review_before_delivery(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 5])->assertSessionHas('error');
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertDontSee('Your review');
        $this->assertEquals(0, Review::count());
    }

    public function test_the_rating_must_be_1_to_5(): void
    {
        $order = $this->order();

        foreach ([null, 0, 6, 'abc'] as $bad) {
            $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => $bad])->assertSessionHasErrors('rating');
        }
        $this->assertEquals(0, Review::count());
    }

    public function test_another_customer_gets_404(): void
    {
        $order = $this->order();
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($other)->post('/customer/orders/'.$order->id.'/review', ['rating' => 5])->assertNotFound();
        $this->assertEquals(0, Review::count());
    }

    public function test_the_home_page_shows_only_public_reviews_with_the_first_name(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 5, 'comment' => 'Public words here.', 'is_public' => '1']);
        $second = $this->order();
        $this->actingAs($second->customer)->post('/customer/orders/'.$second->id.'/review', ['rating' => 3, 'comment' => 'Secret words here.']);
        auth()->logout();

        $this->get('/')->assertSee('What our customers say')->assertSee('Public words here.')->assertSee('Rahim')
            ->assertDontSee('Secret words here.')->assertDontSee('Rahim Uddin');
    }

    public function test_the_admin_sees_every_review(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/review', ['rating' => 4, 'comment' => 'Private comment.']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertSee('Customer review')->assertSee('Private comment.');
    }
}
