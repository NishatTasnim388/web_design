<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The mistakes found in the check of 25 December 2026. Each test failed before the fix.
 */
class WorkflowSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_website_uses_bangladesh_time(): void
    {
        $this->assertEquals('Asia/Dhaka', now()->timezoneName);
    }

    // --- The customer's request must not be forgotten ---

    public function test_no_new_preview_while_nobody_works_on_the_customers_request(): void
    {
        [$order, $project] = $this->makeProject(Order::ADVANCE_PAID, Task::APPROVED);
        $revision = RevisionRequest::create(['order_id' => $order->id, 'comments' => 'Please make the header blue.', 'status' => 'Open']);
        $admin = $this->admin();
        $send = fn () => $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://example.com/v2']);

        $send()->assertSessionHas('error');
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
        $this->assertEquals('Open', $revision->fresh()->status);
        $this->get('/admin/projects/'.$project->id)->assertOk()->assertDontSee('id="send-preview"', false);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('See the request');

        // The admin may also decide that it needs no work
        $this->post('/admin/revisions/'.$revision->id.'/resolve');
        $send()->assertSessionHas('success');
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
    }

    // --- A task that was opened again after the preview ---

    public function test_the_customer_cannot_approve_the_preview_while_a_task_is_open(): void
    {
        [$order, , $task] = $this->makeProject(Order::PREVIEW_SENT, Task::APPROVED);
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/add-work', ['note' => 'One more thing.']);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id.'/preview')
            ->assertOk()->assertSee('still working')->assertDontSee('Approve the preview');
        $this->post('/customer/orders/'.$order->id.'/approve-preview')->assertSessionHas('error');
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
        $this->get('/customer')->assertOk()->assertDontSee('Check the preview of your website');

        // The work is finished: the customer hears about it and can approve
        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'Done now.', 'work_link' => 'https://example.com/x']);
        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/approve')->assertSessionHas('success');
        $this->assertTrue(Alert::where('user_id', $order->customer_id)->where('message', 'like', '%is finished. Please check it again%')->exists());
        $this->actingAs($order->customer->fresh())->post('/customer/orders/'.$order->id.'/approve-preview');
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);
    }

    public function test_no_delivery_while_a_task_is_open(): void
    {
        [$order, , $task] = $this->makeProject(Order::FULLY_PAID, Task::IN_PROGRESS);
        $this->payment($order, Payment::TYPE_FINAL, Payment::METHOD_CASH, Payment::PAID);
        $admin = $this->admin();
        $deliver = fn () => $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'https://example.com/final']);

        $deliver()->assertSessionHas('error');
        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertDontSee('Deliver to customer')->assertSee('some tasks are not approved yet');
        $this->get('/admin')->assertOk()->assertSee('Finish the open tasks of order #'.$order->id);

        $task->update(['status' => Task::APPROVED, 'progress' => 100]);
        $deliver()->assertSessionHas('success');
        $this->assertEquals(Order::COMPLETED, $order->fresh()->status);
    }

    // --- Never pay the same step twice ---

    public function test_cash_is_refused_while_a_bkash_payment_is_not_clear(): void
    {
        [$order, $bkash] = $this->unclearBkashPayment();
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash'])->assertSessionHas('error');
        $this->assertEquals(1, $order->payments()->count());
        $this->assertEquals(Payment::PENDING, $bkash->fresh()->status);
    }

    public function test_cash_is_possible_when_bkash_says_no_money_was_taken(): void
    {
        [$order, $bkash] = $this->unclearBkashPayment();
        Http::fake(['*' => Http::response(['transactionStatus' => 'Initiated'])]);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash'])->assertSessionHas('success');
        $this->assertEquals(Payment::FAILED, $bkash->fresh()->status);
        $this->assertTrue($order->payments()->where('method', 'cash')->where('status', Payment::PENDING)->exists());
    }

    public function test_the_admin_cannot_confirm_cash_when_the_bkash_money_arrived(): void
    {
        [$order, $bkash] = $this->unclearBkashPayment();
        $cash = $this->payment($order, Payment::TYPE_ADVANCE, Payment::METHOD_CASH, Payment::PENDING);
        Http::fake(['*' => Http::response([
            'transactionStatus' => 'Completed', 'merchantInvoice' => $bkash->transaction_id, 'currency' => 'BDT', 'amount' => '6000.00',
        ])]);

        $this->actingAs($this->admin())->post('/admin/payments/'.$cash->id.'/confirm')->assertSessionHas('error');
        $this->assertEquals(Payment::PAID, $bkash->fresh()->status);
        $this->assertEquals(Payment::FAILED, $cash->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    // --- Smaller mistakes ---

    public function test_a_double_click_makes_only_one_order(): void
    {
        [$order] = $this->makeProject(Order::COMPLETED, Task::APPROVED);
        $form = ['service_id' => $order->service_id, 'requirements' => 'A website for my shop with five pages.'];

        $this->actingAs($order->customer)->post('/customer/orders', $form)->assertSessionHas('success');
        $first = Order::max('id');
        $this->post('/customer/orders', $form)->assertRedirect('/customer/orders/'.$first);
        $this->assertEquals(2, Order::count());

        // Another request, or the same one later, is a new order
        $this->post('/customer/orders', ['requirements' => 'A different website for my school.'] + $form);
        $this->assertEquals(3, Order::count());
        $this->travel(1)->minutes();
        $this->post('/customer/orders', $form);
        $this->assertEquals(4, Order::count());
    }

    public function test_no_new_task_after_the_delivery(): void
    {
        [$order, $project, $task] = $this->makeProject(Order::COMPLETED, Task::APPROVED);
        $row = ['title' => 'Late', 'description' => 'Too late.', 'due_date' => now()->addDays(3)->toDateString(), 'assigned_to' => $task->assigned_to];

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $row)->assertSessionHas('error');
        $this->get('/admin/projects/'.$project->id.'/suggest-tasks')->assertRedirect('/admin/projects/'.$project->id);
        $this->post('/admin/projects/'.$project->id.'/suggest-tasks', ['tasks' => [['selected' => 1] + $row]])->assertSessionHas('error');
        $this->get('/admin/projects/'.$project->id)->assertOk()->assertSee('This website is delivered')->assertDontSee('Suggest tasks');
        $this->assertEquals(1, Task::count());
    }

    public function test_deleting_a_task_removes_the_handed_in_files_too(): void
    {
        Storage::fake('local');
        [$order, , $task] = $this->makeProject(Order::ADVANCE_PAID, Task::IN_PROGRESS);
        $this->actingAs($task->assignee)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Done now.', 'attachments' => [UploadedFile::fake()->create('work.pdf', 10, 'application/pdf')],
        ]);
        $path = OrderAttachment::where('task_id', $task->id)->value('path');
        Storage::disk('local')->assertExists($path);

        $this->actingAs($this->admin())->delete('/admin/tasks/'.$task->id)->assertSessionHas('success');
        Storage::disk('local')->assertMissing($path);
        $this->assertEquals(0, OrderAttachment::count());
    }

    public function test_a_strange_address_gives_no_error_page(): void
    {
        [$order] = $this->makeProject(Order::ADVANCE_PAID, Task::TO_DO);

        $this->get('/reset-password/x?email[]=1')->assertOk();
        foreach (['/admin/orders?q[]=x', '/admin/projects?q[]=x', '/admin/tasks?show[]=x', '/admin/tasks'] as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
        foreach (['/customer/orders?q[]=x', '/customer/orders?payment[]=x'] as $url) {
            $this->actingAs($order->customer)->get($url)->assertOk();
        }
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** An order with a project and one task. Returns [order, project, task]. */
    private function makeProject(string $orderStatus, string $taskStatus): array
    {
        $order = $this->makeOrder($orderStatus);
        $project = Project::create(['order_id' => $order->id, 'title' => 'Project', 'start_date' => now()->toDateString()]);
        $task = Task::create([
            'project_id' => $project->id,
            'assigned_to' => User::factory()->create(['role' => User::ROLE_TEAM_MEMBER])->id,
            'title' => 'Build the pages', 'description' => 'All pages.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $taskStatus, 'progress' => $taskStatus == Task::APPROVED ? 100 : 0,
        ]);

        return [$order, $project, $task];
    }

    private function makeOrder(string $status): Order
    {
        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true])->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status, 'price' => 20000, 'deadline' => now()->addDays(30)->toDateString(),
            'preview_link' => 'https://example.com/v1',
        ]);
    }

    private function payment(Order $order, string $type, string $method, string $status, ?array $answer = null): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'type' => $type, 'method' => $method, 'status' => $status,
            'amount' => $type == Payment::TYPE_ADVANCE ? $order->advanceAmount() : $order->finalAmount(),
            'transaction_id' => 'WDC-TEST-'.$method, 'gateway_response' => $answer,
            'paid_at' => $status == Payment::PAID ? now() : null,
        ]);
    }

    /** We told bKash to take the 30%, but never heard the result. Returns [order, payment]. */
    private function unclearBkashPayment(): array
    {
        Cache::put('bkash.id_token', 'test-token', 600);
        $order = $this->makeOrder(Order::ACCEPTED);

        return [$order, $this->payment($order, Payment::TYPE_ADVANCE, Payment::METHOD_BKASH, Payment::PENDING, ['paymentId' => 'TR1', 'unconfirmed' => true])];
    }
}
