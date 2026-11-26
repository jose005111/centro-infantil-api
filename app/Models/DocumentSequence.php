<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tipo', 'ano', 'ultimo_numero'])]
class DocumentSequence extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'ano' => 'integer',
            'ultimo_numero' => 'integer',
        ];
    }
}
