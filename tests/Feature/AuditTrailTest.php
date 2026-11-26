<?php

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('auditoria remove chaves sensiveis e converte enums', function () {
    $gestor = User::factory()->gestor()->create();
    $alvo = User::factory()->encarregado()->create();

    $audit = app(RecordAudit::class)->execute(
        'teste.auditoria',
        $alvo,
        ['password' => 'antiga-secreta'],
        ['token' => 'abc.def', 'perfil' => UserProfile::Gestor],
        $gestor
    );

    expect($audit->valores_anteriores['password'])->toBe('[redacted]')
        ->and($audit->valores_novos['token'])->toBe('[redacted]')
        ->and($audit->valores_novos['perfil'])->toBe('gestor')
        ->and($audit->user_id)->toBe($gestor->id);
});

test('criacao de utilizador e auditada sem guardar a palavra-passe', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/users', [
        'nome' => 'MariaAudit',
        'nome_utilizador' => 'maria.audit',
        'password' => 'segredo-nunca-auditado',
        'password_confirmation' => 'segredo-nunca-auditado',
        'perfil' => 'encarregado',
    ])->assertCreated();

    $audit = AuditLog::query()->latest('id')->firstOrFail();
    $valores = (string) json_encode($audit->valores_novos);

    expect($audit->accao)->toBe('utilizador.criado')
        ->and($audit->auditable_type)->toBe(User::class)
        ->and($audit->valores_novos)->not->toHaveKey('password')
        ->and($valores)->not->toContain('segredo-nunca-auditado');
});

test('reposicao de palavra-passe e auditada sem guardar a temporaria', function () {
    $gestor = User::factory()->gestor()->create();
    $encarregado = User::factory()->encarregado()->create();

    $resposta = $this->actingAs($gestor, 'sanctum')
        ->postJson("/api/v1/users/{$encarregado->id}/password/reset")
        ->assertOk();

    $audit = AuditLog::query()->latest('id')->firstOrFail();
    $valores = (string) json_encode($audit->valores_novos);

    expect($audit->accao)->toBe('utilizador.password_reposta')
        ->and($valores)->not->toContain($resposta->json('password_temporaria'))
        ->and($valores)->not->toContain('password_temporaria');
});
