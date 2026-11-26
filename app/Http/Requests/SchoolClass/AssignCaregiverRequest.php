<?php

namespace App\Http\Requests\SchoolClass;

use App\Http\Requests\ApiFormRequest;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssignCaregiverRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $turma = $this->route('schoolClass');

        return $turma instanceof SchoolClass && Gate::allows('assignCaregiver', $turma);
    }

    public function rules(): array
    {
        return [
            'caregiver_id' => ['required', 'integer', Rule::exists('caregivers', 'id')],
            'data_inicio' => ['required', 'date'],
            'e_responsavel' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'caregiver_id' => 'cuidadora',
            'data_inicio' => 'data de inicio',
            'e_responsavel' => 'responsavel pela turma',
        ]);
    }
}
