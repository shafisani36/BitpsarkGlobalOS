<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Tenancy\TenantContext;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RbacService $rbac,
    ) {}

    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'projects.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission projects.view is required.', 403);
        }

        return ProjectResource::collection(
            Project::query()->forTenant($orgId)->latest()->paginate(15)
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'projects.create')) {
            return ApiResponse::error('FORBIDDEN', 'Permission projects.create is required.', 403);
        }

        $validated = $request->validated();
        $validated['tenant_id'] = $orgId;
        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);

        $project = Project::create($validated);

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $project): ProjectResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'projects.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission projects.view is required.', 403);
        }

        $record = Project::query()->forTenant($orgId)->findOrFail($project);

        return new ProjectResource($record);
    }

    public function update(UpdateProjectRequest $request, int $project): ProjectResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'projects.update')) {
            return ApiResponse::error('FORBIDDEN', 'Permission projects.update is required.', 403);
        }

        $record = Project::query()->forTenant($orgId)->findOrFail($project);
        $record->update($request->validated());

        return new ProjectResource($record);
    }

    public function destroy(Request $request, int $project): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'projects.delete')) {
            return ApiResponse::error('FORBIDDEN', 'Permission projects.delete is required.', 403);
        }

        $record = Project::query()->forTenant($orgId)->findOrFail($project);
        $record->delete();

        return response()->json(null, 204);
    }
}
