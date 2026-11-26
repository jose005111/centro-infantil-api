<?php

namespace App\Http\Requests\Communication;

use App\Http\Requests\ApiFormRequest;
use App\Models\CalendarEvent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreCalendarEventRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', CalendarEvent::class);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'inicio_em' => ['required', 'date'],
            'fim_em' => [
                'nullable',
                'date',
                Rule::when($this->filled('inicio_em'), ['after_or_equal:inicio_em']),
            ],
            'local' => ['nullable', 'string', 'max:255'],
            'para_todos' => ['required', 'boolean'],
            'publicado_em' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'titulo' => 'titulo',
            'descricao' => 'descricao',
            'inicio_em' => 'data de inicio',
            'fim_em' => 'data de fim',
            'local' => 'local',
            'para_todos' => 'para todos',
            'publicado_em' => 'data de publicacao',
        ]);
    }
}
