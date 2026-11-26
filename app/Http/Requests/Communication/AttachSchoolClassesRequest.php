<?php

namespace App\Http\Requests\Communication;

use App\Http\Requests\ApiFormRequest;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AttachSchoolClassesRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $aviso = $this->route('announcement');

        if ($aviso instanceof Announcement) {
            return Gate::allows('attachClasses', $aviso);
        }

        $actividade = $this->route('calendarEvent');

        return $actividade instanceof CalendarEvent && Gate::allows('attachClasses', $actividade);
    }

    public function rules(): array
    {
        return [
            'school_class_ids' => ['required', 'array', 'min:1'],
            'school_class_ids.*' => ['integer', Rule::exists('school_classes', 'id')],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'min.array' => 'A lista :attribute deve ter pelo menos :min elemento.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'school_class_ids' => 'turmas',
            'school_class_ids.*' => 'turma',
        ]);
    }
}
