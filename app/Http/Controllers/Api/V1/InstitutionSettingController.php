<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Settings\UpdateInstitutionSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\InstitutionSetting\UpdateInstitutionSettingRequest;
use App\Http\Resources\InstitutionSettingResource;
use App\Models\InstitutionSetting;
use App\Models\User;
use Illuminate\Http\Request;

class InstitutionSettingController extends Controller
{
    public function __construct(private readonly UpdateInstitutionSettings $updateInstitutionSettings) {}

    public function show(Request $request): InstitutionSettingResource
    {
        $setting = $this->setting();
        $this->authorize('view', $setting);

        return new InstitutionSettingResource($setting);
    }

    public function update(UpdateInstitutionSettingRequest $request): InstitutionSettingResource
    {
        $setting = $this->setting();
        $this->authorize('update', $setting);

        $updated = $this->updateInstitutionSettings->execute($setting, $request->validated(), $this->currentUser($request));

        return new InstitutionSettingResource($updated);
    }

    private function setting(): InstitutionSetting
    {
        $setting = InstitutionSetting::query()->first();

        if (! $setting instanceof InstitutionSetting) {
            abort(404, 'Recurso nao encontrado.');
        }

        return $setting;
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401, 'Nao autenticado.');
        }

        return $user;
    }
}
