<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteGuardian
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Guardian $guardian, User $actor): void
    {
        DB::transaction(function () use ($guardian, $actor): void {
            $encarregado = Guardian::query()->whereKey($guardian->getKey())->lockForUpdate()->firstOrFail();

            $this->recordAudit->execute('encarregado.removido', $encarregado, [
                'nome_completo' => $encarregado->nome_completo,
                'telefone' => $encarregado->telefone,
                'email' => $encarregado->email,
            ], [], $actor);

            $encarregado->delete();
        }, 3);
    }
}
