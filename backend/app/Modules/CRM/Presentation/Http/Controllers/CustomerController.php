<?php

declare(strict_types=1);

namespace App\Modules\CRM\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Application\Customers\Commands\CreateCustomerCommand;
use App\Modules\CRM\Application\Customers\Queries\GetCustomerQuery;
use App\Modules\CRM\Application\Services\CustomerService;
use App\Modules\CRM\Domain\Customer\Exceptions\CustomerNotFoundException;
use App\Modules\CRM\Presentation\Http\Requests\StoreCustomerRequest;
use App\Modules\CRM\Presentation\Http\Resources\CustomerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return CustomerResource::collection($this->service->list());
    }

    public function show(int $id): CustomerResource|JsonResponse
    {
        try {
            return new CustomerResource($this->service->find(new GetCustomerQuery($id)));
        } catch (CustomerNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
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
