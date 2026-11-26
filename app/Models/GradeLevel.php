<?php

namespace App\Models;

use App\Policies\GradeLevelPolicy;
use Database\Factories\GradeLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $nome
 * @property int $ordem
 * @property bool $activo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(GradeLevelPolicy::class)]
#[Fillable(['nome', 'ordem', 'activo'])]
class GradeLevel extends Model
{
    /** @use HasFactory<GradeLevelFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function feePrices(): HasMany
    {
        return $this->hasMany(FeePrice::class);
    }

    public function lateFeeRules(): HasMany
    {
        return $this->hasMany(LateFeeRule::class);
    }
}
