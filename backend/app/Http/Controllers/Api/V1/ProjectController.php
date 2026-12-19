<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Kernel\Tenancy\TenantContext;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return ProjectResource::collection(
            Project::query()->forTenant($this->tenantContext->id())->latest()->paginate(15)
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['tenant_id'] = $this->tenantContext->id();
        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);

        $project = Project::create($validated);

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $project): ProjectResource
    {
        $record = Project::query()->forTenant($this->tenantContext->id())->findOrFail($project);

        return new ProjectResource($record);
    }

    public function update(UpdateProjectRequest $request, int $project): ProjectResource
    {
        $record = Project::query()->forTenant($this->tenantContext->id())->findOrFail($project);
        $record->update($request->validated());

        return new ProjectResource($record);
    }

    public function destroy(int $project): JsonResponse
    {
        $record = Project::query()->forTenant($this->tenantContext->id())->findOrFail($project);
        $record->delete();

        return response()->json(null, 204);
    }
}
