<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Services page shows every active service, and a "View live demo" link when there is one. */
class ServicePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_service_with_a_demo_shows_the_demo_link(): void
    {
        Service::create([
            'name' => 'Online Grocery Shop',
            'description' => 'A grocery shop with daily deals.',
            'demo_url' => 'https://ecom2.zamanit.com.bd/',
            'demo_name' => 'Green Basket',
            'is_active' => true,
        ]);
        Service::create(['name' => 'Landing Page', 'description' => 'A single page.', 'is_active' => true]);

        $this->get('/services')
            ->assertOk()
            ->assertSee('Online Grocery Shop')
            ->assertSee('Landing Page')
            ->assertSee('https://ecom2.zamanit.com.bd/')
            ->assertSee('See an example: Green Basket')
            // "What you get" points of each service, and the services are put in groups
            ->assertSee('What you get')
            ->assertSee('Daily deals and stock status')
            ->assertSee('One page made to convert')
            ->assertSee('Online shops');
    }

    public function test_the_live_websites_are_featured_on_the_home_and_portfolio_pages(): void
    {
        Service::create([
            'name' => 'Online Grocery Shop',
            'description' => 'A grocery shop with daily deals.',
            'demo_url' => 'https://ecom2.zamanit.com.bd/',
            'demo_name' => 'Green Basket',
            'demo_image' => 'images/work/green-basket.jpg',
            'is_active' => true,
        ]);

        foreach (['/', '/portfolio'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('Live websites')
                ->assertSee('Green Basket')
                ->assertSee('images/work/green-basket.jpg')
                ->assertSee('https://ecom2.zamanit.com.bd/')
                ->assertSee('Visit site');
        }
    }

    public function test_a_hidden_service_is_not_shown(): void
    {
        Service::create(['name' => 'Old Service', 'description' => 'Not offered any more.', 'is_active' => false]);

        $this->get('/services')->assertOk()->assertDontSee('Old Service');
    }
}
