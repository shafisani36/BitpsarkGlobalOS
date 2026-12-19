<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Workflow\Contracts\WorkflowStepHandlerInterface;
use App\Kernel\Workflow\Domain\Enums\WorkflowState;
use App\Kernel\Workflow\Domain\Enums\WorkflowStepStatus;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowApproval;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowDefinition;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowInstance;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowStep;
use App\Shared\Support\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class WorkflowEngine
{
    /** @var array<string, WorkflowStepHandlerInterface> */
    private array $handlers = [];

    public function __construct(
        private readonly RbacService $rbac,
        private readonly AuditLogger $audit,
    ) {}

    public function registerHandler(string $handlerKey, WorkflowStepHandlerInterface $handler): void
    {
        $this->handlers[$handlerKey] = $handler;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function start(
        int $organizationId,
        string $definitionKey,
        ?int $actorUserId = null,
        array $context = [],
        ?string $businessKey = null,
    ): WorkflowInstance {
        $org = Organization::query()->findOrFail($organizationId);
        if (! $org->status->isOperational()) {
            throw new RuntimeException('Cannot start workflow for an inactive or suspended organization.');
        }

        /** @var WorkflowDefinition $definition */
        $definition = WorkflowDefinition::query()
            ->where('key', $definitionKey)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->firstOrFail();

        return DB::transaction(function () use ($organizationId, $definition, $actorUserId, $context, $businessKey): WorkflowInstance {
            $instance = WorkflowInstance::create([
                'uuid' => (string) Str::uuid(),
                'organization_id' => $organizationId,
                'workflow_definition_id' => $definition->id,
                'definition_version' => $definition->version,
                'business_key' => $businessKey,
                'state' => WorkflowState::Pending,
                'current_step_order' => 1,
                'initiated_by_user_id' => $actorUserId,
                'correlation_id' => app(RequestContext::class)->requestId(),
                'context' => $context,
            ]);

            foreach ($definition->steps as $index => $stepDef) {
                $order = $index + 1;
                WorkflowStep::create([
                    'workflow_instance_id' => $instance->id,
                    'step_order' => $order,
                    'step_key' => is_string($stepDef['key'] ?? null) ? $stepDef['key'] : "step_{$order}",
                    'handler_key' => is_string($stepDef['handler'] ?? null) ? $stepDef['handler'] : 'noop',
                    'status' => WorkflowStepStatus::Pending,
                    'idempotency_key' => "{$instance->uuid}:step:{$order}",
                    'input' => is_array($stepDef['input'] ?? null) ? $stepDef['input'] : [],
                ]);
            }

            $this->audit->record('workflow.started', $actorUserId, 'workflow_instance', (string) $instance->id, [
                'organization_id' => $organizationId,
                'definition_key' => $definition->key,
                'version' => $definition->version,
            ]);

            return $instance->load('steps');
        });
    }

    public function run(WorkflowInstance $instance): WorkflowInstance
    {
        if (! $instance->state->canTransitionTo(WorkflowState::Running)) {
            throw new InvalidArgumentException("Workflow [{$instance->id}] cannot run from state [{$instance->state->value}].");
        }

        $instance->forceFill([
            'state' => WorkflowState::Running,
            'started_at' => $instance->started_at ?? now(),
        ])->save();

        /** @var WorkflowStep[] $steps */
        $steps = $instance->steps()->get()->all();

        foreach ($steps as $step) {
            if ($step->status === WorkflowStepStatus::Completed) {
                continue;
            }

            if ($step->handler_key === 'approval') {
                $existingApproval = WorkflowApproval::query()
                    ->where('workflow_step_id', $step->id)
                    ->first();

                if ($existingApproval === null || $existingApproval->status === 'pending') {
                    if ($existingApproval === null) {
                        $input = $step->input ?? [];
                        WorkflowApproval::create([
                            'organization_id' => $instance->organization_id,
                            'workflow_instance_id' => $instance->id,
                            'workflow_step_id' => $step->id,
                            'required_permission' => is_string($input['required_permission'] ?? null) ? $input['required_permission'] : 'workflows.approve',
                            'prevent_self_approval' => (bool) ($input['prevent_self_approval'] ?? true),
                            'status' => 'pending',
                            'expires_at' => now()->addHours(48),
                        ]);
                    }

                    $step->update(['status' => WorkflowStepStatus::WaitingApproval]);
                    $instance->update([
                        'state' => WorkflowState::Waiting,
                        'current_step_order' => $step->step_order,
                    ]);

                    return $instance->fresh(['steps', 'approvals']) ?? $instance;
                }

                if ($existingApproval->status === 'approved') {
                    $step->update([
                        'status' => WorkflowStepStatus::Completed,
                        'completed_at' => now(),
                    ]);

                    continue;
                }
            }

            $handler = $this->handlers[$step->handler_key] ?? null;
            if ($handler === null) {
                return $this->failAndCompensate($instance, $step, "No handler registered for [{$step->handler_key}].");
            }

            try {
                $step->increment('attempts');
                $step->update([
                    'status' => WorkflowStepStatus::Running,
                    'started_at' => now(),
                ]);

                $output = $handler->execute($instance, $step);

                $step->update([
                    'status' => WorkflowStepStatus::Completed,
                    'output' => $output,
                    'completed_at' => now(),
                ]);
                $instance->update(['current_step_order' => $step->step_order]);
            } catch (\Throwable $e) {
                return $this->failAndCompensate($instance, $step, $e->getMessage());
            }
        }

        $instance->update([
            'state' => WorkflowState::Completed,
            'completed_at' => now(),
        ]);

        return $instance->fresh(['steps', 'approvals']) ?? $instance;
    }

    public function decideApproval(WorkflowApproval $approval, int $actorUserId, bool $approve, ?string $note = null): WorkflowInstance
    {
        if ($approval->status !== 'pending') {
            throw new RuntimeException('Approval has already been decided.');
        }

        if ($approval->expires_at !== null && $approval->expires_at->isPast()) {
            $approval->update(['status' => 'expired']);
            throw new RuntimeException('Approval request has expired.');
        }

        if (! $this->rbac->allows($actorUserId, $approval->organization_id, $approval->required_permission)) {
            throw new RuntimeException("User [{$actorUserId}] lacks permission [{$approval->required_permission}].");
        }

        /** @var WorkflowInstance $instance */
        $instance = WorkflowInstance::query()->findOrFail($approval->workflow_instance_id);

        if ($approval->prevent_self_approval && $instance->initiated_by_user_id === $actorUserId) {
            throw new RuntimeException('Self-approval is prohibited by separation-of-duties policy.');
        }

        $approval->update([
            'status' => $approve ? 'approved' : 'rejected',
            'decided_by_user_id' => $actorUserId,
            'decision_note' => $note,
            'decided_at' => now(),
        ]);

        $this->audit->record(
            $approve ? 'workflow.approval_granted' : 'workflow.approval_rejected',
            $actorUserId,
            'workflow_approval',
            (string) $approval->id,
            ['organization_id' => $approval->organization_id, 'note' => $note]
        );

        if (! $approve) {
            /** @var WorkflowStep $step */
            $step = WorkflowStep::query()->findOrFail($approval->workflow_step_id);

            return $this->failAndCompensate($instance, $step, 'Approval rejected.');
        }

        return $this->run($instance);
    }

    public function cancel(WorkflowInstance $instance, int $actorUserId): WorkflowInstance
    {
        if (! $instance->state->canTransitionTo(WorkflowState::Cancelled)) {
            throw new InvalidArgumentException("Workflow [{$instance->id}] cannot be cancelled from [{$instance->state->value}].");
        }

        $instance->update([
            'state' => WorkflowState::Cancelled,
            'completed_at' => now(),
        ]);

        $this->audit->record('workflow.cancelled', $actorUserId, 'workflow_instance', (string) $instance->id, [
            'organization_id' => $instance->organization_id,
        ]);

        return $instance;
    }

    private function failAndCompensate(WorkflowInstance $instance, WorkflowStep $failedStep, string $reason): WorkflowInstance
    {
        $failedStep->update([
            'status' => WorkflowStepStatus::Failed,
            'error_message' => $reason,
        ]);

        $instance->update([
            'state' => WorkflowState::Compensating,
            'failure_reason' => $reason,
        ]);

        /** @var WorkflowStep[] $completedSteps */
        $completedSteps = $instance->steps()
            ->where('status', WorkflowStepStatus::Completed->value)
            ->orderByDesc('step_order')
            ->get()
            ->all();

        foreach ($completedSteps as $step) {
            $handler = $this->handlers[$step->handler_key] ?? null;
            if ($handler === null) {
                continue;
            }

            try {
                $handler->compensate($instance, $step);
                $step->update(['status' => WorkflowStepStatus::Compensated]);
            } catch (\Throwable $e) {
                $instance->update([
                    'state' => WorkflowState::NeedsAttention,
                    'failure_reason' => "Compensation failed at step [{$step->step_key}]: {$e->getMessage()}",
                ]);

                return $instance->fresh(['steps', 'approvals']) ?? $instance;
            }
        }

        $instance->update([
            'state' => WorkflowState::Compensated,
            'completed_at' => now(),
        ]);

        return $instance->fresh(['steps', 'approvals']) ?? $instance;
    }
}
