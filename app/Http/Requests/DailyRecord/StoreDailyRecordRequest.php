<?php

namespace App\Http\Requests\DailyRecord;

use App\Enums\AttendanceStatus;
use App\Http\Requests\ApiFormRequest;
use App\Models\DailyRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreDailyRecordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', DailyRecord::class);
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', Rule::exists('enrollments', 'id')],
            'data' => ['required', 'date'],
            'presenca' => ['required', Rule::enum(AttendanceStatus::class)],
            'participacao' => ['nullable', 'string'],
            'comportamento' => ['nullable', 'string'],
            'alimentacao' => ['nullable', 'string'],
            'descanso' => ['nullable', 'string'],
            'actividades' => ['nullable', 'string'],
            'observacoes' => ['nullable', 'string'],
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
