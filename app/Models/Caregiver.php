<?php

namespace App\Models;

use App\Enums\CaregiverFunction;
use App\Policies\CaregiverPolicy;
use Database\Factories\CaregiverFactory;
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
 * @property CaregiverFunction $funcao
 * @property bool $activo
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(CaregiverPolicy::class)]
#[Fillable([
    'user_id',
    'nome_completo',
    'numero_documento',
    'telefone',
    'morada',
    'funcao',
    'activo',
])]
class Caregiver extends Model
{
    /** @use HasFactory<CaregiverFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'funcao' => CaregiverFunction::class,
            'activo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'caregiver_school_class')
            ->withPivot(['e_responsavel', 'data_inicio', 'data_fim'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CaregiverSchoolClass::class);
    }
}
