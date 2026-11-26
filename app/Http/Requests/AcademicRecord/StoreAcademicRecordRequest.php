<?php

namespace App\Http\Requests\AcademicRecord;

use App\Http\Requests\ApiFormRequest;
use App\Models\AcademicRecord;
use Illuminate\Support\Facades\Gate;

class StoreAcademicRecordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', AcademicRecord::class);
    }

    public function rules(): array
    {
        return [
            'necessidades_especiais' => ['nullable', 'string'],
            'observacoes_gerais' => ['nullable', 'string'],
            'parecer_final' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'necessidades_especiais' => 'necessidades especiais',
            'observacoes_gerais' => 'observacoes gerais',
            'parecer_final' => 'parecer final',
        ]);
    }
}
