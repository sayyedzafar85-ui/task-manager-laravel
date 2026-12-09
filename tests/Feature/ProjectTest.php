<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->create();
    }

    public function test_admin_creates_a_project(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/projects', ['name' => 'CRM Migration', 'description' => 'Move to the new CRM'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'CRM Migration')
            ->assertJsonPath('data.created_by.id', $this->admin->id)
            ->assertJsonPath('data.tasks_count', 0);
    }

    public function test_project_name_is_required(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/projects', [])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_user_cannot_create_update_or_delete_projects(): void
    {
        Sanctum::actingAs($this->user);
        $project = Project::factory()->create();

        $this->postJson('/api/projects', ['name' => 'Nope'])->assertForbidden()->assertJsonPath('success', false);
        $this->putJson("/api/projects/{$project->id}", ['name' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_admin_lists_every_project_with_task_counts(): void
    {
        $project = Project::factory()->create();
        Task::factory()->count(2)->for($project)->create();
        Task::factory()->for($project)->status(TaskStatus::Overdue)->create();
        Project::factory()->create();
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/projects')->assertOk()->assertJsonPath('meta.total', 2);

        $listed = collect($response->json('data'))->firstWhere('id', $project->id);
        $this->assertSame(3, $listed['tasks_count']);
        $this->assertSame(1, $listed['overdue_tasks_count']);
    }

    public function test_user_sees_only_projects_with_their_tasks(): void
    {
        $mine = Project::factory()->create();
        Task::factory()->for($mine)->create(['assigned_to' => $this->user->id]);
        Task::factory()->for($mine)->create(); // someone else's task in the same project
        Project::factory()->create();
        Sanctum::actingAs($this->user);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.tasks_count', 1);
    }

    public function test_project_details_list_only_the_users_own_tasks(): void
    {
        $project = Project::factory()->create();
        $own = Task::factory()->for($project)->create(['assigned_to' => $this->user->id]);
        Task::factory()->for($project)->create();
        Sanctum::actingAs($this->user);

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.tasks')
            ->assertJsonPath('data.tasks.0.id', $own->id)
            ->assertJsonPath('data.tasks.0.assignee.id', $this->user->id);
    }

    public function test_user_cannot_open_a_project_without_their_tasks(): void
    {
        $project = Project::factory()->create();
        Sanctum::actingAs($this->user);

        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_deleting_a_project_removes_its_tasks(): void
    {
        $project = Project::factory()->create();
        Task::factory()->count(2)->for($project)->create();
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/projects/{$project->id}")->assertOk();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_unknown_project_is_a_json_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/projects/999')
            ->assertNotFound()
            ->assertJson(['success' => false, 'message' => 'Resource not found.']);
    }
}
