<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\Workflow\Application\Services\WorkflowEngine;
use App\Kernel\Workflow\Contracts\WorkflowStepHandlerInterface;
use App\Kernel\Workflow\Domain\Enums\WorkflowState;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowDefinition;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowInstance;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class WorkflowEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_executes_approval_wait_resume_and_compensates_on_failure(): void
    {
        $initiator = User::create([
            'name' => 'Initiator',
            'email' => 'wf-init@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $approver = User::create([
            'name' => 'Approver',
            'email' => 'wf-approver@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = $this->app->make(OrganizationLifecycleService::class)->onboard($initiator, 'WF Org', 'wf-org');

        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $approver->id,
            'role' => 'admin',
            'status' => MembershipStatus::Active,
        ]);

        /** @var RbacService $rbac */
        $rbac = $this->app->make(RbacService::class);
        $role = $rbac->createRole($org->id, $initiator->id, 'Approver', ['workflows.approve']);
        $rbac->assignRole($org->id, $initiator->id, $approver->id, $role->id, DataScope::Organization);

        WorkflowDefinition::create([
            'key' => 'crm.deal_won',
            'version' => 1,
            'name' => 'Deal Won Onboarding',
            'is_active' => true,
            'steps' => [
                ['key' => 'reserve', 'handler' => 'test.reserve'],
                ['key' => 'approve', 'handler' => 'approval', 'input' => ['required_permission' => 'workflows.approve', 'prevent_self_approval' => true]],
                ['key' => 'finalize', 'handler' => 'test.fail'],
            ],
        ]);

        $compensated = false;
        /** @var WorkflowEngine $engine */
        $engine = $this->app->make(WorkflowEngine::class);

        $engine->registerHandler('test.reserve', new class($compensated) implements WorkflowStepHandlerInterface
        {
            public function __construct(private bool &$compensated) {}

            public function execute(WorkflowInstance $instance, WorkflowStep $step): array
            {
                return ['reserved' => true];
            }

            public function compensate(WorkflowInstance $instance, WorkflowStep $step): void
            {
                $this->compensated = true;
            }
        });

        $engine->registerHandler('test.fail', new class implements WorkflowStepHandlerInterface
        {
            public function execute(WorkflowInstance $instance, WorkflowStep $step): array
            {
                throw new RuntimeException('Downstream failure');
            }

            public function compensate(WorkflowInstance $instance, WorkflowStep $step): void {}
        });

        $instance = $engine->start($org->id, 'crm.deal_won', $initiator->id, ['deal_id' => 42]);
        $waiting = $engine->run($instance);

        $this->assertSame(WorkflowState::Waiting, $waiting->state);
        $approval = $waiting->approvals()->firstOrFail();

        // Self-approval by initiator must be rejected
        try {
            $engine->decideApproval($approval, $initiator->id, true);
            $this->fail('Expected self-approval to throw RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Self-approval', $e->getMessage());
        }

        // Approver approves -> runs step 3 -> fails -> compensates step 1
        $final = $engine->decideApproval($approval, $approver->id, true, 'Approved');

        $this->assertSame(WorkflowState::Compensated, $final->state);
        $this->assertTrue($compensated);
    }
}
