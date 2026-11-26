<?php

namespace App\Http\Requests\InstitutionSetting;

use App\Http\Requests\ApiFormRequest;
use App\Models\InstitutionSetting;
use Illuminate\Support\Facades\Gate;

class UpdateInstitutionSettingRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $setting = InstitutionSetting::query()->first();

        if ($setting instanceof InstitutionSetting) {
            return Gate::allows('update', $setting);
        }

        return Gate::allows('create', InstitutionSetting::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'nif' => ['sometimes', 'nullable', 'string', 'max:50'],
            'morada' => ['sometimes', 'nullable', 'string', 'max:255'],
            'telefone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'logo_caminho' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome' => 'nome',
            'nif' => 'NIF',
            'morada' => 'morada',
            'telefone' => 'telefone',
            'email' => 'email',
            'logo_caminho' => 'logotipo',
        ]);
    }
}
