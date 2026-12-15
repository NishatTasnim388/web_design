<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Forgot password (link by email, one use) and "My profile" (name, phone, password) for every role.
 */
class PasswordAndProfileTest extends TestCase
{
    use RefreshDatabase;

    // ----- Forgot password -----

    public function test_a_reset_link_is_sent_to_a_known_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_the_answer_is_the_same_for_an_unknown_email(): void
    {
        Notification::fake();

        // No hint about which emails exist
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_the_password_can_be_changed_with_the_link_only_once(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'];

        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));

        // the same link again: refused
        $this->post('/reset-password', array_merge($data, ['password' => 'Other12345', 'password_confirmation' => 'Other12345']))
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
    }

    public function test_a_wrong_token_or_a_weak_password_is_refused(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $old = $user->password;

        $this->post('/reset-password', ['token' => 'wrong', 'email' => $user->email, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
            ->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->assertEquals($old, $user->fresh()->password);
    }

    public function test_the_forgot_page_and_the_login_link_work(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot your password?');
        $this->get('/login')->assertSee('Forgot your password?');
    }

    // ----- Profile -----

    public function test_every_role_can_open_and_change_the_profile(): void
    {
        foreach ([User::ROLE_CUSTOMER, User::ROLE_TEAM_MEMBER, User::ROLE_ADMIN] as $role) {
            $user = User::factory()->create(['role' => $role, 'phone' => '01712345678']);

            $this->actingAs($user)->get('/profile')->assertOk()->assertSee($user->email);
            $this->actingAs($user)->post('/profile', ['name' => 'New Name', 'phone' => '01812345678'])->assertSessionHas('success');

            $this->assertEquals('New Name', $user->fresh()->name);
            $this->assertEquals('01812345678', $user->fresh()->phone);
        }
    }

    public function test_the_profile_needs_login(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->post('/profile', ['name' => 'X'])->assertRedirect('/login');
    }

    public function test_the_email_and_the_role_cannot_be_changed_from_the_profile(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'phone' => '01712345678']);
        $email = $user->email;

        $this->actingAs($user)->post('/profile', ['name' => 'Me', 'phone' => '01712345678', 'email' => 'x@y.test', 'role' => 'admin']);

        $this->assertEquals($email, $user->fresh()->email);
        $this->assertEquals(User::ROLE_CUSTOMER, $user->fresh()->role);
    }

    public function test_the_profile_form_is_checked(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)->post('/profile', ['name' => '', 'phone' => '123'])->assertSessionHasErrors(['name', 'phone']);
        // a customer must keep a phone number; the admin may leave it empty
        $this->actingAs($customer)->post('/profile', ['name' => 'Me', 'phone' => ''])->assertSessionHasErrors('phone');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post('/profile', ['name' => 'Boss', 'phone' => ''])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertEquals('', $admin->fresh()->phone);
    }

    public function test_the_password_needs_the_current_password(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'password' => 'OldPass123']);
        $new = ['password' => 'NewPass123', 'password_confirmation' => 'NewPass123'];

        $this->actingAs($user)->post('/profile/password', array_merge($new, ['current_password' => 'wrong']))
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));

        $this->actingAs($user)->post('/profile/password', array_merge($new, ['current_password' => 'OldPass123']))
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
    }
}
