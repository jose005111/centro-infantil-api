<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\AnnouncementPolicy;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $titulo
 * @property string $conteudo
 * @property bool $para_todos
 * @property Carbon|null $publicado_em
 * @property Carbon|null $expira_em
 * @property int $created_by
 * @property Carbon|null $deleted_at
 * @property-read User|null $createdBy
 * @property-read Collection<int, SchoolClass> $schoolClasses
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(AnnouncementPolicy::class)]
#[Fillable([
    'titulo',
    'conteudo',
    'para_todos',
    'publicado_em',
    'expira_em',
    'created_by',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'para_todos' => 'boolean',
            'publicado_em' => 'datetime',
            'expira_em' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'announcement_school_class')
            ->withTimestamps();
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        match ($perfil) {
            UserProfile::Gestor->value, UserProfile::Secretaria->value => null,
            UserProfile::Cuidadora->value, UserProfile::Encarregado->value => $query->whereNotNull('publicado_em')
                ->where(function (Builder $dateQuery): void {
                    $dateQuery->whereNull('expira_em')
                        ->orWhere('expira_em', '>=', now());
                })
                ->where(function (Builder $audienceQuery) use ($user): void {
                    $audienceQuery->where('para_todos', true)
                        ->orWhereHas('schoolClasses', function (Builder $schoolClassQuery) use ($user): void {
                            SchoolClass::applyVisibleToConstraint($schoolClassQuery, $user);
                        });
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
