<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Day 26-27: the admin adds, lists, deactivates and activates team members.
 */
class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_a_team_member_who_can_then_log_in(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)->post('/admin/team', [
            'name' => 'Arif Hossain',
            'email' => 'arif@team.test',
            'phone' => '01712345678',
            'skill' => 'Frontend Developer',
            'password' => 'Secret123',
        ])->assertRedirect('/admin/team');

        $member = User::where('email', 'arif@team.test')->first();
        $this->assertEquals(User::ROLE_TEAM_MEMBER, $member->role);
        $this->assertEquals('active', $member->status);
        $this->assertTrue(Hash::check('Secret123', $member->password)); // saved as a hash, not plain text

        // The new member logs in on the normal Login page and lands on My Tasks.
        $this->post('/logout');
        $this->post('/login', ['email' => 'arif@team.test', 'password' => 'Secret123'])->assertRedirect('/team');
    }

    public function test_the_add_form_is_checked(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $existing = $this->makeUser(User::ROLE_TEAM_MEMBER);

        $this->actingAs($admin)->post('/admin/team', [
            'name' => '',
            'email' => $existing->email,   // already used
            'phone' => '12345',            // not a Bangladeshi mobile number
            'password' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

        $this->assertEquals(1, User::where('role', User::ROLE_TEAM_MEMBER)->count());
    }

    public function test_only_the_admin_can_manage_the_team(): void
    {
        $data = ['name' => 'X', 'email' => 'x@team.test', 'phone' => '01712345678', 'password' => 'Secret123'];

        $this->actingAs($this->makeUser(User::ROLE_CUSTOMER))->get('/admin/team')->assertRedirect('/customer');
        $this->actingAs($this->makeUser(User::ROLE_TEAM_MEMBER))->post('/admin/team', $data)->assertRedirect('/team');

        $this->assertNull(User::where('email', 'x@team.test')->first());
    }

    public function test_the_team_page_lists_the_members(): void
    {
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER, ['name' => 'Sadia Islam']);

        $this->actingAs($this->makeUser(User::ROLE_ADMIN))
            ->get('/admin/team')
            ->assertOk()
            ->assertSee('Sadia Islam');
    }

    public function test_a_deactivated_member_cannot_log_in(): void
    {
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);

        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->post('/admin/team/'.$member->id.'/deactivate');
        $this->assertEquals('inactive', $member->fresh()->status);

        $this->post('/logout');
        $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_member_who_is_deactivated_while_logged_in_is_logged_out(): void
    {
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);
        $this->actingAs($member)->get('/team')->assertOk();

        // The admin deactivates the account while the member is still logged in.
        $member->status = 'inactive';
        $member->save();

        $this->actingAs($member)->get('/team')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_can_activate_the_account_again(): void
    {
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER, ['status' => 'inactive']);

        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->post('/admin/team/'.$member->id.'/activate');
        $this->assertEquals('active', $member->fresh()->status);

        $this->post('/logout');
        $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertRedirect('/team');
    }

    public function test_customers_and_the_admin_cannot_be_deactivated_here(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        $this->actingAs($admin)->post('/admin/team/'.$customer->id.'/deactivate')->assertNotFound();
        $this->actingAs($admin)->post('/admin/team/'.$admin->id.'/deactivate')->assertNotFound();

        $this->assertEquals('active', $customer->fresh()->status);
        $this->assertEquals('active', $admin->fresh()->status);
    }

    private function makeUser(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $extra));
    }
}
