<?php

namespace App\Models;

use App\Policies\GuardianPolicy;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int|null $user_id
 * @property string $nome_completo
 * @property string|null $email
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(GuardianPolicy::class)]
#[Fillable([
    'user_id',
    'nome_completo',
    'tipo_documento',
    'numero_documento',
    'telefone',
    'telefone_alternativo',
    'email',
    'morada',
    'profissao',
    'local_trabalho',
])]
class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardianStudents(): HasMany
    {
        return $this->hasMany(GuardianStudent::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardian_student')
            ->withPivot([
                'parentesco',
                'e_principal',
                'e_responsavel_financeiro',
                'pode_levantar_aluno',
                'pode_consultar',
            ])
            ->withTimestamps();
    }
}
