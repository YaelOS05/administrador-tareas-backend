<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', 'regex:/\S/u'],
            'description' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'status' => ['required', 'string', 'max:255', 'in:Pendiente,Completada'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título es obligatorio.',
            'title.regex' => 'El título no puede contener solo espacios en blanco.',
            'priority.required' => 'La prioridad es obligatoria.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado debe ser Pendiente o Completada.',
            'due_date.after_or_equal' => 'La fecha de entrega no puede ser anterior a hoy.',
        ];
    }
}
