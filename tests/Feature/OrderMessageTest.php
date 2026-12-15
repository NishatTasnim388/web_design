<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Messages inside an order: customer, admin and the team members of the order.
 * Same access rule as the order's files (Order::canBeSeenBy). Anyone else gets 404.
 */
class OrderMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_admin_and_team_member_can_write_and_everyone_sees_it(): void
    {
        [$order, $member] = $this->orderWithTeamMember();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($order->customer)->post('/orders/'.$order->id.'/messages', ['body' => 'Can the logo be bigger?'])->assertSessionHas('success');
        $this->actingAs($admin)->post('/orders/'.$order->id.'/messages', ['body' => 'Yes, we will do it.'])->assertSessionHas('success');
        $this->actingAs($member)->post('/orders/'.$order->id.'/messages', ['body' => 'Started on the logo.'])->assertSessionHas('success');

        $this->assertEquals(3, OrderMessage::count());
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertSee('Can the logo be bigger?')->assertSee('Started on the logo.');
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertSee('Yes, we will do it.');
        $this->actingAs($member)->get('/team/tasks/'.Task::first()->id)->assertSee('Can the logo be bigger?');
    }

    public function test_the_author_is_the_logged_in_user_not_a_form_field(): void
    {
        [$order] = $this->orderWithTeamMember();

        $this->actingAs($order->customer)->post('/orders/'.$order->id.'/messages', ['body' => 'Hello there', 'user_id' => 999]);

        $this->assertEquals($order->customer_id, OrderMessage::first()->user_id);
    }

    public function test_other_people_get_404(): void
    {
        [$order] = $this->orderWithTeamMember();
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $otherMember = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($otherCustomer)->post('/orders/'.$order->id.'/messages', ['body' => 'Hello there'])->assertNotFound();
        $this->actingAs($otherMember)->post('/orders/'.$order->id.'/messages', ['body' => 'Hello there'])->assertNotFound();
        $this->assertEquals(0, OrderMessage::count());
    }

    public function test_a_visitor_must_log_in(): void
    {
        [$order] = $this->orderWithTeamMember();

        $this->post('/orders/'.$order->id.'/messages', ['body' => 'Hello there'])->assertRedirect('/login');
    }

    public function test_an_empty_or_too_long_message_is_refused(): void
    {
        [$order] = $this->orderWithTeamMember();

        $this->actingAs($order->customer)->post('/orders/'.$order->id.'/messages', ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($order->customer)->post('/orders/'.$order->id.'/messages', ['body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');
        $this->assertEquals(0, OrderMessage::count());
    }

    public function test_html_in_a_message_is_shown_as_text(): void
    {
        [$order] = $this->orderWithTeamMember();
        $this->actingAs($order->customer)->post('/orders/'.$order->id.'/messages', ['body' => '<script>alert(1)</script>']);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    /** An order (Advance Paid) with a project and one task for a team member. */
    private function orderWithTeamMember(): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        Task::create([
            'project_id' => $project->id, 'assigned_to' => $member->id, 'title' => 'Design', 'description' => 'Design it.',
            'due_date' => now()->addDays(7)->toDateString(), 'status' => Task::TO_DO, 'progress' => 0,
        ]);

        return [$order->fresh('customer'), $member];
    }
}
