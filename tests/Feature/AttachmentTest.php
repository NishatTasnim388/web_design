<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Files the customer attaches to an order's requirements (PDF, Word, pictures).
 *
 *   1. Upload     allowed types and sizes, at most 5 files
 *   2. Who sees   the customer who owns the order, the admin, and a team member with a task on it
 *   3. Cleanup    deleting an order also deletes its files
 *
 * Storage::fake('local'): files go to a temporary test folder, never to the real storage folder.
 */
class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    // ---------------------------------------------------------------------
    // 1. Upload
    // ---------------------------------------------------------------------

    public function test_customer_can_attach_pdf_word_and_picture_files(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        $this->actingAs($customer)->post('/customer/orders', $this->orderData([
            UploadedFile::fake()->create('brief.pdf', 200, 'application/pdf'),
            UploadedFile::fake()->create('content.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            UploadedFile::fake()->create('logo.png', 30, 'image/png'),
        ]))->assertSessionHas('success');

        $order = Order::first();
        $this->assertEquals(3, $order->attachments()->count());

        $pdf = $order->attachments()->where('original_name', 'brief.pdf')->first();
        $this->assertEquals('application/pdf', $pdf->mime_type);
        $this->assertEquals($customer->id, $pdf->uploaded_by);
        $this->assertStringStartsWith('order-attachments/'.$order->id.'/', $pdf->path);
        Storage::disk('local')->assertExists($pdf->path);
    }

    public function test_an_order_without_files_still_works(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        $this->actingAs($customer)->post('/customer/orders', $this->orderData())->assertSessionHas('success');

        $this->assertEquals(1, Order::count());
        $this->assertEquals(0, OrderAttachment::count());
    }

    public function test_other_file_types_are_refused(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        foreach (['virus.exe', 'archive.zip', 'page.html', 'notes.txt'] as $name) {
            $this->actingAs($customer)
                ->post('/customer/orders', $this->orderData([UploadedFile::fake()->create($name, 10)]))
                ->assertSessionHasErrors('attachments.0');
        }

        $this->assertEquals(0, Order::count());
        $this->assertEquals(0, OrderAttachment::count());
    }

    public function test_a_file_over_10_mb_is_refused(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);

        $this->actingAs($customer)
            ->post('/customer/orders', $this->orderData([UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')]))
            ->assertSessionHasErrors('attachments.0');

        $this->assertEquals(0, Order::count());
    }

    public function test_at_most_5_files(): void
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $files = [];
        for ($i = 1; $i <= 6; $i++) {
            $files[] = UploadedFile::fake()->create('page'.$i.'.pdf', 10, 'application/pdf');
        }

        $this->actingAs($customer)
            ->post('/customer/orders', $this->orderData($files))
            ->assertSessionHasErrors('attachments');

        $this->assertEquals(0, Order::count());
    }

    // ---------------------------------------------------------------------
    // 2. Who can open a file
    // ---------------------------------------------------------------------

    public function test_the_customer_and_the_admin_can_open_the_file(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');

        $this->actingAs($order->customer)->get('/attachments/'.$file->id)->assertOk();
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->get('/attachments/'.$file->id)->assertOk();
    }

    public function test_a_team_member_with_a_task_on_the_order_can_open_the_file(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);
        $this->giveTask($order, $member);

        $this->actingAs($member)->get('/attachments/'.$file->id)->assertOk();
    }

    public function test_nobody_else_can_open_the_file(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');

        // Another customer, and a team member who has no task on this order: 404
        $this->actingAs($this->makeUser(User::ROLE_CUSTOMER))->get('/attachments/'.$file->id)->assertNotFound();
        $this->actingAs($this->makeUser(User::ROLE_TEAM_MEMBER))->get('/attachments/'.$file->id)->assertNotFound();
    }

    public function test_a_visitor_must_log_in_to_open_a_file(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');

        $this->get('/attachments/'.$file->id)->assertRedirect('/login');
    }

    public function test_pictures_open_in_the_browser_and_word_files_download(): void
    {
        [$order, $picture] = $this->orderWithFile('logo.png', 'image/png');
        [$order2, $word] = $this->orderWithFile('content.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $inline = $this->actingAs($admin)->get('/attachments/'.$picture->id);
        $this->assertStringStartsWith('inline', $inline->headers->get('Content-Disposition'));
        $this->assertEquals('nosniff', $inline->headers->get('X-Content-Type-Options'));

        $download = $this->actingAs($admin)->get('/attachments/'.$word->id);
        $this->assertStringStartsWith('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('content.docx', $download->headers->get('Content-Disposition'));
    }

    public function test_the_order_pages_list_the_files(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');
        $member = $this->makeUser(User::ROLE_TEAM_MEMBER);
        $task = $this->giveTask($order, $member);

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertSee('brief.pdf');
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->get('/admin/orders/'.$order->id)->assertSee('brief.pdf');
        $this->actingAs($member)->get('/team/tasks/'.$task->id)->assertSee('brief.pdf');
    }

    // ---------------------------------------------------------------------
    // 3. Cleanup
    // ---------------------------------------------------------------------

    public function test_deleting_a_cancelled_order_deletes_its_files(): void
    {
        [$order, $file] = $this->orderWithFile('brief.pdf', 'application/pdf');
        $order->status = Order::CANCELLED;
        $order->save();

        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->delete('/admin/orders/'.$order->id);

        $this->assertEquals(0, OrderAttachment::count());
        Storage::disk('local')->assertMissing($file->path);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this test file)
    // ---------------------------------------------------------------------

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function orderData(array $files = []): array
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);

        return [
            'service_id' => $service->id,
            'requirements' => 'I need a five page company website with a contact form.',
            'attachments' => $files,
        ];
    }

    /** An order (Advance Paid) with one stored file. Returns [order, attachment]. */
    private function orderWithFile(string $name, string $mime): array
    {
        $customer = $this->makeUser(User::ROLE_CUSTOMER);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);

        $path = UploadedFile::fake()->create($name, 20, $mime)->store('order-attachments/'.$order->id, 'local');
        $file = OrderAttachment::create([
            'order_id' => $order->id,
            'uploaded_by' => $customer->id,
            'original_name' => $name,
            'path' => $path,
            'mime_type' => $mime,
            'size' => 20480,
        ]);

        return [$order, $file];
    }

    private function giveTask(Order $order, User $member): Task
    {
        $project = Project::create(['order_id' => $order->id, 'title' => 'Test project', 'start_date' => now()->toDateString()]);

        return Task::create([
            'project_id' => $project->id,
            'assigned_to' => $member->id,
            'title' => 'Design the home page',
            'description' => 'Make the design.',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => Task::TO_DO,
            'progress' => 0,
        ]);
    }
}
