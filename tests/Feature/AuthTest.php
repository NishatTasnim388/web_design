<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Day 42: registration, login, admin login, logout and the start page of each role.
 * (The factory password for every user is "password".)
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // 1. Registration
    // ---------------------------------------------------------------------

    public function test_a_visitor_can_register_as_a_customer_and_is_logged_in(): void
    {
        $this->post('/register', $this->registerData())->assertRedirect('/customer');

        $user = User::where('email', 'new@customer.test')->first();
        $this->assertNotNull($user);
        $this->assertEquals(User::ROLE_CUSTOMER, $user->role);
        $this->assertEquals('active', $user->status);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_password_is_saved_hashed(): void
    {
        $this->post('/register', $this->registerData());

        $user = User::where('email', 'new@customer.test')->first();
        $this->assertNotEquals('Secret123', $user->password);
        $this->assertTrue(Hash::check('Secret123', $user->password));
    }

    public function test_nobody_can_register_as_admin_by_adding_a_role_field(): void
    {
        $this->post('/register', $this->registerData(['role' => 'admin', 'status' => 'inactive']));

        $user = User::where('email', 'new@customer.test')->first();
        $this->assertEquals(User::ROLE_CUSTOMER, $user->role);
        $this->assertEquals('active', $user->status);
    }

    public function test_the_register_form_is_checked(): void
    {
        $bad = [
            'name' => ['name' => ''],
            'email' => ['email' => 'not-an-email'],
            'phone' => ['phone' => '12345'],
            'password' => ['password' => 'short1', 'password_confirmation' => 'short1'],          // under 8 characters
        ];
        foreach ($bad as $field => $change) {
            $this->post('/register', $this->registerData($change))->assertSessionHasErrors($field);
        }

        // A password with no number, and two passwords that do not match
        $this->post('/register', $this->registerData(['password' => 'OnlyLetters', 'password_confirmation' => 'OnlyLetters']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->registerData(['password_confirmation' => 'Different123']))
            ->assertSessionHasErrors('password');

        $this->assertEquals(0, User::count());
    }

    public function test_an_email_that_is_already_used_is_refused(): void
    {
        User::factory()->create(['email' => 'new@customer.test']);

        $this->post('/register', $this->registerData())->assertSessionHasErrors('email');

        $this->assertEquals(1, User::count());
    }

    // ---------------------------------------------------------------------
    // 2. Login
    // ---------------------------------------------------------------------

    public function test_each_role_is_sent_to_its_own_start_page_after_login(): void
    {
        $start = [
            User::ROLE_CUSTOMER => '/customer',
            User::ROLE_TEAM_MEMBER => '/team',
            User::ROLE_ADMIN => '/admin',
        ];

        foreach ($start as $role => $path) {
            $user = User::factory()->create(['role' => $role]);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($path);
            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_an_unknown_email_gets_the_same_message_as_a_wrong_password(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        // The same message for both, so nobody can find out which emails have an account
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        $this->post('/login', ['email' => 'nobody@nowhere.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        $this->assertGuest();
    }

    public function test_the_login_form_is_checked(): void
    {
        $this->post('/login', ['email' => '', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_after_login_the_user_goes_back_to_the_page_he_wanted(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        // A visitor opens a private page, is sent to login, and after login returns to that page
        $this->get('/customer/orders')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/customer/orders');
    }

    public function test_a_logged_in_user_who_opens_login_or_register_goes_to_his_own_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($user)->get('/login')->assertRedirect('/team');
        $this->actingAs($user)->get('/register')->assertRedirect('/team');
    }

    // ---------------------------------------------------------------------
    // 3. Admin login
    // ---------------------------------------------------------------------

    public function test_the_admin_can_log_in_on_the_admin_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_customer_or_member_is_refused_on_the_admin_login_page(): void
    {
        foreach ([User::ROLE_CUSTOMER, User::ROLE_TEAM_MEMBER] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    // ---------------------------------------------------------------------
    // 4. Logout
    // ---------------------------------------------------------------------

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        // The private page is closed again
        $this->get('/customer')->assertRedirect('/login');
    }

    // ---------------------------------------------------------------------
    // 5. The login and register pages and the contact page open
    // ---------------------------------------------------------------------

    public function test_the_login_register_and_contact_pages_open(): void
    {
        $this->get('/login')->assertOk()->assertSee('Login');
        $this->get('/admin/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/contact')->assertOk()->assertSee(config('company.name'));
    }

    private function registerData(array $change = []): array
    {
        return array_merge([
            'name' => 'New Customer',
            'email' => 'new@customer.test',
            'phone' => '01712345678',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ], $change);
    }
}
