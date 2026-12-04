<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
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

        // Every order whose work has started has exactly one project with 3 tasks
        $inProgress = Order::whereIn('status', Order::PROJECT_STATUSES)->count();
        $this->assertGreaterThan(0, $inProgress);
        $this->assertEquals($inProgress, Project::count());
        $this->assertEquals($inProgress * 3, Task::count());

        // Every task belongs to an active team member
        foreach (Task::with('assignee')->get() as $task) {
            $this->assertEquals(User::ROLE_TEAM_MEMBER, $task->assignee->role);
        }

        // The four shop types have a live demo
        $this->assertEquals(4, Service::whereNotNull('demo_url')->count());
    }
}
