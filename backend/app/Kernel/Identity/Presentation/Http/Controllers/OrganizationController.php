<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $organizations = Organization::query()
            ->whereHas('memberships', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', MembershipStatus::Active->value);
            })
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'slug', 'status']);

        return ApiResponse::success($organizations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:organizations,slug'],
        ]);

        $user = $request->user();

        $organization = DB::transaction(function () use ($validated, $user) {
            $org = Organization::create([
                'uuid' => (string) Str::uuid(),
                'name' => $validated['name'],
                'slug' => $validated['slug'] ?? Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
                'status' => 'active',
                'owner_user_id' => $user->id,
            ]);

            OrganizationMembership::create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
            ]);

            return $org;
        });

        return ApiResponse::success([
            'id' => $organization->id,
            'uuid' => $organization->uuid,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'status' => $organization->status,
        ], 201);
    }
}
