<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The demo data (php artisan db:seed) builds without errors and can be run twice. */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_data_has_projects_tasks_and_the_shop_demos(): void
    {
        $this->seed();
        $this->seed(); // a second time must not add anything twice

        // Every order whose work has started or is delivered has exactly one project with 3 tasks
        $inProgress = Order::whereIn('status', array_merge(Order::PROJECT_STATUSES, [Order::COMPLETED]))->count();
        $this->assertGreaterThan(0, $inProgress);
        $this->assertEquals($inProgress, Project::count());
        $this->assertEquals($inProgress * 3, Task::count());

        // Every task belongs to an active team member
        foreach (Task::with('assignee')->get() as $task) {
            $this->assertEquals(User::ROLE_TEAM_MEMBER, $task->assignee->role);
        }

        // Our own live websites have a demo link: 7 online shops (fashion, electronics, beauty, furniture, CCTV, 2 multi-vendor), 2 food ordering, 3 corporate & real estate and 2 travel
        $this->assertEquals(14, Service::whereNotNull('demo_url')->count());
    }

    public function test_the_demo_data_has_work_to_review_and_a_resolved_revision(): void
    {
        $this->seed();
        $this->seed(); // a second time must not add anything twice

        // One task is waiting for the admin's review, with its submission not reviewed yet
        $waiting = Task::where('status', Task::SUBMITTED)->get();
        $this->assertGreaterThan(0, $waiting->count());
        foreach ($waiting as $task) {
            $this->assertEquals(1, $task->submissions()->count());
            $this->assertNull($task->submissions()->first()->review_result);
        }

        // Every approved task has exactly one submission, reviewed by the admin
        foreach (Task::where('status', Task::APPROVED)->get() as $task) {
            $this->assertEquals(1, $task->submissions()->count());
            $this->assertEquals('Approved', $task->submissions()->first()->review_result);
            $this->assertEquals(User::ROLE_ADMIN, $task->submissions()->first()->reviewer->role);
        }

        // The order with a preview out has one resolved revision (not two after seeding twice)
        $this->assertEquals(1, RevisionRequest::count());
        $this->assertEquals('Resolved', RevisionRequest::first()->status);
    }
}
