<?php

declare(strict_types=1);

namespace App\Modules\CRM\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\CRM\Application\Customers\Commands\CreateCustomerCommand;
use App\Modules\CRM\Application\Customers\Queries\GetCustomerQuery;
use App\Modules\CRM\Application\Services\CustomerService;
use App\Modules\CRM\Domain\Customer\Exceptions\CustomerNotFoundException;
use App\Modules\CRM\Presentation\Http\Requests\StoreCustomerRequest;
use App\Modules\CRM\Presentation\Http\Resources\CustomerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $service,
        private readonly RbacService $rbac,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'crm.customers.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission crm.customers.view is required.', 403);
        }

        return CustomerResource::collection($this->service->list());
    }

    public function show(Request $request, int $id): CustomerResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'crm.customers.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission crm.customers.view is required.', 403);
        }

        try {
            return new CustomerResource($this->service->find(new GetCustomerQuery($id)));
        } catch (CustomerNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'crm.customers.create')) {
            return ApiResponse::error('FORBIDDEN', 'Permission crm.customers.create is required.', 403);
        }

        $validated = $request->validated();

        $dto = $this->service->create(new CreateCustomerCommand(
            name: $validated['name'],
            email: $validated['email'],
            company: $validated['company'] ?? null,
        ));

        return (new CustomerResource($dto))
            ->response()
            ->setStatusCode(201);
    }
}
