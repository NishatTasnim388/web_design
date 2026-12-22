<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Change requests: the customer reports a bug or asks for a change (with screenshots),
 * the admin gives it to a team member, the team member sees it, and it closes when the work is approved.
 *
 *   1. Customer   the form, the rules, screenshots, whose order, which statuses
 *   2. Admin      the Revisions center, the filter, adding a task, closing by hand
 *   3. Team       sees the customer's words and screenshots on the task
 *   4. Closing    the request is Resolved when its tasks are Approved
 */
class ChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    // ---------------------------------------------------------------------
    // 1. Customer
    // ---------------------------------------------------------------------

    public function test_customer_can_report_a_bug_with_screenshots(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', [
            'type' => 'Bug',
            'comments' => 'The contact form does not send any email.',
            'page_url' => 'https://myshop.test/contact',
            'screenshots' => [UploadedFile::fake()->image('error.png'), UploadedFile::fake()->image('form.jpg')],
        ])->assertSessionHas('success');

        $revision = RevisionRequest::first();
        $this->assertEquals('Bug', $revision->type);
        $this->assertEquals('Open', $revision->status);
        $this->assertEquals(2, $revision->attachments()->count());
        // The order status does not change (a bug report is not a preview rejection)
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_it_also_works_after_delivery(): void
    {
        $order = $this->makeOrder(Order::COMPLETED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', $this->data())
            ->assertSessionHas('success');

        $this->assertEquals(1, RevisionRequest::count());
        $this->assertEquals(Order::COMPLETED, $order->fresh()->status);
    }

    public function test_it_is_refused_before_the_work_has_started(): void
    {
        $order = $this->makeOrder(Order::OFFERED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', $this->data())
            ->assertSessionHas('error');

        $this->assertEquals(0, RevisionRequest::count());
    }

    public function test_the_form_is_checked(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $url = '/customer/orders/'.$order->id.'/changes';
        $me = $order->customer;

        // no type, text too short, bad type
        $this->actingAs($me)->post($url, ['comments' => 'short'])->assertSessionHasErrors(['type', 'comments']);
        $this->actingAs($me)->post($url, array_merge($this->data(), ['type' => 'Hack']))->assertSessionHasErrors('type');
        // the page address must be http(s)
        $this->actingAs($me)->post($url, array_merge($this->data(), ['page_url' => 'javascript:alert(1)']))->assertSessionHasErrors('page_url');
        // screenshots must be pictures, at most 5
        $this->actingAs($me)->post($url, array_merge($this->data(), ['screenshots' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('screenshots.0');
        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = UploadedFile::fake()->image('s'.$i.'.png');
        }
        $this->actingAs($me)->post($url, array_merge($this->data(), ['screenshots' => $six]))->assertSessionHasErrors('screenshots');

        $this->assertEquals(0, RevisionRequest::count());
    }

    public function test_a_customer_cannot_use_another_customers_order(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($other)->post('/customer/orders/'.$order->id.'/changes', $this->data())->assertNotFound();
        $this->assertEquals(0, RevisionRequest::count());
    }

    public function test_only_customers_reach_the_form(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);

        $this->post('/customer/orders/'.$order->id.'/changes', $this->data())->assertRedirect('/login');
        $this->actingAs($this->makeAdmin())->post('/customer/orders/'.$order->id.'/changes', $this->data())->assertRedirect();
        $this->assertEquals(0, RevisionRequest::count());
    }

    public function test_the_order_page_shows_the_form_and_the_request_with_its_status(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertSee('Report a problem or ask for a change');

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', $this->data());
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertSee('Your requests')->assertSee('Logo is too small')->assertSee('Open');
    }

    public function test_the_form_is_hidden_while_the_order_is_only_an_offer(): void
    {
        $order = $this->makeOrder(Order::OFFERED);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertDontSee('Report a problem or ask for a change');
    }

    public function test_screenshots_are_not_listed_as_order_files(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', array_merge($this->data(), [
            'screenshots' => [UploadedFile::fake()->image('error.png')],
        ]));

        $this->assertEquals(0, $order->attachments()->count());
        $this->assertEquals(1, $order->fresh()->revisionRequests()->first()->attachments()->count());
    }

    // ---------------------------------------------------------------------
    // 2. Admin
    // ---------------------------------------------------------------------

    public function test_admin_sees_the_request_with_type_and_screenshot_and_can_filter(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', array_merge($this->data(), [
            'screenshots' => [UploadedFile::fake()->image('error.png')],
        ]));
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/revisions')
            ->assertOk()->assertSee('Logo is too small')->assertSee('Design change')->assertSee('error.png');
        $this->actingAs($admin)->get('/admin/revisions?show=open')->assertSee('Logo is too small');
        $this->actingAs($admin)->get('/admin/revisions?show=resolved')->assertDontSee('Logo is too small');
        // an unknown filter value shows everything
        $this->actingAs($admin)->get('/admin/revisions?show=xyz')->assertOk()->assertSee('Logo is too small');
    }

    public function test_admin_gives_a_request_to_a_team_member(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $revision = $this->makeRevision($order);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($this->makeAdmin())->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($member))
            ->assertSessionHas('success');

        $task = Task::first();
        $this->assertEquals($revision->id, $task->revision_request_id);
        $this->assertTrue($task->has_news); // the member gets a notification
        $this->assertEquals($member->id, $task->assigned_to);
        $this->assertEquals('Assigned', $revision->fresh()->load('tasks')->statusLabel());
    }

    public function test_a_task_needs_an_active_team_member(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $revision = $this->makeRevision($order);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($this->makeAdmin())->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($customer))
            ->assertSessionHasErrors('assigned_to');
        $this->assertEquals(0, Task::count());
    }

    public function test_no_task_can_be_added_to_a_resolved_request(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $revision = $this->makeRevision($order, 'Resolved');
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($this->makeAdmin())->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($member))
            ->assertSessionHas('error');
        $this->assertEquals(0, Task::count());
    }

    public function test_admin_can_close_a_request_by_hand(): void
    {
        $revision = $this->makeRevision($this->makeOrder(Order::ADVANCE_PAID));

        $this->actingAs($this->makeAdmin())->post('/admin/revisions/'.$revision->id.'/resolve')->assertSessionHas('success');

        $this->assertEquals('Resolved', $revision->fresh()->status);
    }

    public function test_customers_and_team_members_cannot_use_the_revisions_center(): void
    {
        $revision = $this->makeRevision($this->makeOrder(Order::ADVANCE_PAID));
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        foreach ([$customer, $member] as $user) {
            $this->actingAs($user)->get('/admin/revisions')->assertRedirect();
            $this->actingAs($user)->post('/admin/revisions/'.$revision->id.'/resolve')->assertRedirect();
        }
        $this->assertEquals('Open', $revision->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 3. Team member
    // ---------------------------------------------------------------------

    public function test_the_team_member_sees_the_customers_words_and_the_screenshot(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', array_merge($this->data(), [
            'screenshots' => [UploadedFile::fake()->image('error.png')],
        ]));
        $revision = RevisionRequest::first();
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $this->actingAs($this->makeAdmin())->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($member));
        $task = Task::first();

        $this->actingAs($member)->get('/team/tasks/'.$task->id)
            ->assertOk()->assertSee('Logo is too small')->assertSee('error.png');

        // ...and may open the screenshot itself
        $file = $revision->attachments()->first();
        $this->actingAs($member)->get('/attachments/'.$file->id)->assertOk();
    }

    public function test_another_team_member_cannot_open_the_screenshot(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/changes', array_merge($this->data(), [
            'screenshots' => [UploadedFile::fake()->image('error.png')],
        ]));
        $file = RevisionRequest::first()->attachments()->first();
        $stranger = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($stranger)->get('/attachments/'.$file->id)->assertNotFound();
    }

    // ---------------------------------------------------------------------
    // 4. Closing
    // ---------------------------------------------------------------------

    public function test_the_request_is_resolved_when_all_its_tasks_are_approved(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $revision = $this->makeRevision($order);
        $admin = $this->makeAdmin();
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($admin)->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($member));
        $this->actingAs($admin)->post('/admin/revisions/'.$revision->id.'/task', $this->taskData($member));
        [$first, $second] = Task::orderBy('id')->get();

        $this->approve($admin, $first);
        $this->assertEquals('Open', $revision->fresh()->status, 'one task is still not approved');

        $this->approve($admin, $second);
        $this->assertEquals('Resolved', $revision->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function data(): array
    {
        return ['type' => 'Design change', 'comments' => 'Logo is too small on the home page.'];
    }

    private function taskData(User $member): array
    {
        return [
            'title' => 'Fix the reported problem',
            'description' => 'Look at the screenshot and fix it.',
            'due_date' => now()->addDays(5)->toDateString(),
            'assigned_to' => $member->id,
        ];
    }

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function makeOrder(string $status): Order
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
        if ($status != Order::OFFERED) {
            Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        }

        return $order;
    }

    private function makeRevision(Order $order, string $status = 'Open'): RevisionRequest
    {
        return RevisionRequest::create([
            'order_id' => $order->id,
            'type' => 'Bug',
            'comments' => 'Something is broken on the site.',
            'status' => $status,
        ]);
    }

    /** Put the task in "Submitted" with a submission, then approve it as the admin. */
    private function approve(User $admin, Task $task): void
    {
        $task->status = Task::SUBMITTED;
        $task->save();
        TaskSubmission::create([
            'task_id' => $task->id,
            'submitted_by' => $task->assigned_to,
            'note' => 'Done.',
            'work_link' => 'https://example.com/work-'.$task->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/approve')->assertSessionHas('success');
    }
}
