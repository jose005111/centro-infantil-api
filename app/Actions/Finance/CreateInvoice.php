<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Actions\Documents\NextDocumentNumber;
use App\Enums\InvoiceStatus;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateInvoice
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly NextDocumentNumber $nextDocumentNumber,
        private readonly RebuildInvoiceStatus $rebuildInvoiceStatus
    ) {}

    public function execute(array $data, User $actor): Invoice
    {
        return DB::transaction(function () use ($data, $actor): Invoice {
            $anoDocumento = Carbon::parse($data['data_emissao'])->year;

            if (! empty($data['enrollment_id'])) {
                $matricula = Enrollment::query()->whereKey($data['enrollment_id'])->firstOrFail();

                if ((int) $matricula->student_id !== (int) $data['student_id']) {
                    throw ValidationException::withMessages([
                        'enrollment_id' => 'A matricula indicada nao pertence ao aluno.',
                    ]);
                }

                $anoDocumento = Carbon::parse($matricula->academicYear->data_inicio)->year;
            }

            $invoice = Invoice::query()->create([
                'numero' => $this->nextDocumentNumber->execute($anoDocumento, 'fatura', 'FAT'),
                'student_id' => $data['student_id'],
                'enrollment_id' => $data['enrollment_id'] ?? null,
                'guardian_id' => $data['guardian_id'],
                'data_emissao' => $data['data_emissao'],
                'data_vencimento' => $data['data_vencimento'],
                'total' => '0.00',
                'estado' => InvoiceStatus::Emitida,
                'issued_by' => $actor->getKey(),
            ]);

            $itensCriados = [];

            foreach ($data['items'] as $itemData) {
                $quantidade = (int) $itemData['quantidade'];
                $valorUnitario = MoneyCalculator::format((string) $itemData['valor_unitario']);
                $subtotal = MoneyCalculator::multiply($valorUnitario, (string) $quantidade);
                $desconto = MoneyCalculator::format((string) ($itemData['desconto'] ?? '0.00'));
                $motivoDesconto = $itemData['motivo_desconto'] ?? null;

                if ($quantidade < 1 || ! MoneyCalculator::isPositive($valorUnitario)
                    || MoneyCalculator::isGreaterThan($desconto, $subtotal)) {
                    throw ValidationException::withMessages([
                        'items' => 'Os valores do item sao invalidos.',
                    ]);
                }

                if (MoneyCalculator::isPositive($desconto) && blank($motivoDesconto)) {
                    throw ValidationException::withMessages([
                        'items' => 'O desconto so pode ser aplicado com motivo.',
                    ]);
                }

                $item = InvoiceItem::query()->create([
                    'invoice_id' => $invoice->getKey(),
                    'fee_type_id' => $itemData['fee_type_id'],
                    'descricao' => $itemData['descricao'],
                    'quantidade' => $quantidade,
                    'valor_unitario' => $valorUnitario,
                    'desconto' => $desconto,
                    'motivo_desconto' => $motivoDesconto,
                    'multa' => '0.00',
                    'total' => MoneyCalculator::subtract($subtotal, $desconto),
                ]);

                $itensCriados[] = [
                    'id' => $item->getKey(),
                    'fee_type_id' => $item->fee_type_id,
                    'total' => MoneyCalculator::format((string) $item->total),
                ];
            }

            $this->rebuildInvoiceStatus->execute($invoice);

            $this->recordAudit->execute('factura.criada', $invoice, [], [
                'numero' => $invoice->numero,
                'student_id' => $invoice->student_id,
                'guardian_id' => $invoice->guardian_id,
                'data_vencimento' => $invoice->data_vencimento->toDateString(),
                'itens' => $itensCriados,
                'total' => MoneyCalculator::format((string) $invoice->total),
            ], $actor);

            return $invoice->loadMissing('items.feeType');
        }, 3);
    }
}
