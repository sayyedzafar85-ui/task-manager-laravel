<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\ListTasksRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Http\Responses\ApiResponse;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(ListTasksRequest $request): JsonResponse
    {
        $filters = Arr::except($request->validated(), ['per_page']);

        return ApiResponse::paginated(
            $this->tasks->paginateFor($request->user(), $filters, $request->perPage()),
            TaskResource::class,
        );
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->user(), $request->validated());

        return ApiResponse::created(new TaskResource($task), 'Task created and assigned.');
    }

    public function show(Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        return ApiResponse::success(new TaskResource($this->tasks->loadDetails($task)));
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task = $this->tasks->update($task, $request->validated());

        return ApiResponse::success(new TaskResource($task), 'Task updated.');
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->tasks->delete($task);

        return ApiResponse::success(null, 'Task deleted.');
    }
}
