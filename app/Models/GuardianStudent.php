<?php

namespace App\Models;

use App\Policies\GuardianStudentPolicy;
use Database\Factories\GuardianStudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $guardian_id
 * @property int $student_id
 * @property string $parentesco
 * @property bool $e_principal
 * @property bool $e_responsavel_financeiro
 * @property bool $pode_levantar_aluno
 * @property bool $pode_consultar
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Guardian|null $guardian
 * @property-read Student|null $student
 */
#[UsePolicy(GuardianStudentPolicy::class)]
#[Fillable([
    'guardian_id',
    'student_id',
    'parentesco',
    'e_principal',
    'e_responsavel_financeiro',
    'pode_levantar_aluno',
    'pode_consultar',
])]
#[Hidden(['principal_chave', 'financeiro_chave'])]
class GuardianStudent extends Model
{
    /** @use HasFactory<GuardianStudentFactory> */
    use HasFactory;

    protected $table = 'guardian_student';

    protected function casts(): array
    {
        return [
            'e_principal' => 'boolean',
            'e_responsavel_financeiro' => 'boolean',
            'pode_levantar_aluno' => 'boolean',
            'pode_consultar' => 'boolean',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
