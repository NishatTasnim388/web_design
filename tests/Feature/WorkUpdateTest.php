<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Showing finished work to the customer and talking about it:
 *   team member hands in work files (some only for the admin) -> admin shows chosen files to the customer
 *   -> customer answers "Looks good" / "Changes needed" -> admin sends the changes to the member,
 *   and everybody can reply below the update.
 */
class WorkUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private Order $order;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Boss Admin']);
        $this->member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'name' => 'Sadia Islam', 'status' => 'active']);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $this->order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
        $project = Project::create(['order_id' => $this->order->id, 'title' => 'Site', 'start_date' => now()->toDateString()]);
        $this->task = Task::create([
            'project_id' => $project->id, 'assigned_to' => $this->member->id, 'title' => 'UI/UX design',
            'description' => 'Design the home page.', 'due_date' => now()->addDays(5)->toDateString(),
            'status' => Task::IN_PROGRESS, 'progress' => 80,
        ]);
    }

    // 1. The team member hands in the work

    public function test_the_member_hands_in_shared_and_admin_only_files(): void
    {
        $this->actingAs($this->member)->post('/team/tasks/'.$this->task->id.'/submit', [
            'note' => 'The home page design is ready.',
            'private_note' => 'Figma password is in the PDF.',
            'attachments' => [UploadedFile::fake()->image('home-design.png')],
            'private_attachments' => [UploadedFile::fake()->create('figma-source.pdf', 50, 'application/pdf')],
        ])->assertRedirect();

        $submission = $this->task->submissions()->first();
        $this->assertNull($submission->work_link); // files alone are enough
        $this->assertEquals('Figma password is in the PDF.', $submission->private_note);
        $this->assertTrue(OrderAttachment::where('original_name', 'home-design.png')->where('admin_only', false)->where('task_submission_id', $submission->id)->exists());
        $this->assertTrue(OrderAttachment::where('original_name', 'figma-source.pdf')->where('admin_only', true)->exists());
        $this->assertEquals(Task::SUBMITTED, $this->task->fresh()->status);

        // Handed-in files are not the admin's brief files of the task
        $this->assertCount(0, $this->task->fresh()->attachments);
    }

    public function test_a_link_or_a_file_is_needed(): void
    {
        $this->actingAs($this->member)->post('/team/tasks/'.$this->task->id.'/submit', ['note' => 'Done, please check.'])
            ->assertSessionHasErrors('work_link');
    }

    // 2. The admin shows the work

    public function test_the_admin_shows_only_chosen_files_never_admin_only_or_other_tasks_files(): void
    {
        [$shared, $private] = $this->handIn();
        $otherFile = OrderAttachment::create([
            'order_id' => $this->order->id, 'task_id' => null, 'uploaded_by' => $this->order->customer_id,
            'original_name' => 'customer-brief.pdf', 'path' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 10,
        ]);

        $this->actingAs($this->admin)->post('/admin/tasks/'.$this->task->id.'/share', [
            'message' => 'The design is ready, please check it.',
            'link' => 'https://figma.com/file/abc',
            'files' => [$shared->id, $private->id, $otherFile->id], // the browser could send anything
        ])->assertRedirect();

        $update = WorkUpdate::first();
        $this->assertEquals(WorkUpdate::WAITING, $update->status);
        $this->assertEquals([$shared->id], $update->files->pluck('id')->all());
        $this->assertTrue(Alert::where('user_id', $this->order->customer_id)->where('message', 'like', '%New work to check%')->exists());
    }

    public function test_work_that_was_not_handed_in_cannot_be_shown(): void
    {
        $this->actingAs($this->admin)->post('/admin/tasks/'.$this->task->id.'/share', ['message' => 'Look'])
            ->assertSessionHas('error');
        $this->assertEquals(0, WorkUpdate::count());
    }

    // 3. The customer sees it, and only what was shared

    public function test_the_customer_sees_the_shared_work_but_nothing_admin_only(): void
    {
        [$shared, $private] = $this->handIn();
        $update = $this->share([$shared->id]);
        $customer = $this->order->customer;

        $this->actingAs($customer)->get('/customer/orders/'.$this->order->id)
            ->assertOk()
            ->assertSee('Work to check')
            ->assertSee('The design is ready, please check it.')
            ->assertSee('Waiting for your answer')
            ->assertSee(route('attachments.show', $shared), false)
            ->assertDontSee('figma-source.pdf')
            ->assertDontSee('Figma password');

        // The shared file opens, the admin-only one does not
        $this->actingAs($customer)->get('/attachments/'.$shared->id)->assertOk();
        $this->actingAs($customer)->get('/attachments/'.$private->id)->assertNotFound();
    }

    public function test_a_handed_in_file_stays_closed_to_the_customer_until_it_is_shown(): void
    {
        [$shared] = $this->handIn();

        $this->actingAs($this->order->customer)->get('/attachments/'.$shared->id)->assertNotFound();
    }

    public function test_the_admin_and_the_member_can_open_admin_only_files(): void
    {
        [, $private] = $this->handIn();

        $this->actingAs($this->admin)->get('/attachments/'.$private->id)->assertOk();
        $this->actingAs($this->member)->get('/attachments/'.$private->id)->assertOk();
    }

    // 4. The customer answers

    public function test_the_customer_says_it_looks_good(): void
    {
        [$shared] = $this->handIn();
        $update = $this->share([$shared->id]);

        $this->actingAs($this->order->customer)->post('/customer/work-updates/'.$update->id.'/answer', ['answer' => 'good'])
            ->assertRedirect();

        $this->assertEquals(WorkUpdate::LOOKS_GOOD, $update->fresh()->status);
        $this->assertTrue(Alert::where('user_id', $this->admin->id)->where('message', 'like', '%is happy with%')->exists());

        // Only one answer; more words go in a reply
        $this->actingAs($this->order->customer)->post('/customer/work-updates/'.$update->id.'/answer', ['answer' => 'changes', 'note' => 'Wait'])
            ->assertSessionHas('error');
        $this->assertEquals(WorkUpdate::LOOKS_GOOD, $update->fresh()->status);
    }

    public function test_changes_need_words_and_the_admin_sends_them_to_the_member(): void
    {
        [$shared] = $this->handIn();
        $update = $this->share([$shared->id]);
        $customer = $this->order->customer;

        $this->actingAs($customer)->post('/customer/work-updates/'.$update->id.'/answer', ['answer' => 'changes'])
            ->assertSessionHasErrors('note', null, 'answer'.$update->id);

        $this->actingAs($customer)->post('/customer/work-updates/'.$update->id.'/answer', ['answer' => 'changes', 'note' => 'Use a bigger logo.']);
        $this->assertEquals(WorkUpdate::CHANGES_NEEDED, $update->fresh()->status);
        // The member hears about it only when the admin sends it
        $this->assertStringNotContainsString('Use a bigger logo.', (string) $this->task->fresh()->news_text);

        $this->actingAs($this->admin)->post('/admin/work-updates/'.$update->id.'/forward')->assertRedirect();

        $task = $this->task->fresh();
        $this->assertEquals(Task::CORRECTION_NEEDED, $task->status);
        $this->assertStringContainsString('Use a bigger logo.', $task->correction_note);
        $this->assertTrue($task->has_news);
        $this->assertNotNull($update->fresh()->forwarded_at);
        $this->assertEquals(Task::CORRECTION_NEEDED, $task->submissions()->first()->review_result);

        // Not twice
        $this->actingAs($this->admin)->post('/admin/work-updates/'.$update->id.'/forward')->assertSessionHas('error');
    }

    public function test_another_customer_cannot_answer_or_reply(): void
    {
        [$shared] = $this->handIn();
        $update = $this->share([$shared->id]);
        $stranger = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($stranger)->post('/customer/work-updates/'.$update->id.'/answer', ['answer' => 'good'])->assertNotFound();
        $this->actingAs($stranger)->post('/work-updates/'.$update->id.'/comments', ['body' => 'Hi'])->assertNotFound();
        $this->actingAs($stranger)->get('/attachments/'.$shared->id)->assertNotFound();
    }

    // 5. The conversation

    public function test_everybody_on_the_work_can_reply_and_the_customer_sees_our_team_name(): void
    {
        [$shared] = $this->handIn();
        $update = $this->share([$shared->id]);
        $customer = $this->order->customer;

        $this->actingAs($customer)->post('/work-updates/'.$update->id.'/comments', [
            'body' => 'Can the menu be on the left?',
            'pictures' => [UploadedFile::fake()->image('menu.png')],
        ])->assertRedirect();
        $this->assertTrue(Alert::where('user_id', $this->admin->id)->where('message', 'like', '%replied about%')->exists());
        $this->assertTrue($this->task->fresh()->has_news);

        $this->actingAs($this->member)->post('/work-updates/'.$update->id.'/comments', ['body' => 'Yes, I will move it.'])->assertRedirect();
        $this->actingAs($this->admin)->post('/work-updates/'.$update->id.'/comments', ['body' => 'Done by tomorrow.'])->assertRedirect();
        $this->assertTrue(Alert::where('user_id', $customer->id)->where('message', 'like', '%New reply%')->exists());

        // The customer's picture opens for the customer and the member
        $picture = OrderAttachment::where('original_name', 'menu.png')->first();
        $this->actingAs($customer)->get('/attachments/'.$picture->id)->assertOk();
        $this->actingAs($this->member)->get('/attachments/'.$picture->id)->assertOk();

        // The customer sees "<company> team", not our people's names
        $this->actingAs($customer)->get('/customer/orders/'.$this->order->id)
            ->assertSee('Yes, I will move it.')
            ->assertSee(config('company.name').' team')
            ->assertDontSee('Sadia Islam')
            ->assertDontSee('Boss Admin');

        // The member sees the conversation on the task page, with real names
        $this->actingAs($this->member)->get('/team/tasks/'.$this->task->id)
            ->assertOk()
            ->assertSee('Shown to the customer')
            ->assertSee('Can the menu be on the left?')
            ->assertSee('Boss Admin');
    }

    public function test_a_member_of_another_task_cannot_reply(): void
    {
        [$shared] = $this->handIn();
        $update = $this->share([$shared->id]);
        $other = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);

        $this->actingAs($other)->post('/work-updates/'.$update->id.'/comments', ['body' => 'Hi'])->assertNotFound();
    }

    public function test_the_admin_project_page_shows_the_share_form_and_admin_only_files(): void
    {
        $this->handIn();

        $this->actingAs($this->admin)->get('/admin/projects/'.$this->task->project_id)
            ->assertOk()
            ->assertSee('Show this work to')
            ->assertSee('figma-source.pdf')
            ->assertSee('admin only')
            ->assertSee('Figma password is in the PDF.');
    }

    // Helper methods

    /** The member hands in one shared picture and one admin-only PDF. Gives back [shared, private]. */
    private function handIn(): array
    {
        $this->actingAs($this->member)->post('/team/tasks/'.$this->task->id.'/submit', [
            'note' => 'The home page design is ready.',
            'private_note' => 'Figma password is in the PDF.',
            'attachments' => [UploadedFile::fake()->image('home-design.png')],
            'private_attachments' => [UploadedFile::fake()->create('figma-source.pdf', 50, 'application/pdf')],
        ]);

        return [
            OrderAttachment::where('original_name', 'home-design.png')->firstOrFail(),
            OrderAttachment::where('original_name', 'figma-source.pdf')->firstOrFail(),
        ];
    }

    private function share(array $fileIds): WorkUpdate
    {
        $this->actingAs($this->admin)->post('/admin/tasks/'.$this->task->id.'/share', [
            'message' => 'The design is ready, please check it.',
            'files' => $fileIds,
        ]);

        return WorkUpdate::latest('id')->firstOrFail();
    }
}
