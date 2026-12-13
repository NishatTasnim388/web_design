<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 52: the two review loops and the delivery rule, run on the SEEDED demo data
 * (php artisan db:seed) with the real demo accounts, as a person would click through them.
 *
 *   Loop 1 (internal):  task Submitted -> admin sends it back -> member submits again -> admin approves
 *   Loop 2 (customer):  Preview Sent -> customer asks for changes -> correction task -> new preview -> customer approves
 *   Delivery rule:      only a Fully Paid order with a verified 70% payment can be delivered
 *
 * (FullWorkflowTest runs the same loops on freshly made data; this one proves the demo data works.)
 * The steps are written in docs/code_review_day52_review_and_delivery.md.
 */
class SeededReviewLoopsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@webdesign.test')->firstOrFail();
    }

    public function test_loop_1_a_submitted_task_is_sent_back_corrected_and_approved(): void
    {
        // The demo task waiting for the admin: the designer's "Design the main pages"
        $task = Task::where('status', Task::SUBMITTED)->firstOrFail();
        $designer = $task->assignee;
        $this->assertCount(1, $task->submissions);
        $this->assertNull($task->submissions->first()->review_result);

        // The admin sends it back with a note
        $this->actingAs($this->admin)->post('/admin/tasks/'.$task->id.'/corrections', ['correction_note' => 'Please make the header bigger.'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(Task::CORRECTION_NEEDED, $task->fresh()->status);
        $this->assertEquals('Please make the header bigger.', $task->fresh()->correction_note);

        // The designer sees the note and can work again
        $this->actingAs($designer)->get('/team/tasks/'.$task->id)->assertOk()->assertSee('Please make the header bigger.');
        $this->actingAs($designer)->post('/team/tasks/'.$task->id.'/submit', [
            'note' => 'Header is bigger now.', 'work_link' => 'https://example.com/work/v2',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(Task::SUBMITTED, $task->fresh()->status);
        $this->assertNull($task->fresh()->correction_note); // the old note is cleared

        // The admin approves the second submission
        $this->actingAs($this->admin)->post('/admin/tasks/'.$task->id.'/approve')->assertSessionHasNoErrors();
        $task = $task->fresh();
        $this->assertEquals(Task::APPROVED, $task->status);
        $this->assertEquals(100, $task->progress);

        // The history keeps both rounds, newest first: Approved, then Correction Needed
        $results = $task->submissions()->orderBy('id', 'desc')->pluck('review_result')->all();
        $this->assertEquals(['Approved', Task::CORRECTION_NEEDED], $results);
        foreach ($task->submissions as $submission) {
            $this->assertEquals($this->admin->id, $submission->reviewed_by);
        }
    }

    public function test_loop_2_the_customer_asks_for_changes_and_approves_the_second_preview(): void
    {
        // The demo order with a preview out (the customer has already had one resolved revision)
        $order = Order::where('status', Order::PREVIEW_SENT)->firstOrFail();
        $customer = $order->customer;
        $member = User::where('email', 'team@webdesign.test')->firstOrFail();
        $this->assertEquals(1, $order->revisionRequests()->where('status', 'Resolved')->count());

        // The customer asks for changes: the order goes back to development, a new request is Open
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Please change the footer colour.'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
        $open = RevisionRequest::where('order_id', $order->id)->where('status', 'Open')->firstOrFail();

        // The admin sees it and adds a correction task
        $this->actingAs($this->admin)->get('/admin/revisions')->assertOk()->assertSee('Please change the footer colour.');
        $this->actingAs($this->admin)->post('/admin/revisions/'.$open->id.'/task', [
            'title' => 'Change the footer colour', 'description' => 'Use the brand blue.',
            'due_date' => now()->addDays(3)->toDateString(), 'assigned_to' => $member->id,
        ])->assertSessionHasNoErrors();
        $project = $order->project;
        $task = $project->tasks()->where('title', 'Change the footer colour')->firstOrFail();

        // The new task blocks the next preview until it is approved
        $this->assertFalse($project->fresh()->canSendPreview());
        $this->actingAs($this->admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://example.com/p2'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);

        // The member does it, the admin approves
        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'Footer is blue.', 'work_link' => 'https://example.com/work/footer']);
        $this->actingAs($this->admin)->post('/admin/tasks/'.$task->id.'/approve');
        $this->assertTrue($project->fresh()->canSendPreview());

        // The second preview: the Open request becomes Resolved
        $this->actingAs($this->admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://example.com/p2'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
        $this->assertEquals(0, $order->revisionRequests()->where('status', 'Open')->count());
        $this->assertEquals(2, $order->revisionRequests()->where('status', 'Resolved')->count());

        // The customer is happy this time
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/approve-preview', ['portfolio_permission' => 1])
            ->assertSessionHasNoErrors();
        $order = $order->fresh();
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->status);
        $this->assertTrue($order->portfolio_permission);
    }

    public function test_the_delivery_rule_on_the_demo_orders(): void
    {
        $fullyPaid = Order::where('status', Order::FULLY_PAID)->firstOrFail();
        $previewSent = Order::where('status', Order::PREVIEW_SENT)->firstOrFail();

        // 1. A preview-stage order cannot be delivered
        $this->actingAs($this->admin)->post('/admin/orders/'.$previewSent->id.'/deliver', ['delivery_link' => 'https://example.com/final'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::PREVIEW_SENT, $previewSent->fresh()->status);

        // 2. "Fully Paid" without a verified 70% payment is not enough
        $final = $fullyPaid->payments()->where('type', Payment::TYPE_FINAL)->firstOrFail();
        $this->assertEquals(Payment::PAID, $final->status);
        $final->update(['status' => Payment::PENDING]);
        $this->actingAs($this->admin)->post('/admin/orders/'.$fullyPaid->id.'/deliver', ['delivery_link' => 'https://example.com/final'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::FULLY_PAID, $fullyPaid->fresh()->status);

        // 3. With the verified payment the admin delivers; the customer then sees the link
        $final->update(['status' => Payment::PAID]);
        $this->actingAs($this->admin)->post('/admin/orders/'.$fullyPaid->id.'/deliver', ['delivery_link' => 'https://example.com/final'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(Order::COMPLETED, $fullyPaid->fresh()->status);
        $this->actingAs($fullyPaid->customer)->get('/customer/orders/'.$fullyPaid->id)->assertOk()->assertSee('https://example.com/final');

        // 4. Only once
        $this->actingAs($this->admin)->post('/admin/orders/'.$fullyPaid->id.'/deliver', ['delivery_link' => 'https://example.com/other'])
            ->assertSessionHas('error');
        $this->assertEquals('https://example.com/final', $fullyPaid->fresh()->delivery_link);
    }
}
