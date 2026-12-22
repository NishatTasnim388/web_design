<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A visitor who clicked a service and then registered goes on to the order form of that service. */
class RegisterRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_after_register_the_visitor_goes_to_the_order_form_they_wanted(): void
    {
        $this->get('/customer/orders/new?service=3')->assertRedirect('/login');

        $this->post('/register', $this->form())->assertRedirect('/customer/orders/new?service=3');
    }

    public function test_a_normal_register_still_goes_to_the_dashboard(): void
    {
        $this->post('/register', $this->form())->assertRedirect((new User(['role' => User::ROLE_CUSTOMER]))->homePath());
    }

    private function form(): array
    {
        return [
            'name' => 'New Visitor', 'email' => 'visitor@example.com', 'phone' => '01712345678',
            'password' => 'Secret@12345', 'password_confirmation' => 'Secret@12345',
        ];
    }
}
