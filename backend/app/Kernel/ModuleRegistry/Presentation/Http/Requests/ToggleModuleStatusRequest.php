<?php

namespace App\Kernel\ModuleRegistry\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleModuleStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }
}
