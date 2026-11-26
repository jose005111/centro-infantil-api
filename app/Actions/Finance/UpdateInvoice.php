<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateInvoice
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Invoice $invoice, array $data, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $data, $actor): Invoice {
            $target = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($target->estado === InvoiceStatus::Anulada) {
                abort(409, 'Nao e possivel alterar uma factura anulada.');
            }

            $anteriores = [];

            foreach (['data_vencimento', 'guardian_id'] as $campo) {
                if (array_key_exists($campo, $data)) {
                    $anteriores[$campo] = $target->getRawOriginal($campo);
                }
            }

            $target->update($data);

            $novos = [];

            foreach (array_keys($anteriores) as $campo) {
                $novos[$campo] = $target->getRawOriginal($campo);
            }

            $this->recordAudit->execute('factura.actualizada', $target, $anteriores, $novos, $actor);

            return $target;
        }, 3);
    }
}
