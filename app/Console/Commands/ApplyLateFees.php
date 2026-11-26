<?php

namespace App\Console\Commands;

use App\Actions\Finance\ApplyLateFees as ApplyLateFeesAction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

#[Signature('finance:apply-late-fees {--academic-year= : Filtrar por id do ano lectivo.}')]
#[Description('Aplica multas por atraso nas propinas em atraso.')]
class ApplyLateFees extends Command
{
    public function __construct(private readonly ApplyLateFeesAction $applyLateFees)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $academicYearId = $this->option('academic-year');

        if ($academicYearId !== null && ! is_numeric($academicYearId)) {
            $this->error('O ano lectivo tem de ser numerico.');

            return self::FAILURE;
        }

        $actor = Auth::user();

        $resultado = $this->applyLateFees->execute(
            $academicYearId === null ? null : (int) $academicYearId,
            $actor instanceof User ? $actor : null
        );

        $this->info(sprintf(
            'Facturas processadas: %d; multas aplicadas: %d.',
            $resultado['processadas'],
            $resultado['aplicadas']
        ));

        return self::SUCCESS;
    }
}
