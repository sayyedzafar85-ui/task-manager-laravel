<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts:
 *   admin@taskmanager.test / Admin@12345
 *   john@taskmanager.test  / User@12345
 *   sara@taskmanager.test  / User@12345
 *
 * A couple of tasks are already past their due date so the overdue
 * flow can be tried right away.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('Admin', 'admin@taskmanager.test', 'Admin@12345', Role::Admin);
        $john = $this->user('John Carter', 'john@taskmanager.test', 'User@12345', Role::User);
        $sara = $this->user('Sara Khan', 'sara@taskmanager.test', 'User@12345', Role::User);

        $website = $this->project($admin, 'Website Redesign', 'Refresh the marketing site and move it to the new CMS.');
        $crm = $this->project($admin, 'CRM Migration', 'Move customer records and pipelines to the new CRM.');
        $onboarding = $this->project($admin, 'Student Onboarding Portal', 'Self-service onboarding for new students.');

        $tasks = [
            // project, assignee, title, status, priority, due in (days)
            [$website, $john, 'Design new homepage layout', TaskStatus::InProgress, TaskPriority::High, 5],
            [$website, $sara, 'Write copy for services pages', TaskStatus::Todo, TaskPriority::Medium, 10],
            [$website, $john, 'Set up redirects from old URLs', TaskStatus::Todo, TaskPriority::Low, -2],
            [$website, $sara, 'Compress and upload images', TaskStatus::Done, TaskPriority::Low, -4],
            [$crm, $john, 'Export contacts from old CRM', TaskStatus::Done, TaskPriority::High, -6],
            [$crm, $sara, 'Map custom fields', TaskStatus::InProgress, TaskPriority::High, -1],
            [$crm, $john, 'Train sales team on new CRM', TaskStatus::Todo, TaskPriority::Medium, 14],
            [$onboarding, $sara, 'Draft onboarding checklist', TaskStatus::Todo, TaskPriority::Medium, 7],
            [$onboarding, $john, 'Build document upload form', TaskStatus::Todo, TaskPriority::High, 3],
        ];

        foreach ($tasks as [$project, $assignee, $title, $status, $priority, $dueInDays]) {
            Task::factory()->create([
                'project_id' => $project->id,
                'assigned_to' => $assignee->id,
                'created_by' => $admin->id,
                'title' => $title,
                'description' => "{$title} for the {$project->name} project.",
                'status' => $status,
                'priority' => $priority,
                'due_date' => now()->addDays($dueInDays)->toDateString(),
            ]);
        }
    }

    private function user(string $name, string $email, string $password, Role $role): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);
    }

    private function project(User $admin, string $name, string $description): Project
    {
        return Project::factory()->create([
            'name' => $name,
            'description' => $description,
            'created_by' => $admin->id,
        ]);
    }
}
