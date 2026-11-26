<?php

namespace App\Actions\DailyRecords;

use App\Actions\Assessments\AssertRecordContext;
use App\Actions\Audit\RecordAudit;
use App\Enums\AttendanceStatus;
use App\Models\DailyRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveDailyRecord
{
    private const CAMPOS_OPCIONAIS = [
        'participacao',
        'comportamento',
        'alimentacao',
        'descanso',
        'actividades',
        'observacoes',
    ];

    public function __construct(
        private readonly AssertRecordContext $assertRecordContext,
        private readonly RecordAudit $recordAudit,
    ) {}

    public function execute(array $data, ?DailyRecord $record, User $actor): DailyRecord
    {
        return DB::transaction(function () use ($data, $record, $actor): DailyRecord {
            $registo = null;
            $anteriores = [];

            if ($record !== null) {
                $registo = DailyRecord::query()
                    ->whereKey($record->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = [
                    'id' => $registo->getKey(),
                    'enrollment_id' => $registo->enrollment_id,
                    'data' => $registo->data->toDateString(),
                    'presenca' => $registo->presenca->value,
                ];
            }

            $enrollmentId = (int) ($data['enrollment_id'] ?? ($registo !== null ? $registo->enrollment_id : 0));
            $matricula = Enrollment::query()
                ->whereKey($enrollmentId)
                ->lockForUpdate()
                ->firstOrFail();

            $dataRegisto = (string) ($data['data'] ?? ($registo !== null ? $registo->data->toDateString() : ''));

            $this->assertRecordContext->execute($matricula, $dataRegisto, $actor);

            $presenca = $data['presenca'] ?? ($registo !== null ? $registo->presenca : null);

            if (is_string($presenca)) {
                $presenca = AttendanceStatus::tryFrom($presenca);
            }

            if (! $presenca instanceof AttendanceStatus) {
                abort(409, 'A presenca indicada e invalida.');
            }

            if ($registo === null) {
                $registo = DailyRecord::query()
                    ->where('enrollment_id', $enrollmentId)
                    ->where('data', $dataRegisto)
                    ->lockForUpdate()
                    ->first();
            }

            $atributos = [
                'enrollment_id' => $enrollmentId,
                'data' => $dataRegisto,
                'presenca' => $presenca,
                'recorded_by' => $actor->getKey(),
            ];

            foreach (self::CAMPOS_OPCIONAIS as $campo) {
                if (array_key_exists($campo, $data)) {
                    $atributos[$campo] = $data[$campo];
                } elseif ($registo === null) {
                    $atributos[$campo] = null;
                }
            }

            if ($registo === null) {
                $registo = DailyRecord::query()->create($atributos);
            } else {
                $registo->update($atributos);
            }

            $this->recordAudit->execute('registo_diario.guardado', $registo, $anteriores, [
                'id' => $registo->getKey(),
                'enrollment_id' => $registo->enrollment_id,
                'data' => $registo->data->toDateString(),
                'presenca' => $presenca->value,
            ], $actor);

            return $registo;
        }, 3);
    }
}
