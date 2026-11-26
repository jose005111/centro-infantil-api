<?php

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\ApiFormRequest;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChangeEnrollmentClassRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $matricula = $this->route('enrollment');

        return $matricula instanceof Enrollment && Gate::allows('changeClass', $matricula);
    }

    public function rules(): array
    {
        return [
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')],
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'school_class_id' => 'turma destino',
            'motivo' => 'motivo',
        ]);
    }
}
