<?php

namespace App\Http\Requests\AcademicRecord;

use App\Http\Requests\ApiFormRequest;
use App\Models\AcademicRecord;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Gate;

class UpdateAcademicRecordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        if (! $enrollment instanceof Enrollment) {
            return false;
        }

        $registo = AcademicRecord::query()->where('enrollment_id', $enrollment->getKey())->first();

        return $registo !== null
            ? Gate::allows('update', $registo)
            : Gate::allows('create', AcademicRecord::class);
    }

    public function rules(): array
    {
        return [
            'necessidades_especiais' => ['sometimes', 'nullable', 'string'],
            'observacoes_gerais' => ['sometimes', 'nullable', 'string'],
            'parecer_final' => ['sometimes', 'nullable', 'string'],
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
