<?php

namespace App\Http\Requests\DevelopmentArea;

use App\Http\Requests\ApiFormRequest;
use App\Models\DevelopmentArea;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateDevelopmentAreaRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $area = $this->route('developmentArea');

        return $area instanceof DevelopmentArea && Gate::allows('update', $area);
    }

    public function rules(): array
    {
        $area = $this->route('developmentArea');

        return [
            'nome' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('development_areas', 'nome')->ignore($area),
            ],
            'descricao' => ['sometimes', 'nullable', 'string'],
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
