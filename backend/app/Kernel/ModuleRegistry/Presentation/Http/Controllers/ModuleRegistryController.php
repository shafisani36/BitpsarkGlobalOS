<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Kernel\ModuleRegistry\Application\Commands\RegisterModuleCommand;
use App\Kernel\ModuleRegistry\Application\Commands\ToggleModuleStatusCommand;
use App\Kernel\ModuleRegistry\Application\Queries\GetModuleByNameQuery;
use App\Kernel\ModuleRegistry\Application\Services\ModuleRegistryService;
use App\Kernel\ModuleRegistry\Domain\Exceptions\ModuleAlreadyRegisteredException;
use App\Kernel\ModuleRegistry\Domain\Exceptions\ModuleNotFoundException;
use App\Kernel\ModuleRegistry\Presentation\Http\Requests\RegisterModuleRequest;
use App\Kernel\ModuleRegistry\Presentation\Http\Requests\ToggleModuleStatusRequest;
use App\Kernel\ModuleRegistry\Presentation\Http\Resources\ModuleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ModuleRegistryController extends Controller
{
    public function __construct(
        private readonly ModuleRegistryService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $onlyEnabled = $request->boolean('enabled');

        return ModuleResource::collection($this->service->list($onlyEnabled));
    }

    public function show(string $name): ModuleResource|JsonResponse
    {
        try {
            return new ModuleResource($this->service->get(new GetModuleByNameQuery($name)));
        } catch (ModuleNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function store(RegisterModuleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $dto = $this->service->register(new RegisterModuleCommand(
                name: $validated['name'],
                version: $validated['version'],
                enabled: (bool) ($validated['enabled'] ?? true),
                providerClass: $validated['provider_class'] ?? null,
                dependencies: $validated['dependencies'] ?? [],
                description: $validated['description'] ?? null,
            ));

            return (new ModuleResource($dto))
                ->response()
                ->setStatusCode(201);
        } catch (ModuleAlreadyRegisteredException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }

    public function toggle(ToggleModuleStatusRequest $request, string $name): ModuleResource|JsonResponse
    {
        try {
            $dto = $this->service->toggle(new ToggleModuleStatusCommand(
                name: $name,
                enable: $request->boolean('enabled'),
            ));

            return new ModuleResource($dto);
        } catch (ModuleNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }
}
