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

/** The admin can attach files (a PDF brief, a design, pictures) to a task. Only the admin and that team member can open them. */
class TaskFilesTest extends TestCase
{
    use RefreshDatabase;

    private function project(): Project
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id, 'requirements' => 'A simple company website with five pages.',
            'status' => Order::ADVANCE_PAID, 'price' => 20000, 'deadline' => now()->addDays(30)->toDateString(),
        ]);

        return Project::create(['order_id' => $order->id, 'title' => 'Business Website', 'start_date' => now()->toDateString()]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function member(): User
    {
        return User::factory()->create(['role' => User::ROLE_TEAM_MEMBER, 'status' => 'active']);
    }

    private function data(User $member, array $extra = []): array
    {
        return array_merge([
            'title' => 'Build the home page', 'description' => 'Follow the brief.',
            'due_date' => now()->addDays(5)->toDateString(), 'assigned_to' => $member->id,
        ], $extra);
    }

    private function pdf(string $name = 'brief.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 200, 'application/pdf');
    }

    public function test_the_admin_can_add_a_task_with_a_pdf(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [$this->pdf()]]))
            ->assertSessionHas('success');

        $task = Task::first();
        $file = $task->attachments()->first();
        $this->assertEquals('brief.pdf', $file->original_name);
        $this->assertEquals($project->order_id, $file->order_id);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_a_task_may_have_only_a_file_and_no_text(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['description' => '', 'attachments' => [$this->pdf()]]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(1, Task::count());
        $this->actingAs($member)->get('/team/tasks/'.Task::first()->id)->assertOk()->assertSee('brief.pdf')->assertSee('Please open the attached file');
    }

    public function test_a_task_needs_text_or_a_file(): void
    {
        $project = $this->project();

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($this->member(), ['description' => '']))
            ->assertSessionHasErrors('description');

        $this->assertEquals(0, Task::count());
    }

    public function test_only_pdf_word_text_and_pictures_up_to_10_mb_are_accepted(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [UploadedFile::fake()->create('virus.exe', 10)]]))
            ->assertSessionHasErrors('attachments.0');
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf')]]))
            ->assertSessionHasErrors('attachments.0');

        $this->assertEquals(0, Task::count());
    }

    public function test_the_team_member_of_the_task_can_open_the_file(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();
        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [$this->pdf()]]));
        $file = OrderAttachment::first();

        $this->actingAs($member)->get('/attachments/'.$file->id)->assertOk();
        $this->actingAs($this->admin())->get('/attachments/'.$file->id)->assertOk();
    }

    public function test_the_customer_and_another_team_member_cannot_open_the_file(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();
        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [$this->pdf()]]));
        $file = OrderAttachment::first();

        $this->actingAs($project->order->customer)->get('/attachments/'.$file->id)->assertNotFound();
        $this->actingAs($this->member())->get('/attachments/'.$file->id)->assertNotFound();
    }

    public function test_the_customer_does_not_see_the_task_file_on_the_order_page(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($this->member(), ['attachments' => [$this->pdf('secret-internal-brief.pdf')]]));

        $this->actingAs($project->order->customer)->get('/customer/orders/'.$project->order_id)->assertOk()->assertDontSee('secret-internal-brief.pdf');
        $this->assertEquals(0, $project->order->attachments()->count());
    }

    public function test_the_admin_can_remove_a_file_and_add_another_when_editing(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => [$this->pdf('old.pdf')]]));
        $task = Task::first();
        $old = $task->attachments()->first();

        $this->actingAs($admin)->put('/admin/tasks/'.$task->id, $this->data($member, ['remove_files' => [$old->id], 'attachments' => [$this->pdf('new.pdf')]]))
            ->assertSessionHas('success');

        $this->assertEquals(['new.pdf'], $task->attachments()->pluck('original_name')->all());
        Storage::disk('local')->assertMissing($old->path);
    }

    public function test_a_task_has_at_most_five_files(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $member = $this->member();
        $files = [];
        for ($i = 1; $i <= 6; $i++) {
            $files[] = $this->pdf('file'.$i.'.pdf');
        }

        $this->actingAs($this->admin())->post('/admin/projects/'.$project->id.'/tasks', $this->data($member, ['attachments' => $files]))
            ->assertSessionHasErrors('attachments');
    }

    public function test_deleting_a_task_deletes_its_files(): void
    {
        Storage::fake('local');
        $project = $this->project();
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/projects/'.$project->id.'/tasks', $this->data($this->member(), ['attachments' => [$this->pdf()]]));
        $task = Task::first();
        $path = $task->attachments()->first()->path;

        $this->actingAs($admin)->delete('/admin/tasks/'.$task->id);

        Storage::disk('local')->assertMissing($path);
        $this->assertEquals(0, OrderAttachment::count());
    }
}
