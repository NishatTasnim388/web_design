<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Day 40: the WHOLE workflow, from the order to the portfolio, through the real pages and buttons.
 * Only the SSLCOMMERZ payment page is replaced: markAsPaid() is what its success callback calls.
 *
 *   customer orders -> admin offers -> customer accepts -> 30% paid -> project + tasks
 *   -> member submits -> admin corrects, then approves -> preview sent -> customer asks for a revision
 *   -> correction task -> preview sent again -> customer approves -> 70% paid
 *   -> delivery -> portfolio
 */
class FullWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private ?string $savedImage = null;

    protected function tearDown(): void
    {
        if ($this->savedImage) {
            @unlink(public_path($this->savedImage));
        }
        parent::tearDown();
    }

    public function test_the_whole_workflow_from_order_to_portfolio(): void
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        // 1. The customer places an order
        $this->actingAs($customer)->post('/customer/orders', [
            'service_id' => $service->id,
            'requirements' => 'A website for my shop with five pages and a contact form.',
        ])->assertSessionHasNoErrors();
        $order = Order::first();
        $this->assertEquals(Order::PENDING, $order->status);

        // 2. The admin sends an offer, the customer accepts
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', [
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertEquals(Order::OFFERED, $order->fresh()->status);

        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/accept');
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);

        // 3. The 30% advance is paid
        $this->pay($order, Payment::TYPE_ADVANCE, 6000);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);

        // 4. The admin starts the project and gives a task to the team member
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/project');
        $project = $order->fresh()->project;
        $this->assertNotNull($project);

        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/tasks', [
            'title' => 'Build the pages',
            'description' => 'All five pages.',
            'due_date' => now()->addDays(10)->toDateString(),
            'assigned_to' => $member->id,
        ])->assertSessionHasNoErrors();
        $task = Task::first();

        // 5. The member works and submits; the admin sends it back once, then approves
        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/progress', ['status' => 'In Progress', 'progress' => 50]);
        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'First version.', 'work_link' => 'https://example.com/v1']);
        $this->assertEquals(Task::SUBMITTED, $task->fresh()->status);

        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/corrections', ['correction_note' => 'Fix the footer.']);
        $this->actingAs($member)->post('/team/tasks/'.$task->id.'/submit', ['note' => 'Footer fixed.', 'work_link' => 'https://example.com/v2']);
        $this->actingAs($admin)->post('/admin/tasks/'.$task->id.'/approve');
        $this->assertEquals(Task::APPROVED, $task->fresh()->status);

        // 6. The preview goes to the customer, who asks for a change
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://preview.example.com/1']);
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);

        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Please make the logo bigger.']);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);

        // 7. The admin makes a correction task; it is done and approved; the second preview goes out
        $revision = $order->revisionRequests()->first();
        $this->actingAs($admin)->post('/admin/revisions/'.$revision->id.'/task', [
            'title' => 'Bigger logo',
            'description' => 'Make the logo bigger.',
            'due_date' => now()->addDays(3)->toDateString(),
            'assigned_to' => $member->id,
        ])->assertSessionHasNoErrors();
        $fix = Task::where('title', 'Bigger logo')->first();
        $this->actingAs($member)->post('/team/tasks/'.$fix->id.'/submit', ['note' => 'Logo is bigger.', 'work_link' => 'https://example.com/v3']);
        $this->actingAs($admin)->post('/admin/tasks/'.$fix->id.'/approve');
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/send-preview', ['preview_link' => 'https://preview.example.com/2']);
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
        $this->assertEquals('Resolved', $revision->fresh()->status);

        // 8. The customer approves (and allows the portfolio), then pays the 70%
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/approve-preview', ['portfolio_permission' => '1']);
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);

        // Delivery is still locked before the full payment
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'https://example.com/final'])
            ->assertSessionHas('error');

        $this->pay($order, Payment::TYPE_FINAL, 14000);
        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);

        // 9. Delivery
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'https://example.com/final'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(Order::COMPLETED, $order->fresh()->status);
        $this->actingAs($customer)->get('/customer/orders/'.$order->id)->assertSee('https://example.com/final');

        // 10. Portfolio (the customer gave permission)
        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', [
            'title' => 'My Shop',
            'description' => 'A shop website.',
            'image' => UploadedFile::fake()->image('shop.jpg', 800, 500),
        ])->assertSessionHasNoErrors();
        $this->savedImage = PortfolioItem::first()->image;
        $this->get('/portfolio')->assertSee('My Shop');

        // At the end every stage is done and the pages still open
        $this->assertEquals(12, $order->fresh()->workflowStage());
        $this->actingAs($customer)->get('/customer')->assertOk();
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Activity history');
    }

    /** Makes a Pending payment and marks it Paid, exactly as the SSLCOMMERZ success callback does. */
    private function pay(Order $order, string $type, int $amount): void
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'type' => $type,
            'amount' => $amount,
            'status' => Payment::PENDING,
            'transaction_id' => 'WDC-'.$order->id.'-'.$type,
        ]);
        $payment->markAsPaid(['status' => 'VALID']);
    }
}
