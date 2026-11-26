<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\Caregiver;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeactivateCaregiver
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Caregiver $caregiver, User $actor): void
    {
        DB::transaction(function () use ($caregiver, $actor): void {
            $cuidadora = Caregiver::query()->whereKey($caregiver->getKey())->lockForUpdate()->firstOrFail();

            $this->recordAudit->execute('cuidadora.desactivada', $cuidadora, [
                'activo' => $cuidadora->activo,
            ], [
                'activo' => false,
            ], $actor);

            $cuidadora->forceFill(['activo' => false])->save();
            $cuidadora->delete();
        }, 3);
    }
}
