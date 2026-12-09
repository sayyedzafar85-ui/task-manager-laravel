<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Responses\ApiResponse;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return ApiResponse::paginated(
            $this->projects->paginateFor($request->user(), $perPage),
            ProjectResource::class,
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projects->create($request->user(), $request->validated());

        return ApiResponse::created(new ProjectResource($project), 'Project created.');
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        return ApiResponse::success(new ProjectResource($this->projects->loadDetails($project, $request->user())));
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $project = $this->projects->update($project, $request->validated());

        return ApiResponse::success(new ProjectResource($project), 'Project updated.');
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->projects->delete($project);

        return ApiResponse::success(null, 'Project deleted.');
    }
}
