<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Passwords: the admin sets and resets a team member's password and can see it while typing; the member logs in to the own panel. */
class TeamPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_boxes_have_a_show_button_and_the_admin_form_a_generate_button(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->get('/login')->assertOk()->assertSee('Show');
        $this->get('/register')->assertOk()->assertSee('Show');
        $this->actingAs($admin)->get('/admin/team')->assertOk()->assertSee('Show')->assertSee('Generate a strong password');
    }

    public function test_a_seeded_team_member_logs_in_and_lands_on_her_own_panel(): void
    {
        $this->seed(UserSeeder::class);
        $sadia = User::where('email', 'sadia@webdesign.test')->first();
        $this->assertEquals(User::ROLE_TEAM_MEMBER, $sadia->role);

        $this->post('/login', ['email' => 'sadia@webdesign.test', 'password' => 'Team@12345'])->assertRedirect('/team');
        $this->get('/team')->assertOk()->assertSee('My Tasks');

        // her panel only: the admin area is closed for her
        $this->get('/admin')->assertRedirect('/team');
    }

    public function test_the_admin_can_set_a_new_password_for_a_member(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'email' => 'sadia2@team.test', 'password' => 'OldPass123']);

        $this->actingAs($admin)->put('/admin/team/'.$member->id, [
            'name' => $member->name, 'email' => $member->email, 'phone' => '01712345678', 'password' => 'NewPass456',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/login', ['email' => 'sadia2@team.test', 'password' => 'OldPass123'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'sadia2@team.test', 'password' => 'NewPass456'])->assertRedirect('/team');
    }
}
