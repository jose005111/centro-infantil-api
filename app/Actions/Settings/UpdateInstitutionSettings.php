<?php

namespace App\Actions\Settings;

use App\Actions\Audit\RecordAudit;
use App\Models\InstitutionSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateInstitutionSettings
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(InstitutionSetting $setting, array $data, User $actor): InstitutionSetting
    {
        return DB::transaction(function () use ($setting, $data, $actor): InstitutionSetting {
            $target = InstitutionSetting::query()->whereKey($setting->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = $this->snapshot($target);

            $target->fill($data);
            $target->save();

            $this->recordAudit->execute('instituicao.actualizada', $target, $anteriores, $this->snapshot($target), $actor);

            return $target->fresh();
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(InstitutionSetting $setting): array
    {
        return [
            'nome' => $setting->nome,
            'nif' => $setting->nif,
            'morada' => $setting->morada,
            'telefone' => $setting->telefone,
            'email' => $setting->email,
            'logo_caminho' => $setting->logo_caminho,
        ];
    }
}
