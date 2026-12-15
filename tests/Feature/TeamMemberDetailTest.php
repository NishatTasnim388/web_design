<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The admin opens a team member: tasks done, projects, and can edit the member. */
class TeamMemberDetailTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function member(array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => User::ROLE_TEAM_MEMBER, 'name' => 'Arif Hossain', 'phone' => '01700000011'], $extra));
    }

    private function giveTasks(User $member): void
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Rahim Uddin'])->id, 'service_id' => $service->id,
            'requirements' => 'A shop with twenty products.', 'status' => Order::ADVANCE_PAID, 'price' => 20000, 'deadline' => now()->addDays(20)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Online Shop for Rahim Uddin', 'start_date' => now()->toDateString()]);
        foreach ([['Design the shop', Task::APPROVED], ['Build the cart', Task::IN_PROGRESS]] as [$title, $status]) {
            Task::create(['project_id' => $project->id, 'assigned_to' => $member->id, 'title' => $title, 'description' => 'Do it.',
                'due_date' => now()->addDays(5)->toDateString(), 'status' => $status, 'progress' => 50]);
        }
    }

    public function test_the_list_links_to_the_member_page(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin())->get('/admin/team')->assertSee('/admin/team/'.$member->id, false);
    }

    public function test_the_page_shows_tasks_done_and_projects(): void
    {
        $member = $this->member();
        $this->giveTasks($member);

        $response = $this->actingAs($this->admin())->get('/admin/team/'.$member->id)
            ->assertOk()->assertSee('Design the shop')->assertSee('Build the cart')->assertSee('Online Shop for Rahim Uddin')->assertSee('1 of 2 tasks done');

        $this->assertEquals(2, $response->viewData('stats')['total']);
        $this->assertEquals(1, $response->viewData('stats')['approved']);
        $this->assertEquals(1, $response->viewData('stats')['open']);
    }

    public function test_it_shows_only_this_members_tasks(): void
    {
        $arif = $this->member();
        $other = $this->member(['name' => 'Sadia Islam']);
        $this->giveTasks($arif);

        $this->actingAs($this->admin())->get('/admin/team/'.$other->id)->assertOk()->assertDontSee('Design the shop')->assertSee('No tasks yet.');
    }

    public function test_the_admin_can_edit_a_member(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin())->put('/admin/team/'.$member->id, [
            'name' => 'Arif H. Khan', 'email' => 'arif.new@webdesign.test', 'phone' => '01800000000', 'skill' => 'Backend Lead',
        ])->assertRedirect('/admin/team/'.$member->id);

        $member->refresh();
        $this->assertEquals('Arif H. Khan', $member->name);
        $this->assertEquals('arif.new@webdesign.test', $member->email);
        $this->assertEquals('Backend Lead', $member->skill);
        $this->assertEquals(User::ROLE_TEAM_MEMBER, $member->role);
    }

    public function test_an_empty_password_keeps_the_old_one_and_a_new_one_is_saved(): void
    {
        $member = $this->member(['password' => 'OldPass123']);
        $data = ['name' => 'Arif Hossain', 'email' => $member->email, 'phone' => '01700000011', 'skill' => ''];
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/team/'.$member->id, $data + ['password' => ''])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('OldPass123', $member->fresh()->password));

        $this->actingAs($admin)->put('/admin/team/'.$member->id, $data + ['password' => 'NewPass123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPass123', $member->fresh()->password));

        $this->actingAs($admin)->put('/admin/team/'.$member->id, $data + ['password' => 'short'])->assertSessionHasErrors('password');
    }

    public function test_the_edit_form_is_checked(): void
    {
        $member = $this->member();
        $taken = User::factory()->create(['email' => 'taken@webdesign.test']);
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/team/'.$member->id, ['name' => '', 'email' => 'bad', 'phone' => '123'])->assertSessionHasErrors(['name', 'email', 'phone']);
        $this->actingAs($admin)->put('/admin/team/'.$member->id, ['name' => 'Arif', 'email' => 'taken@webdesign.test', 'phone' => '01700000011'])->assertSessionHasErrors('email');
        // keeping the own email is fine
        $this->actingAs($admin)->put('/admin/team/'.$member->id, ['name' => 'Arif', 'email' => $member->email, 'phone' => '01700000011'])->assertSessionHasNoErrors();
    }

    public function test_it_works_only_for_team_members_and_only_for_the_admin(): void
    {
        $member = $this->member();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/team/'.$customer->id)->assertNotFound();
        $this->actingAs($admin)->get('/admin/team/'.$admin->id)->assertNotFound();
        $this->actingAs($admin)->put('/admin/team/'.$customer->id, ['name' => 'X', 'email' => 'x@y.test', 'phone' => '01700000099'])->assertNotFound();

        foreach ([$customer, $member] as $user) {
            $this->actingAs($user)->get('/admin/team/'.$member->id)->assertRedirect();
            $this->actingAs($user)->put('/admin/team/'.$member->id, ['name' => 'Hack', 'email' => 'h@y.test', 'phone' => '01700000099'])->assertRedirect();
        }
        $this->assertNotEquals('Hack', $member->fresh()->name);
    }
}
