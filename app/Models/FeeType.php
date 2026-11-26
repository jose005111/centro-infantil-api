<?php

namespace App\Models;

use App\Enums\FeeCategory;
use App\Enums\UserProfile;
use App\Policies\FeeTypePolicy;
use Database\Factories\FeeTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $nome
 * @property FeeCategory $categoria
 * @property bool $e_mensal
 * @property bool $activo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(FeeTypePolicy::class)]
#[Fillable(['nome', 'categoria', 'e_mensal', 'activo'])]
class FeeType extends Model
{
    /** @use HasFactory<FeeTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'categoria' => FeeCategory::class,
            'e_mensal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function feePrices(): HasMany
    {
        return $this->hasMany(FeePrice::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        $query->whereRaw('1 = 0');
    }
}
