<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class UpdateGuardian
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Guardian $guardian, array $data, User $actor): array
    {
        return DB::transaction(function () use ($guardian, $data, $actor): array {
            $encarregado = Guardian::query()->whereKey($guardian->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'nome_completo' => $encarregado->nome_completo,
                'telefone' => $encarregado->telefone,
                'email' => $encarregado->email,
            ];

            $conta = $data['conta'] ?? null;
            unset($data['conta']);
            $passwordTemporaria = null;

            if (is_array($conta) && $encarregado->user_id !== null) {
                $utilizador = User::query()->whereKey($encarregado->user_id)->lockForUpdate()->firstOrFail();
                $utilizador->update(array_filter([
                    'nome' => $data['nome_completo'] ?? $utilizador->nome,
                    'nome_utilizador' => $conta['nome_utilizador'] ?? $utilizador->nome_utilizador,
                    'email' => array_key_exists('email', $conta) ? $conta['email'] : $utilizador->email,
                    'telefone' => array_key_exists('telefone', $conta) ? $conta['telefone'] : $utilizador->telefone,
                ], fn (mixed $valor): bool => $valor !== null));
            } elseif (is_array($conta)) {
                $passwordTemporaria = Str::password(16);
                $utilizador = User::query()->create([
                    'nome' => $data['nome_completo'] ?? $encarregado->nome_completo,
                    'nome_utilizador' => $conta['nome_utilizador'],
                    'email' => $conta['email'] ?? null,
                    'telefone' => $conta['telefone'] ?? ($data['telefone'] ?? $encarregado->telefone),
                    'password' => Hash::make($passwordTemporaria),
                    'perfil' => UserProfile::Encarregado,
                    'activo' => true,
                    'deve_alterar_password' => true,
                    'ultimo_acesso_em' => null,
                ]);
                $data['user_id'] = $utilizador->getKey();
            }

            $encarregado->update($data);
            $encarregado->refresh();

            $this->recordAudit->execute('encarregado.actualizado', $encarregado, $anteriores, [
                'nome_completo' => $encarregado->nome_completo,
                'telefone' => $encarregado->telefone,
                'email' => $encarregado->email,
            ], $actor);

            return [
                'guardian' => $encarregado,
                'password_temporaria' => $passwordTemporaria,
            ];
        }, 3);
    }
}
