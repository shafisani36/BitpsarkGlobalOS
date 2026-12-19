<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Tenancy\TenantContext;
use App\Kernel\Workflow\Application\Services\WorkflowEngine;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowApproval;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowInstance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class WorkflowController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RbacService $rbac,
        private readonly WorkflowEngine $engine,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'workflows.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission workflows.view is required.', 403);
        }

        return ApiResponse::paginated(
            WorkflowInstance::query()
                ->with(['steps', 'approvals'])
                ->where('organization_id', $orgId)
                ->latest()
                ->paginate(20)
        );
    }

    public function show(Request $request, int $workflowId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'workflows.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission workflows.view is required.', 403);
        }

        $instance = WorkflowInstance::query()
            ->with(['steps', 'approvals'])
            ->where('organization_id', $orgId)
            ->findOrFail($workflowId);

        return ApiResponse::success($instance);
    }

    public function decideApproval(Request $request, int $approvalId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var WorkflowApproval $approval */
        $approval = WorkflowApproval::query()
            ->where('organization_id', $orgId)
            ->findOrFail($approvalId);

        try {
            $instance = $this->engine->decideApproval(
                approval: $approval,
                actorUserId: $user->id,
                approve: (bool) $validated['approve'],
                note: $validated['note'] ?? null,
            );

            return ApiResponse::success($instance);
        } catch (RuntimeException $e) {
            return ApiResponse::error('APPROVAL_DENIED', $e->getMessage(), 403);
        }
    }

    public function cancel(Request $request, int $workflowId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'workflows.manage')) {
            return ApiResponse::error('FORBIDDEN', 'Permission workflows.manage is required.', 403);
        }

        /** @var WorkflowInstance $instance */
        $instance = WorkflowInstance::query()
            ->where('organization_id', $orgId)
            ->findOrFail($workflowId);

        try {
            return ApiResponse::success($this->engine->cancel($instance, $user->id));
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error('INVALID_WORKFLOW_TRANSITION', $e->getMessage(), 422);
        }
    }
}
