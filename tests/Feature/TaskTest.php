<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->create();
        $this->project = Project::factory()->create(['created_by' => $this->admin->id]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'project_id' => $this->project->id,
            'title' => 'Prepare sprint demo',
            'description' => 'Slides and a short live demo',
            'priority' => 'HIGH',
            'due_date' => now()->addWeek()->toDateString(),
            'assigned_to' => $this->user->id,
        ], $overrides);
    }

    public function test_admin_creates_and_assigns_a_task(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/tasks', $this->payload(['status' => 'DONE']))
            ->assertCreated()
            ->assertJsonPath('data.status', 'TODO') // status is never taken from input
            ->assertJsonPath('data.priority', 'HIGH')
            ->assertJsonPath('data.project.id', $this->project->id)
            ->assertJsonPath('data.assignee.id', $this->user->id)
            ->assertJsonPath('data.created_by.id', $this->admin->id);
    }

    public function test_task_validation(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/tasks', ['priority' => 'URGENT', 'due_date' => '10/12/2026', 'project_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'priority', 'due_date', 'project_id', 'assigned_to']);
    }

    public function test_tasks_cannot_be_assigned_to_an_admin(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/tasks', $this->payload(['assigned_to' => $this->admin->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('assigned_to');
    }

    public function test_user_cannot_create_update_or_delete_tasks(): void
    {
        $task = Task::factory()->for($this->project)->create(['assigned_to' => $this->user->id]);
        Sanctum::actingAs($this->user);

        $this->postJson('/api/tasks', $this->payload())->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Mine now'])->assertForbidden();
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
    }

    public function test_user_lists_only_their_own_tasks(): void
    {
        Task::factory()->count(2)->for($this->project)->create(['assigned_to' => $this->user->id]);
        Task::factory()->count(3)->for($this->project)->create();
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tasks')->assertOk()->assertJsonPath('meta.total', 2);

        $this->assertSame([$this->user->id], collect($response->json('data'))->pluck('assignee.id')->unique()->all());
    }

    public function test_admin_lists_all_tasks_and_filters_by_status(): void
    {
        Task::factory()->count(2)->for($this->project)->create();
        Task::factory()->for($this->project)->status(TaskStatus::Overdue)->create();
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/tasks')->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson('/api/tasks?status=OVERDUE')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/tasks?status=LATE')->assertStatus(422);
    }

    public function test_task_list_is_eager_loaded(): void
    {
        Sanctum::actingAs($this->admin);
        Task::factory()->count(2)->for($this->project)->create();
        $queriesFor = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/tasks?per_page=100')->assertOk();

            return count(DB::getQueryLog());
        };

        $withTwo = $queriesFor();
        Task::factory()->count(10)->for($this->project)->create();

        $this->assertSame($withTwo, $queriesFor(), 'Query count must not grow with the number of tasks (N+1).');
    }

    public function test_user_cannot_view_someone_elses_task(): void
    {
        $task = Task::factory()->for($this->project)->create();
        Sanctum::actingAs($this->user);

        $this->getJson("/api/tasks/{$task->id}")->assertForbidden();
    }

    public function test_admin_edits_a_task_but_not_its_status(): void
    {
        $task = Task::factory()->for($this->project)->create(['assigned_to' => $this->user->id]);
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Renamed', 'status' => 'DONE'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.status', 'TODO');
    }

    public function test_overdue_tasks_are_locked_for_editing(): void
    {
        $task = Task::factory()->for($this->project)->status(TaskStatus::Overdue)->create([
            'due_date' => now()->subDay()->toDateString(),
        ]);
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/tasks/{$task->id}", ['due_date' => now()->addWeek()->toDateString()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }
}
