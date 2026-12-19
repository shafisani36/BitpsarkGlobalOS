<?php

declare(strict_types=1);

namespace App\Modules\HR\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'module' => 'hr',
            'data' => [],
        ]);
    }
}
