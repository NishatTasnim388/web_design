<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\WorkUpdate;
use App\Models\WorkUpdateComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The menu pages that bring things together, so nobody has to dig inside projects or orders:
 *   admin     Tasks (all tasks, review first, New task) and Customer feedback (one inbox)
 *   customer  Work to check and My Projects
 * and the red numbers in the menu.
 */
class MenuPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'name' => 'Sadia Islam', 'status' => 'active']);
    }

    // Admin: Tasks page

    public function test_the_tasks_page_shows_tasks_of_all_projects_with_review_first(): void
    {
        $shop = $this->project('Shop Site');
        $school = $this->project('School Site');
        $this->task($shop, 'Build the cart', Task::IN_PROGRESS);
        $this->task($school, 'Design the notice board', Task::SUBMITTED, true);
        $this->task($school, 'Old finished task', Task::APPROVED);

        $this->actingAs($this->admin)->get('/admin/tasks')
            ->assertOk()
            ->assertSeeInOrder(['Design the notice board', 'Build the cart'])
            ->assertSee('Shop Site')
            ->assertSee('School Site')
            ->assertSee('Approve')
            ->assertDontSee('Old finished task'); // "Not finished" is the first tab

        $this->actingAs($this->admin)->get('/admin/tasks?show=review')
            ->assertSee('Design the notice board')
            ->assertDontSee('Build the cart');

        $this->actingAs($this->admin)->get('/admin/tasks?show=all')
            ->assertSee('Old finished task');
    }

    public function test_approving_from_the_tasks_page_comes_back_to_it(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Build the cart', Task::SUBMITTED, true);

        $this->actingAs($this->admin)->from('/admin/tasks')->post('/admin/tasks/'.$task->id.'/approve')
            ->assertRedirect('/admin/tasks');
        $this->assertEquals(Task::APPROVED, $task->fresh()->status);
    }

    public function test_a_new_task_can_be_added_from_the_tasks_page(): void
    {
        $project = $this->project('Shop Site');

        $this->actingAs($this->admin)->post('/admin/tasks', [
            'project_id' => $project->id,
            'title' => 'Write the product texts',
            'description' => 'Texts for 20 products.',
            'due_date' => now()->addDays(3)->toDateString(),
            'assigned_to' => $this->member->id,
        ])->assertRedirect('/admin/tasks');

        $task = Task::where('title', 'Write the product texts')->first();
        $this->assertEquals($project->id, $task->project_id);
        $this->assertEquals(Task::TO_DO, $task->status);
        $this->assertTrue($task->has_news); // the member is told
    }

    public function test_a_new_task_needs_a_running_project(): void
    {
        $delivered = $this->project('Old Site', Order::COMPLETED);
        $data = [
            'title' => 'Something', 'description' => 'Do it.',
            'due_date' => now()->addDays(3)->toDateString(), 'assigned_to' => $this->member->id,
        ];

        $this->actingAs($this->admin)->post('/admin/tasks', $data)->assertSessionHasErrors('project_id');
        $this->actingAs($this->admin)->post('/admin/tasks', $data + ['project_id' => $delivered->id])->assertSessionHasErrors('project_id');
        $this->assertEquals(0, Task::count());
    }

    // Admin: Customer feedback

    public function test_customer_feedback_collects_changes_to_send_and_customer_replies(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Design the home page', Task::SUBMITTED, true);
        $customer = $task->project->order->customer;
        $changes = $this->update($task, WorkUpdate::CHANGES_NEEDED, 'Make the logo bigger.');
        $replied = $this->update($task, WorkUpdate::LOOKS_GOOD);
        WorkUpdateComment::create(['work_update_id' => $replied->id, 'user_id' => $customer->id, 'body' => 'Can you add our phone number?']);
        $answered = $this->update($task, WorkUpdate::LOOKS_GOOD);
        WorkUpdateComment::create(['work_update_id' => $answered->id, 'user_id' => $customer->id, 'body' => 'Thanks a lot']);
        WorkUpdateComment::create(['work_update_id' => $answered->id, 'user_id' => $this->admin->id, 'body' => 'You are welcome']);

        $this->actingAs($this->admin)->get('/admin/revisions')
            ->assertOk()
            ->assertSee('Customer feedback')
            ->assertSee('Make the logo bigger.')
            ->assertSee('Can you add our phone number?')
            ->assertDontSee('Thanks a lot'); // already answered by us

        // Two things wait, and the menu says so
        $this->assertCount(2, WorkUpdate::needingAttention());

        // After sending the changes, only the reply is left
        $this->actingAs($this->admin)->post('/admin/work-updates/'.$changes->id.'/forward');
        $this->assertCount(1, WorkUpdate::needingAttention());
    }

    public function test_the_admin_menu_shows_tasks_and_feedback_with_numbers(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Design the home page', Task::SUBMITTED, true);
        RevisionRequest::create(['order_id' => $task->project->order_id, 'type' => 'Bug', 'comments' => 'The menu is broken.', 'status' => 'Open']);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Tasks')
            ->assertSee('Customer feedback')
            ->assertDontSee('>Revisions<', false);

        // 1 task to review, 1 new change request
        $html = $this->actingAs($this->admin)->get('/admin')->getContent();
        $this->assertMatchesRegularExpression('/Tasks<\/span>\s*<span[^>]*bg-red-500[^>]*>1</', $html);
        $this->assertMatchesRegularExpression('/Customer feedback<\/span>\s*<span[^>]*bg-red-500[^>]*>1</', $html);
    }

    // Customer: Work to check and My Projects

    public function test_the_customer_sees_work_to_check_from_all_own_orders_only(): void
    {
        $mine = $this->task($this->project('Shop Site'), 'Design the home page', Task::SUBMITTED, true);
        $customer = $mine->project->order->customer;
        $second = $this->project('Blog Site', Order::ADVANCE_PAID, $customer);
        $mineToo = $this->task($second, 'Design the blog page', Task::SUBMITTED, true);
        $other = $this->task($this->project('Other Site'), 'Design for someone else', Task::SUBMITTED, true);

        $this->update($mine, WorkUpdate::LOOKS_GOOD, null, 'Home page message');
        $this->update($mineToo, WorkUpdate::WAITING, null, 'Blog page message');
        $this->update($other, WorkUpdate::WAITING, null, 'Not yours');

        // The menu number: one new thing waiting (before the page is opened)
        $html = $this->actingAs($customer)->get('/customer')->getContent();
        $this->assertMatchesRegularExpression('/Work to check<\/span>\s*<span[^>]*bg-red-500[^>]*>1</', $html);

        $this->actingAs($customer)->get('/customer/work')
            ->assertOk()
            ->assertSeeInOrder(['Blog page message', 'Home page message']) // waiting first
            ->assertSee('1 is waiting for your answer')
            ->assertDontSee('Not yours');
    }

    public function test_my_projects_shows_the_progress_of_running_websites(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Design the home page', Task::APPROVED);
        $customer = $task->project->order->customer;
        $this->task($task->project, 'Build the cart', Task::IN_PROGRESS);
        $this->task($this->project('Other Site'), 'Someone elses task', Task::TO_DO);

        $this->actingAs($customer)->get('/customer/projects')
            ->assertOk()
            ->assertSee('My Projects')
            ->assertSee('1 of 2 parts done')
            ->assertSee('Design the home page')
            ->assertSee('Build the cart')
            ->assertDontSee('Someone elses task');
    }

    public function test_the_admin_and_team_cannot_open_the_customer_pages(): void
    {
        $this->actingAs($this->admin)->get('/customer/work')->assertRedirect();
        $this->actingAs($this->member)->get('/customer/projects')->assertRedirect();
        $this->actingAs($this->member)->get('/admin/tasks')->assertRedirect();
    }

    // "What to do now" on the dashboards and "Next step" on an order

    public function test_the_admin_dashboard_lists_what_to_do_now(): void
    {
        $newOrder = $this->project('Shop Site', Order::PENDING)->order;
        $empty = $this->project('Blog Site'); // advance paid, no tasks yet
        $this->task($this->project('School Site'), 'Design the notice board', Task::SUBMITTED, true);
        $cashOrder = $this->project('Cafe Site', Order::ACCEPTED)->order;
        Payment::create(['order_id' => $cashOrder->id, 'type' => 'advance', 'method' => Payment::METHOD_CASH, 'amount' => 6000, 'status' => Payment::PENDING, 'transaction_id' => 'CASH-TEST-1']);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('What to do now')
            ->assertSee('Send an offer for order #'.$newOrder->id)
            ->assertSee('Confirm the cash payment of 6,000 BDT')
            ->assertSee('Add tasks to Blog Site')
            ->assertSee('/admin/projects/'.$empty->id.'#add-task', false)
            ->assertSee('Review 1 handed-in task');
    }

    public function test_the_admin_dashboard_says_when_nothing_waits(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertSee('All done.');
    }

    public function test_an_order_shows_its_next_step_to_the_admin(): void
    {
        $pending = $this->project('Shop Site', Order::PENDING)->order;
        $this->actingAs($this->admin)->get('/admin/orders/'.$pending->id)
            ->assertSeeInOrder(['Next step', 'Review this order', 'Send an offer', 'id="review"'], false);

        $project = $this->project('Blog Site');
        $this->actingAs($this->admin)->get('/admin/orders/'.$project->order_id)
            ->assertSee('Add tasks to the project');

        $this->task($project, 'Design the blog page', Task::IN_PROGRESS);
        $this->actingAs($this->admin)->get('/admin/orders/'.$project->order_id)
            ->assertSee('The team is working')
            ->assertSee('0 of 1 tasks done.');

        $project->tasks()->update(['status' => Task::APPROVED]);
        $this->actingAs($this->admin)->get('/admin/orders/'.$project->order_id)
            ->assertSee('Send the preview to the customer');
    }

    public function test_the_customer_dashboard_lists_what_waits_for_the_customer(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Design the home page', Task::SUBMITTED, true);
        $customer = $task->project->order->customer;
        $offered = $this->project('Blog Site', Order::OFFERED, $customer)->order;
        $this->update($task, WorkUpdate::WAITING);

        $this->actingAs($customer)->get('/customer')
            ->assertOk()
            ->assertSee('Waiting for you')
            ->assertSee('Answer our offer: 20,000 BDT')
            ->assertSee('/customer/orders/'.$offered->id, false)
            ->assertSee('Tell us what you think about &quot;Design the home page&quot;', false);

        // Nothing to do: no list at all
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($other)->get('/customer')->assertDontSee('Waiting for you');
    }

    public function test_a_team_member_can_start_a_task_with_one_click(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Build the cart', Task::TO_DO);
        $task->update(['progress' => 0]);

        $this->actingAs($this->member)->get('/team/tasks/'.$task->id)->assertSee('Start working');
        $this->actingAs($this->member)->post('/team/tasks/'.$task->id.'/progress', ['status' => Task::IN_PROGRESS, 'progress' => 5]);

        $this->assertEquals(Task::IN_PROGRESS, $task->fresh()->status);
        $this->actingAs($this->member)->get('/team/tasks/'.$task->id)->assertDontSee('Start working');
    }

    public function test_menu_numbers_go_away_once_the_page_is_seen_and_come_back_for_new_things(): void
    {
        $task = $this->task($this->project('Shop Site'), 'Design the home page', Task::SUBMITTED, true);
        $customer = $task->project->order->customer;
        RevisionRequest::create(['order_id' => $task->project->order_id, 'type' => 'Bug', 'comments' => 'The menu is broken.', 'status' => 'Open']);
        $this->update($task, WorkUpdate::WAITING);
        $badge = fn (string $label, string $html) => preg_match('/'.$label.'<\/span>\s*<span[^>]*bg-red-500[^>]*>(\d+)</', $html, $m) ? (int) $m[1] : 0;

        $this->assertEquals(1, $badge('Tasks', $this->actingAs($this->admin)->get('/admin')->getContent()));
        $this->assertEquals(1, $badge('Customer feedback', $this->actingAs($this->admin)->get('/admin')->getContent()));
        $this->assertEquals(1, $badge('Work to check', $this->actingAs($customer)->get('/customer')->getContent()));

        // Each page opened once: the numbers are gone (the work itself still waits on the page)
        $this->actingAs($this->admin)->get('/admin/tasks')->assertSee('Design the home page');
        $this->actingAs($this->admin)->get('/admin/revisions')->assertSee('The menu is broken.');
        $this->actingAs($customer)->get('/customer/work')->assertSee('Please check it.');
        $html = $this->actingAs($this->admin->fresh())->get('/admin')->getContent();
        $this->assertEquals(0, $badge('Tasks', $html));
        $this->assertEquals(0, $badge('Customer feedback', $html));
        $this->assertEquals(0, $badge('Work to check', $this->actingAs($customer->fresh())->get('/customer')->getContent()));

        // Something new later: the number comes back
        $this->travel(5)->minutes();
        $second = $this->task($task->project, 'Build the cart', Task::SUBMITTED, true);
        WorkUpdateComment::create(['work_update_id' => $task->workUpdates()->first()->id, 'user_id' => $customer->id, 'body' => 'One more question']);
        $this->update($second, WorkUpdate::WAITING);
        $html = $this->actingAs($this->admin->fresh())->get('/admin')->getContent();
        $this->assertEquals(1, $badge('Tasks', $html));
        $this->assertEquals(1, $badge('Customer feedback', $html));
        $this->assertEquals(1, $badge('Work to check', $this->actingAs($customer->fresh())->get('/customer')->getContent()));
    }

    // Helper methods

    private function project(string $title, string $status = Order::ADVANCE_PAID, ?User $customer = null): Project
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => ($customer ?? User::factory()->create(['role' => User::ROLE_CUSTOMER]))->id,
            'service_id' => $service->id,
            'requirements' => 'A website: '.$title,
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);

        return Project::create(['order_id' => $order->id, 'title' => $title, 'start_date' => now()->toDateString()]);
    }

    private function task(Project $project, string $title, string $status, bool $handedIn = false): Task
    {
        $task = Task::create([
            'project_id' => $project->id, 'assigned_to' => $this->member->id, 'title' => $title,
            'description' => 'Something to do.', 'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status, 'progress' => 50,
        ]);
        if ($handedIn) {
            TaskSubmission::create([
                'task_id' => $task->id, 'submitted_by' => $this->member->id, 'note' => 'Ready.',
                'work_link' => 'https://example.com/work', 'submitted_at' => now(),
            ]);
        }

        return $task;
    }

    private function update(Task $task, string $status, ?string $answer = null, string $message = 'Please check it.'): WorkUpdate
    {
        return WorkUpdate::create([
            'task_id' => $task->id, 'shared_by' => $this->admin->id, 'message' => $message,
            'status' => $status, 'answer' => $answer, 'answered_at' => $status == WorkUpdate::WAITING ? null : now(),
        ]);
    }
}
