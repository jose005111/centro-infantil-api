<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentGender;
use App\Enums\UserProfile;
use App\Policies\StudentPolicy;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $numero_processo
 * @property string $nome_completo
 * @property Carbon $data_nascimento
 * @property StudentGender $genero
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(StudentPolicy::class)]
#[Fillable([
    'numero_processo',
    'nome_completo',
    'data_nascimento',
    'genero',
    'naturalidade',
    'nacionalidade',
    'numero_documento',
    'morada',
    'foto_caminho',
    'grupo_sanguineo',
    'alergias',
    'observacoes_saude',
    'contacto_emergencia_nome',
    'contacto_emergencia_telefone',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'genero' => StudentGender::class,
        ];
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot([
                'parentesco',
                'e_principal',
                'e_responsavel_financeiro',
                'pode_levantar_aluno',
                'pode_consultar',
            ])
            ->withTimestamps();
    }

    public function guardianLinks(): HasMany
    {
        return $this->hasMany(GuardianStudent::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        match ($perfil) {
            UserProfile::Cuidadora->value => $query->whereHas('enrollments', function (Builder $enrollmentQuery) use ($user): void {
                $enrollmentQuery->where('estado', EnrollmentStatus::Activa->value)
                    ->whereHas('schoolClass', function (Builder $schoolClassQuery) use ($user): void {
                        SchoolClass::applyAssignedToConstraint($schoolClassQuery, $user);
                    });
            }),
            UserProfile::Encarregado->value => $query->whereHas('guardians', function (Builder $guardianQuery) use ($user): void {
                $guardianQuery->where('guardians.user_id', $user->getKey())
                    ->where('guardian_student.pode_consultar', true);
            }),
            default => $query->whereRaw('1 = 0'),
        };

        $query->distinct();
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        self::applyVisibleToConstraint($query, $user);
    }
}
