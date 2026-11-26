<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

final class RecordAudit
{
    private const CHAVES_SENSIVEIS = [
        'password',
        'password_confirmation',
        'password_temporaria',
        'token',
        'api_token',
        'access_token',
        'refresh_token',
        'remember_token',
        'secret',
    ];

    public function execute(
        string $accao,
        Model $auditable,
        array $valoresAnteriores,
        array $valoresNovos,
        ?User $actor = null
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'accao' => $accao,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'valores_anteriores' => $this->sanitizar($valoresAnteriores),
            'valores_novos' => $this->sanitizar($valoresNovos),
        ]);
    }

    private function sanitizar(array $valores): array
    {
        $resultado = [];

        foreach ($valores as $chave => $valor) {
            if (in_array(strtolower((string) $chave), self::CHAVES_SENSIVEIS, true)) {
                $resultado[$chave] = '[redacted]';

                continue;
            }

            $resultado[$chave] = $this->sanitizarValor($valor);
        }

        return $resultado;
    }

    private function sanitizarValor(mixed $valor): mixed
    {
        if ($valor instanceof BackedEnum) {
            return $valor->value;
        }

        if ($valor instanceof DateTimeInterface) {
            return $valor->format(DATE_ATOM);
        }

        if ($valor instanceof Model) {
            return [
                'tipo' => $valor::class,
                'id' => $valor->getKey(),
            ];
        }

        if (is_array($valor)) {
            return $this->sanitizar($valor);
        }

        if (is_object($valor) && method_exists($valor, '__toString')) {
            return (string) $valor;
        }

        return $valor;
    }
}
