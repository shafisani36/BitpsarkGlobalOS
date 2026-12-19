<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Feature;

use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\ModuleRegistry\Application\Services\ModuleDependencyEngine;
use App\Kernel\ModuleRegistry\Application\Services\ModuleLifecycleService;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleDependencyRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleVersionRecord;
use App\Kernel\Subscription\Application\Services\SubscriptionLifecycleService;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\PlanEntitlement;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class ModuleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_dependencies_and_blocks_disabling_active_dependency(): void
    {
        $hr = ModuleRecord::create(['name' => 'hr', 'version' => '1.0.0', 'status' => 'enabled']);
        $payroll = ModuleRecord::create(['name' => 'payroll', 'version' => '1.0.0', 'status' => 'enabled']);

        $hrV1 = ModuleVersionRecord::create(['module_id' => $hr->id, 'version' => '1.0.0', 'release_status' => 'published']);
        $payrollV1 = ModuleVersionRecord::create(['module_id' => $payroll->id, 'version' => '1.0.0', 'release_status' => 'published']);

        ModuleDependencyRecord::create([
            'module_version_id' => $payrollV1->id,
            'dependency_code' => 'hr',
            'type' => 'required',
            'version_constraint' => '^1.0.0',
        ]);

        $owner = User::create([
            'name' => 'Lifecycle Owner',
            'email' => 'lifecycle@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = $this->app->make(OrganizationLifecycleService::class)->onboard($owner, 'Lifecycle Co', 'lifecycle-co');
        $plan = Plan::create(['code' => 'enterprise', 'name' => 'Enterprise', 'is_active' => true]);
        $pv = PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'price_minor' => 9900, 'currency' => 'USD', 'trial_days' => 14]);
        PlanEntitlement::create(['plan_version_id' => $pv->id, 'capability' => 'module.hr', 'type' => 'boolean', 'value' => 'true']);
        PlanEntitlement::create(['plan_version_id' => $pv->id, 'capability' => 'module.payroll', 'type' => 'boolean', 'value' => 'true']);

        $this->app->make(SubscriptionLifecycleService::class)->subscribe($org->id, $pv, $owner->id);

        /** @var ModuleDependencyEngine $engine */
        $engine = $this->app->make(ModuleDependencyEngine::class);
        $this->assertSame(['hr', 'payroll'], $engine->resolveActivationPlan($org->id, 'payroll'));

        /** @var ModuleLifecycleService $lifecycle */
        $lifecycle = $this->app->make(ModuleLifecycleService::class);
        $lifecycle->install($org->id, 'hr', $owner->id);
        $lifecycle->enable($org->id, 'hr', $owner->id);

        $lifecycle->install($org->id, 'payroll', $owner->id);
        $lifecycle->enable($org->id, 'payroll', $owner->id);

        // Disabling HR while Payroll is enabled must fail
        $this->expectException(RuntimeException::class);
        $lifecycle->disable($org->id, 'hr', $owner->id);
    }

    public function test_detects_circular_module_dependencies(): void
    {
        $a = ModuleRecord::create(['name' => 'mod-a', 'version' => '1.0.0', 'status' => 'enabled']);
        $b = ModuleRecord::create(['name' => 'mod-b', 'version' => '1.0.0', 'status' => 'enabled']);

        $aV1 = ModuleVersionRecord::create(['module_id' => $a->id, 'version' => '1.0.0', 'release_status' => 'published']);
        $bV1 = ModuleVersionRecord::create(['module_id' => $b->id, 'version' => '1.0.0', 'release_status' => 'published']);

        ModuleDependencyRecord::create(['module_version_id' => $aV1->id, 'dependency_code' => 'mod-b', 'type' => 'required', 'version_constraint' => '^1.0.0']);
        ModuleDependencyRecord::create(['module_version_id' => $bV1->id, 'dependency_code' => 'mod-a', 'type' => 'required', 'version_constraint' => '^1.0.0']);

        $owner = User::create([
            'name' => 'Cycle Owner',
            'email' => 'cycle@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $org = $this->app->make(OrganizationLifecycleService::class)->onboard($owner, 'Cycle Co', 'cycle-co');
        $plan = Plan::create(['code' => 'cycle-plan', 'name' => 'Cycle Plan', 'is_active' => true]);
        $pv = PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'price_minor' => 0, 'currency' => 'USD', 'trial_days' => 14]);
        PlanEntitlement::create(['plan_version_id' => $pv->id, 'capability' => 'module.mod-a', 'type' => 'boolean', 'value' => 'true']);
        PlanEntitlement::create(['plan_version_id' => $pv->id, 'capability' => 'module.mod-b', 'type' => 'boolean', 'value' => 'true']);
        $this->app->make(SubscriptionLifecycleService::class)->subscribe($org->id, $pv, $owner->id);

        $this->expectException(InvalidArgumentException::class);
        $this->app->make(ModuleDependencyEngine::class)->resolveActivationPlan($org->id, 'mod-a');
    }
}
