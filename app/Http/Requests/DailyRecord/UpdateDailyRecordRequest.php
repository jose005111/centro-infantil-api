<?php

namespace App\Http\Requests\DailyRecord;

use App\Enums\AttendanceStatus;
use App\Http\Requests\ApiFormRequest;
use App\Models\DailyRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateDailyRecordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $registo = $this->route('dailyRecord');

        return $registo instanceof DailyRecord && Gate::allows('update', $registo);
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['sometimes', 'required', 'integer', Rule::exists('enrollments', 'id')],
            'data' => ['sometimes', 'required', 'date'],
            'presenca' => ['sometimes', 'required', Rule::enum(AttendanceStatus::class)],
            'participacao' => ['sometimes', 'nullable', 'string'],
            'comportamento' => ['sometimes', 'nullable', 'string'],
            'alimentacao' => ['sometimes', 'nullable', 'string'],
            'descanso' => ['sometimes', 'nullable', 'string'],
            'actividades' => ['sometimes', 'nullable', 'string'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'enrollment_id' => 'matricula',
            'data' => 'data',
            'presenca' => 'presenca',
            'participacao' => 'participacao',
            'comportamento' => 'comportamento',
            'alimentacao' => 'alimentacao',
            'descanso' => 'descanso',
            'actividades' => 'actividades',
            'observacoes' => 'observacoes',
        ]);
    }
}
