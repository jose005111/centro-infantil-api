<?php

namespace App\Actions\Assessments;

use App\Enums\EnrollmentStatus;
use App\Enums\UserProfile;
use App\Models\CaregiverSchoolClass;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AssertRecordContext
{
    private const MENSAGEM_CONTEXTO = 'A data nao coincide com a presenca e a atribuicao do aluno.';

    public function execute(Enrollment $enrollment, string $data, User $actor): void
    {
        $matricula = Enrollment::query()
            ->whereKey($enrollment->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($data < $matricula->data_matricula->toDateString()) {
            abort(409, self::MENSAGEM_CONTEXTO);
        }

        if ($matricula->estado !== EnrollmentStatus::Activa || $matricula->school_class_id === null) {
            abort(409, self::MENSAGEM_CONTEXTO);
        }

        $historico = EnrollmentClassHistory::query()
            ->where('enrollment_id', $matricula->getKey())
            ->where('data_inicio', '<=', $data)
            ->where(function (Builder $query) use ($data): void {
                $query->whereNull('data_fim')
                    ->orWhere('data_fim', '>', $data);
            })
            ->lockForUpdate()
            ->exists();

        if (! $historico) {
            abort(409, self::MENSAGEM_CONTEXTO);
        }

        if ($actor->perfil !== UserProfile::Cuidadora) {
            return;
        }

        $atribuicao = CaregiverSchoolClass::query()
            ->where('school_class_id', $matricula->school_class_id)
            ->where('data_inicio', '<=', $data)
            ->where(function (Builder $query) use ($data): void {
                $query->whereNull('data_fim')
                    ->orWhere('data_fim', '>', $data);
            })
            ->whereHas('caregiver', function (Builder $query) use ($actor): void {
                $query->where('user_id', $actor->getKey());
            })
            ->lockForUpdate()
            ->exists();

        if (! $atribuicao) {
            abort(409, self::MENSAGEM_CONTEXTO);
        }
    }
}
