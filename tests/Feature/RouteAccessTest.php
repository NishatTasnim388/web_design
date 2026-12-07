<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Day 39: every private route is checked for the right role, and the error pages are ours.
 *
 * The routes are read from the router itself, so a route added later is tested without a new test.
 */
class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_login_on_every_private_route(): void
    {
        $checked = 0;
        foreach ($this->privateRoutes() as [$method, $uri, $role]) {
            $response = $this->call($method, $uri);
            $expected = str_starts_with($uri, '/admin') ? '/admin/login' : '/login';

            $response->assertRedirect($expected);
            $checked++;
        }

        // Proof that the loop really found the routes
        $this->assertGreaterThan(30, $checked);
    }

    public function test_a_user_with_the_wrong_role_never_gets_into_a_page_of_another_role(): void
    {
        $users = [
            User::ROLE_ADMIN => User::factory()->create(['role' => User::ROLE_ADMIN]),
            User::ROLE_CUSTOMER => User::factory()->create(['role' => User::ROLE_CUSTOMER]),
            User::ROLE_TEAM_MEMBER => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]),
        ];

        foreach ($this->privateRoutes() as [$method, $uri, $role]) {
            if ($role === null) {
                continue; // only needs a login (logout, attachments): checked by their own tests
            }

            foreach ($users as $userRole => $user) {
                if ($userRole === $role) {
                    continue;
                }

                $response = $this->actingAs($user)->call($method, $uri);

                // Sent away to the user's own page (302) or not found (404): never the page itself, never an error.
                $this->assertContains(
                    $response->getStatusCode(),
                    [302, 404],
                    $userRole.' opened '.$method.' '.$uri.' (needs '.$role.') and got '.$response->getStatusCode()
                );
            }
        }
    }

    public function test_an_unknown_address_shows_our_404_page(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('We could not find this page')
            ->assertSee('Go to the home page');
    }

    public function test_another_customers_order_shows_the_404_page(): void
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::PENDING,
        ]);
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($other)->get('/customer/orders/'.$order->id)
            ->assertNotFound()
            ->assertSee('We could not find this page');
    }

    public function test_every_error_page_has_its_own_message(): void
    {
        $messages = [
            404 => 'We could not find this page',
            403 => 'You are not allowed to open this page',
            419 => 'This page has expired',
            429 => 'Too many tries',
            500 => 'Something went wrong on our side',
            503 => 'We will be back soon',
        ];

        foreach ($messages as $code => $text) {
            $this->view('errors.'.$code)->assertSee((string) $code)->assertSee($text);
        }
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    /**
     * Every website route that needs a login: [method, uri with every {id} replaced by 1, role or null].
     * role is "admin", "customer", "team_member", or null when any logged-in user may use the route.
     */
    private function privateRoutes(): array
    {
        $found = [];
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            if (! in_array('auth', $middleware)) {
                continue;
            }

            $role = null;
            foreach ($middleware as $name) {
                if (is_string($name) && str_starts_with($name, 'role:')) {
                    $role = substr($name, 5);
                }
            }

            $method = $route->methods()[0]; // GET or POST (the router also lists HEAD after GET)
            $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $found[] = [$method, $uri, $role];
        }

        return $found;
    }
}
