<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectService
{
    public function paginateFor(User $user, int $perPage): LengthAwarePaginator
    {
        return Project::query()
            ->visibleTo($user)
            ->with('creator:id,name')
            ->withCount($this->taskCounts($user))
            ->latest('id')
            ->paginate($perPage);
    }

    public function create(User $admin, array $data): Project
    {
        $project = $admin->createdProjects()->create($data);

        return $project->load('creator:id,name')->loadCount($this->taskCounts($admin));
    }

    public function loadDetails(Project $project, User $user): Project
    {
        return $project
            ->load([
                'creator:id,name',
                'tasks' => fn ($query) => $query
                    ->visibleTo($user)
                    ->with('assignee:id,name,email')
                    ->orderBy('due_date')
                    ->orderBy('id'),
            ])
            ->loadCount($this->taskCounts($user));
    }

    public function update(Project $project, array $data): Project
    {
        $project->update($data);

        return $project->load('creator:id,name');
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }

    private function taskCounts(User $user): array
    {
        return [
            'tasks' => fn ($query) => $query->visibleTo($user),
            'tasks as overdue_tasks_count' => fn ($query) => $query
                ->visibleTo($user)
                ->where('status', TaskStatus::Overdue->value),
        ];
    }
}
