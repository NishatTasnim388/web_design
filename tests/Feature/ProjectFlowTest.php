<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The project flow after the 30% advance:
 *   1. the project starts by itself when the advance is paid,
 *   2. the admin sees a step guide and how busy each team member is,
 *   3. the customer follows every part of the work on the order page.
 */
class ProjectFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_paying_the_advance_starts_the_project_by_itself(): void
    {
        $admin = $this->admin();
        $order = $this->order(Order::ACCEPTED);

        $this->advance($order)->markAsPaid(['test' => true]);

        $order->refresh();
        $this->assertEquals(Order::ADVANCE_PAID, $order->status);
        $this->assertNotNull($order->project);
        $this->assertEquals('Business Website for '.$order->customer->name, $order->project->title);

        // The admin's notification opens the new project, ready for tasks
        $alert = Alert::where('user_id', $admin->id)->latest('id')->first();
        $this->assertStringContainsString('add the tasks', $alert->message);
        $this->assertEquals(route('admin.projects.show', $order->project, false), $alert->link);

        // The customer is told the work has started
        $this->assertTrue(Alert::where('user_id', $order->customer_id)->where('message', 'like', '%Work on your website has started%')->exists());
    }

    public function test_a_second_success_call_does_not_make_a_second_project(): void
    {
        $order = $this->order(Order::ACCEPTED);
        $payment = $this->advance($order);

        $payment->markAsPaid(['test' => true]);
        $payment->markAsPaid(['test' => true]);

        $this->assertEquals(1, Project::where('order_id', $order->id)->count());
    }

    public function test_the_final_payment_does_not_start_a_project(): void
    {
        $order = $this->order(Order::PREVIEW_APPROVED);
        $payment = Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_FINAL, 'amount' => 14000,
            'status' => Payment::PENDING, 'transaction_id' => 'WDC-'.$order->id.'-FINAL',
        ]);

        $payment->markAsPaid(['test' => true]);

        $this->assertNull($order->fresh()->project);
    }

    public function test_the_start_project_button_still_works_for_an_older_order(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);
        $this->advance($order)->update(['status' => Payment::PAID, 'paid_at' => now()]);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/project')
            ->assertRedirect();

        $this->assertNotNull($order->fresh()->project);
    }

    public function test_the_admin_sees_the_step_guide_and_open_tasks_per_member(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Shop', 'start_date' => now()->toDateString()]);
        $busy = $this->member('Arif Hossain');
        $this->member('Sadia Islam');
        $this->task($project, $busy, 'Build the pages', Task::IN_PROGRESS);
        $this->task($project, $busy, 'Set up the database', Task::TO_DO);

        $this->actingAs($this->admin())->get('/admin/projects/'.$project->id)
            ->assertOk()
            ->assertSeeInOrder(['Add tasks', 'Review the work', 'Send the preview'])
            ->assertSee('Arif Hossain · 2 open tasks', false)
            ->assertSee('Sadia Islam · 0 open tasks', false);
    }

    public function test_the_customer_follows_every_part_of_the_work(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Shop', 'start_date' => now()->toDateString()]);
        $member = $this->member('Arif Hossain');
        $this->task($project, $member, 'Design the main pages', Task::APPROVED, 100);
        $this->task($project, $member, 'Build the pages', Task::CORRECTION_NEEDED, 60);
        $this->task($project, $member, 'Set up the admin panel', Task::SUBMITTED, 100);
        $this->task($project, $member, 'Add the products', Task::TO_DO, 0);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Work on your website')
            ->assertSee('1 of 4 parts done')
            ->assertSee('Design the main pages')
            ->assertSee('Done')
            ->assertSee('Being checked')
            ->assertSee('Not started')
            ->assertSee('In progress')
            // Inside details stay inside the company
            ->assertDontSee('Correction Needed')
            ->assertDontSee('Arif Hossain')
            ->assertDontSee('Secret note for the team');
    }

    public function test_the_customer_sees_a_planning_message_before_the_tasks_are_added(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);
        Project::create(['order_id' => $order->id, 'title' => 'Shop', 'start_date' => now()->toDateString()]);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Our team is planning the work now');
    }

    public function test_the_work_box_is_hidden_before_the_advance_and_after_delivery(): void
    {
        $accepted = $this->order(Order::ACCEPTED);
        $this->actingAs($accepted->customer)->get('/customer/orders/'.$accepted->id)
            ->assertOk()
            ->assertDontSee('Work on your website');

        $delivered = $this->order(Order::COMPLETED);
        Project::create(['order_id' => $delivered->id, 'title' => 'Shop', 'start_date' => now()->toDateString()]);
        $this->actingAs($delivered->customer)->get('/customer/orders/'.$delivered->id)
            ->assertOk()
            ->assertDontSee('Work on your website');
    }

    // Helper methods

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function member(string $name): User
    {
        return User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'name' => $name, 'status' => 'active']);
    }

    private function order(string $status): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    /** A pending 30% advance payment for the order. */
    private function advance(Order $order): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_ADVANCE, 'amount' => 6000,
            'status' => Payment::PENDING, 'transaction_id' => 'WDC-'.$order->id.'-ADVANCE',
        ]);
    }

    private function task(Project $project, User $member, string $title, string $status, int $progress = 50): Task
    {
        return Task::create([
            'project_id' => $project->id,
            'assigned_to' => $member->id,
            'title' => $title,
            'description' => 'Secret note for the team',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'progress' => $progress,
        ]);
    }
}
