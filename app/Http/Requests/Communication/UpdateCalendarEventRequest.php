<?php

namespace App\Http\Requests\Communication;

use App\Http\Requests\ApiFormRequest;
use App\Models\CalendarEvent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCalendarEventRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $actividade = $this->route('calendarEvent');

        return $actividade instanceof CalendarEvent && Gate::allows('update', $actividade);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'descricao' => ['sometimes', 'nullable', 'string'],
            'inicio_em' => ['sometimes', 'required', 'date'],
            'fim_em' => [
                'sometimes',
                'nullable',
                'date',
                Rule::when($this->filled('inicio_em'), ['after_or_equal:inicio_em']),
            ],
            'local' => ['sometimes', 'nullable', 'string', 'max:255'],
            'para_todos' => ['sometimes', 'boolean'],
            'publicado_em' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $actividade = $this->route('calendarEvent');

                if (! $actividade instanceof CalendarEvent || $validator->errors()->hasAny(['inicio_em', 'fim_em'])) {
                    return;
                }

                $inicioEm = $this->filled('inicio_em') ? (string) $this->input('inicio_em') : $actividade->inicio_em->toIso8601String();
                $fimEm = $this->filled('fim_em') ? (string) $this->input('fim_em') : $actividade->fim_em?->toIso8601String();

                if ($fimEm !== null && $fimEm < $inicioEm) {
                    $validator->errors()->add('fim_em', 'A data de fim deve ser posterior ou igual a data de inicio.');
                }
            },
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
