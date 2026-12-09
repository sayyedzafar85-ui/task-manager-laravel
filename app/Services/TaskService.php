<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class TaskService
{
    private const RELATIONS = [
        'project:id,name',
        'assignee:id,name,email',
        'creator:id,name',
        'closer:id,name',
    ];

    public function paginateFor(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        return Task::query()
            ->visibleTo($user)
            ->filter($filters)
            ->with(['project:id,name', 'assignee:id,name,email'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(User $admin, array $data): Task
    {
        $task = new Task($data);
        $task->status = TaskStatus::Todo;
        $task->created_by = $admin->id;
        $task->save();

        return $task->load(self::RELATIONS);
    }

    public function loadDetails(Task $task): Task
    {
        return $task->load(self::RELATIONS);
    }

    public function update(Task $task, array $data): Task
    {
        if ($task->status->isLocked()) {
            throw ValidationException::withMessages([
                'status' => ["This task is {$task->status->value} and can no longer be edited."],
            ]);
        }

        $task->update($data);

        return $task->load(self::RELATIONS);
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
