<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\Caregiver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class CreateCaregiver
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            $conta = $data['conta'] ?? null;
            unset($data['conta']);
            $passwordTemporaria = null;

            if (is_array($conta)) {
                $passwordTemporaria = Str::password(16);
                $utilizador = User::query()->create([
                    'nome' => $data['nome_completo'],
                    'nome_utilizador' => $conta['nome_utilizador'],
                    'email' => $conta['email'] ?? null,
                    'telefone' => $conta['telefone'] ?? ($data['telefone'] ?? null),
                    'password' => Hash::make($passwordTemporaria),
                    'perfil' => UserProfile::Cuidadora,
                    'activo' => true,
                    'deve_alterar_password' => true,
                    'ultimo_acesso_em' => null,
                ]);
                $data['user_id'] = $utilizador->getKey();
            }

            $cuidadora = Caregiver::query()->create([
                'user_id' => $data['user_id'] ?? null,
                'nome_completo' => $data['nome_completo'],
                'numero_documento' => $data['numero_documento'] ?? null,
                'telefone' => $data['telefone'],
                'morada' => $data['morada'] ?? null,
                'funcao' => $data['funcao'],
                'activo' => (bool) ($data['activo'] ?? true),
            ]);

            $this->recordAudit->execute('cuidadora.criada', $cuidadora, [], [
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
