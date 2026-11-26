<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Actions\Documents\NextDocumentNumber;
use App\Enums\EnrollmentStatus;
use App\Enums\FeeCategory;
use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\GuardianStudent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class GenerateTuitions
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly NextDocumentNumber $nextDocumentNumber,
        private readonly ResolveFeePrice $resolveFeePrice
    ) {}

    public function execute(?int $academicYearId, ?string $mesReferencia, User $actor): array
    {
        return DB::transaction(function () use ($academicYearId, $mesReferencia, $actor): array {
            $ano = $academicYearId === null
                ? AcademicYear::query()->where('activo', true)->first()
                : AcademicYear::query()->whereKey($academicYearId)->first();

            if ($ano === null) {
                abort(409, 'Nao ha ano lectivo activo para gerar propinas.');
            }

            $tipoPropina = FeeType::query()
                ->where('categoria', FeeCategory::Propina->value)
                ->where('activo', true)
                ->first();

            if ($tipoPropina === null) {
                abort(409, 'Nao existe tipo de propina activo.');
            }

            $mes = Carbon::parse($mesReferencia ?? now('Africa/Luanda')->format('Y-m-01'), 'Africa/Luanda')
                ->startOfMonth();
            $chaveMes = $mes->format('Y-m');
            $dataEmissao = now('Africa/Luanda')->toDateString();
            $dataVencimento = $mes->copy()->day(10)->toDateString();
            $anoDocumento = Carbon::parse($ano->data_inicio)->year;

            $matriculas = Enrollment::query()
                ->where('academic_year_id', $ano->getKey())
                ->where('estado', EnrollmentStatus::Activa->value)
                ->with(['student', 'schoolClass.gradeLevel'])
                ->orderBy('id')
                ->get();

            $criadas = 0;
            $ignoradas = 0;

            foreach ($matriculas as $matricula) {
                $chaveCobranca = sprintf('propina:%d:%s', $matricula->getKey(), $chaveMes);

                if (InvoiceItem::query()->where('chave_cobranca', $chaveCobranca)->lockForUpdate()->exists()) {
                    $ignoradas++;

                    continue;
                }

                $preco = $this->resolveFeePrice->execute(
                    $tipoPropina,
                    $ano,
                    $matricula->schoolClass?->gradeLevel
                );

                if ($preco === null) {
                    abort(422, sprintf('Sem preco de propina para o aluno %s.', $matricula->student->nome_completo ?? $matricula->student_id));
                }

                $vinculo = GuardianStudent::query()
                    ->where('student_id', $matricula->student_id)
                    ->where('e_principal', true)
                    ->with('guardian')
                    ->first();

                if ($vinculo?->guardian === null) {
                    abort(409, sprintf('O aluno %s nao tem encarregado principal.', $matricula->student->nome_completo ?? $matricula->student_id));
                }

                $valor = MoneyCalculator::format((string) $preco->valor);
                $invoice = Invoice::query()->create([
                    'numero' => $this->nextDocumentNumber->execute($anoDocumento, 'fatura', 'FAT'),
                    'student_id' => $matricula->student_id,
                    'enrollment_id' => $matricula->getKey(),
                    'guardian_id' => $vinculo->guardian->getKey(),
                    'data_emissao' => $dataEmissao,
                    'data_vencimento' => $dataVencimento,
                    'total' => $valor,
                    'estado' => InvoiceStatus::Emitida,
                    'issued_by' => $actor->getKey(),
                ]);

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->getKey(),
                    'fee_type_id' => $tipoPropina->getKey(),
                    'descricao' => sprintf('Propina de %s', $mes->format('m/Y')),
                    'mes_referencia' => $mes->toDateString(),
                    'chave_cobranca' => $chaveCobranca,
                    'quantidade' => 1,
                    'valor_unitario' => $valor,
                    'desconto' => '0.00',
                    'multa' => '0.00',
                    'total' => $valor,
                ]);

                $this->recordAudit->execute('factura.propina_gerada', $invoice, [], [
                    'numero' => $invoice->numero,
                    'student_id' => $invoice->student_id,
                    'enrollment_id' => $invoice->enrollment_id,
                    'chave_cobranca' => $chaveCobranca,
                    'total' => $valor,
                    'data_vencimento' => $dataVencimento,
                ], $actor);

                $criadas++;
            }

            return ['criadas' => $criadas, 'ignoradas' => $ignoradas];
        }, 3);
    }
}
