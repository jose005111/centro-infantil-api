<?php

namespace App\Http\Requests\DevelopmentArea;

use App\Http\Requests\ApiFormRequest;
use App\Models\DevelopmentArea;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreDevelopmentAreaRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', DevelopmentArea::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('development_areas', 'nome')],
            'descricao' => ['nullable', 'string'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome' => 'nome',
            'descricao' => 'descricao',
        ]);
    }
}
