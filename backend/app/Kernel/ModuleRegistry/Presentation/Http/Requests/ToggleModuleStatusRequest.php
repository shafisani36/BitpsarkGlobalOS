<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleModuleStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }
}
