<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\Caregiver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class UpdateCaregiver
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Caregiver $caregiver, array $data, User $actor): array
    {
        return DB::transaction(function () use ($caregiver, $data, $actor): array {
            $cuidadora = Caregiver::query()->whereKey($caregiver->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'nome_completo' => $cuidadora->nome_completo,
                'telefone' => $cuidadora->telefone,
                'funcao' => $cuidadora->funcao->value,
                'activo' => $cuidadora->activo,
            ];

            $conta = $data['conta'] ?? null;
            unset($data['conta']);
            $passwordTemporaria = null;

            if (is_array($conta) && $cuidadora->user_id !== null) {
                $utilizador = User::query()->whereKey($cuidadora->user_id)->lockForUpdate()->firstOrFail();
                $utilizador->update(array_filter([
                    'nome' => $data['nome_completo'] ?? $utilizador->nome,
                    'nome_utilizador' => $conta['nome_utilizador'] ?? $utilizador->nome_utilizador,
                    'email' => array_key_exists('email', $conta) ? $conta['email'] : $utilizador->email,
                    'telefone' => array_key_exists('telefone', $conta) ? $conta['telefone'] : $utilizador->telefone,
                ], fn (mixed $valor): bool => $valor !== null));
            } elseif (is_array($conta)) {
                $passwordTemporaria = Str::password(16);
                $utilizador = User::query()->create([
                    'nome' => $data['nome_completo'] ?? $cuidadora->nome_completo,
                    'nome_utilizador' => $conta['nome_utilizador'],
                    'email' => $conta['email'] ?? null,
                    'telefone' => $conta['telefone'] ?? ($data['telefone'] ?? $cuidadora->telefone),
                    'password' => Hash::make($passwordTemporaria),
                    'perfil' => UserProfile::Cuidadora,
                    'activo' => true,
                    'deve_alterar_password' => true,
                    'ultimo_acesso_em' => null,
                ]);
                $data['user_id'] = $utilizador->getKey();
            }

            $cuidadora->update($data);
            $cuidadora->refresh();

            $this->recordAudit->execute('cuidadora.actualizada', $cuidadora, $anteriores, [
                'nome_completo' => $cuidadora->nome_completo,
                'telefone' => $cuidadora->telefone,
                'funcao' => $cuidadora->funcao->value,
                'activo' => $cuidadora->activo,
            ], $actor);

            return [
                'caregiver' => $cuidadora,
                'password_temporaria' => $passwordTemporaria,
            ];
        }, 3);
    }
}
