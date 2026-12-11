<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TaskFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', 'in:todas,pendientes,completadas'],
            'priority' => ['sometimes', 'string', 'in:todas,Baja,Media,Alta'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'El filtro de estado no es válido.',
            'priority.in' => 'El filtro de prioridad no es válido.',
            'search.max' => 'La búsqueda admite máximo 255 caracteres.',
        ];
    }
}
