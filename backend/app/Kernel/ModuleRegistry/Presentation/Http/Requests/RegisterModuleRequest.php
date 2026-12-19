<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9\-_]*$/i'],
            'version' => ['required', 'string', 'max:50', 'regex:/^\d+\.\d+\.\d+(-[a-z0-9.\-]+)?$/i'],
            'enabled' => ['sometimes', 'boolean'],
            'provider_class' => ['nullable', 'string', 'max:255'],
            'dependencies' => ['sometimes', 'array'],
            'dependencies.*' => ['string', 'max:100'],
            'description' => ['nullable', 'string'],
        ];
    }
}
