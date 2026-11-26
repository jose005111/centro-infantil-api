<?php

use App\Enums\UserProfile;
use App\Models\AuditLog;
use App\Models\Caregiver;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('gestor e secretaria criam aluno, encarregado e cuidadora', function (callable $criarUtilizador) {
    $utilizador = $criarUtilizador();

    $aluno = $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/students', [
        'numero_processo' => 'PROC-2026-001',
        'nome_completo' => 'Aluno Novo',
        'data_nascimento' => '2020-05-10',
        'genero' => 'masculino',
        'contacto_emergencia_nome' => 'Responsavel de Emergencia',
        'contacto_emergencia_telefone' => '900000001',
    ])->assertCreated()->json('data');

    $encarregado = $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/guardians', [
        'nome_completo' => 'Encarregado Novo',
        'telefone' => '900000002',
    ])->assertCreated()->json('data');

    $cuidadora = $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/caregivers', [
        'nome_completo' => 'Cuidadora Nova',
        'telefone' => '900000003',
        'funcao' => 'cuidadora',
    ])->assertCreated()->json('data');

    expect($aluno['nome_completo'])->toBe('Aluno Novo')
        ->and($encarregado['nome_completo'])->toBe('Encarregado Novo')
        ->and($cuidadora['funcao'])->toBe('cuidadora');

    $this->assertDatabaseHas('students', ['id' => $aluno['id'], 'numero_processo' => 'PROC-2026-001'])
        ->assertDatabaseHas('guardians', ['id' => $encarregado['id'], 'nome_completo' => 'Encarregado Novo'])
        ->assertDatabaseHas('caregivers', ['id' => $cuidadora['id'], 'nome_completo' => 'Cuidadora Nova']);
})->with([
    'gestor' => [fn () => User::factory()->gestor()->create()],
    'secretaria' => [fn () => User::factory()->create()],
]);

test('cuidadora nao edita ficha administrativa de aluno', function () {
    $cuidadora = User::factory()->cuidadora()->create();
    $aluno = Student::factory()->comAlergias()->create(['nome_completo' => 'Aluno Original']);

    $this->actingAs($cuidadora, 'sanctum')->patchJson("/api/v1/students/{$aluno->id}", [
        'nome_completo' => 'Aluno Alterado',
    ])->assertForbidden();

    expect($aluno->fresh()->nome_completo)->toBe('Aluno Original');
});

test('encarregado nao edita aluno', function () {
    $encarregado = User::factory()->encarregado()->create();
    $aluno = Student::factory()->create(['nome_completo' => 'Aluno Original']);

    $this->actingAs($encarregado, 'sanctum')->patchJson("/api/v1/students/{$aluno->id}", [
        'alergias' => 'Alteracao indevida',
    ])->assertForbidden();

    expect($aluno->fresh()->alergias)->toBeNull();
});

test('encarregado lista e ve apenas os seus educandos com pode consultar', function () {
    $guardian = Guardian::factory()->comConta()->create();
    $educando = Student::factory()->create();
    $semPermissao = Student::factory()->create();

    GuardianStudent::factory()->for($guardian)->for($educando)->create(['pode_consultar' => true]);
    GuardianStudent::factory()->for($guardian)->for($semPermissao)->create(['pode_consultar' => false]);

    $ids = $this->actingAs($guardian->user, 'sanctum')->getJson('/api/v1/students')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toBe([$educando->id]);

    $this->actingAs($guardian->user, 'sanctum')->getJson("/api/v1/students/{$educando->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $educando->id);

    $this->actingAs($guardian->user, 'sanctum')->getJson("/api/v1/students/{$semPermissao->id}")
        ->assertNotFound();
});

test('troca de ids nao permite encarregado ver aluno de outro encarregado', function () {
    $guardian = Guardian::factory()->comConta()->create();
    $outroGuardian = Guardian::factory()->comConta()->create();
    $alunoAlheio = Student::factory()->create();

    GuardianStudent::factory()->for($outroGuardian)->for($alunoAlheio)->create(['pode_consultar' => true]);

    $this->actingAs($guardian->user, 'sanctum')->getJson("/api/v1/students/{$alunoAlheio->id}")
        ->assertNotFound();

    $this->actingAs($guardian->user, 'sanctum')->getJson('/api/v1/students')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('criar encarregado com conta devolve palavra-passe temporaria uma vez', function () {
    $gestor = User::factory()->gestor()->create();

    $resposta = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/guardians', [
        'nome_completo' => 'Encarregado Com Conta',
        'telefone' => '900000010',
        'conta' => [
            'nome_utilizador' => 'encarregado.temporario',
            'email' => 'encarregado.temporario@example.com',
        ],
    ])->assertCreated()->assertJsonStructure(['data' => ['id', 'user_id'], 'password_temporaria']);

    $password = $resposta->json('password_temporaria');
    $guardian = Guardian::findOrFail($resposta->json('data.id'));
    $utilizador = User::findOrFail($guardian->user_id);
    $auditorias = (string) AuditLog::query()->get()->toJson();

    expect($password)->not->toBeEmpty()
        ->and($utilizador->perfil)->toBe(UserProfile::Encarregado)
        ->and($utilizador->deve_alterar_password)->toBeTrue()
        ->and(Hash::check($password, $utilizador->password))->toBeTrue()
        ->and($resposta->json('data'))->not->toHaveKey('password')
        ->and($auditorias)->not->toContain($password)
        ->not->toContain('password_temporaria')
        ->not->toContain('"password"');
});

test('criar cuidadora com conta devolve palavra-passe temporaria uma vez', function () {
    $secretaria = User::factory()->create();

    $resposta = $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/caregivers', [
        'nome_completo' => 'Cuidadora Com Conta',
        'telefone' => '900000011',
        'funcao' => 'educadora',
        'conta' => [
            'nome_utilizador' => 'cuidadora.temporaria',
            'email' => 'cuidadora.temporaria@example.com',
        ],
    ])->assertCreated()->assertJsonStructure(['data' => ['id', 'user_id'], 'password_temporaria']);

    $password = $resposta->json('password_temporaria');
    $cuidadora = Caregiver::findOrFail($resposta->json('data.id'));
    $utilizador = User::findOrFail($cuidadora->user_id);
    $auditorias = (string) AuditLog::query()->get()->toJson();

    expect($password)->not->toBeEmpty()
        ->and($utilizador->perfil)->toBe(UserProfile::Cuidadora)
        ->and($utilizador->deve_alterar_password)->toBeTrue()
        ->and(Hash::check($password, $utilizador->password))->toBeTrue()
        ->and($resposta->json('data'))->not->toHaveKey('password')
        ->and($auditorias)->not->toContain($password)
        ->not->toContain('password_temporaria')
        ->not->toContain('"password"');
});

test('segunda ligacao principal ou financeira e rejeitada', function (string $flag) {
    $gestor = User::factory()->gestor()->create();
    $aluno = Student::factory()->create();
    $primeiroGuardian = Guardian::factory()->create();
    $segundoGuardian = Guardian::factory()->create();

    GuardianStudent::factory()
        ->for($primeiroGuardian)
        ->for($aluno)
        ->create([$flag => true]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/guardian-students', [
        'guardian_id' => $segundoGuardian->id,
        'student_id' => $aluno->id,
        'parentesco' => 'Tio',
        $flag => true,
    ])->assertUnprocessable();

    expect(GuardianStudent::query()->where('student_id', $aluno->id)->where($flag, true)->count())->toBe(1);
})->with([
    'encarregado principal' => ['e_principal'],
    'responsavel financeiro' => ['e_responsavel_financeiro'],
]);

test('gestor edita permissoes da ligacao aluno encarregado', function () {
    $gestor = User::factory()->gestor()->create();
    $guardian = Guardian::factory()->create();
    $aluno = Student::factory()->create();
    $ligacao = GuardianStudent::factory()->for($guardian)->for($aluno)->create([
        'pode_levantar_aluno' => false,
        'pode_consultar' => false,
    ]);

    $this->actingAs($gestor, 'sanctum')->patchJson("/api/v1/guardian-students/{$ligacao->id}", [
        'pode_levantar_aluno' => true,
        'pode_consultar' => true,
    ])->assertOk()
        ->assertJsonPath('data.pode_levantar_aluno', true)
        ->assertJsonPath('data.pode_consultar', true);

    expect($ligacao->fresh()->pode_levantar_aluno)->toBeTrue()
        ->and($ligacao->fresh()->pode_consultar)->toBeTrue();
});

test('cuidadora nao lista encarregados nem cuidadoras', function (string $endpoint) {
    $cuidadora = User::factory()->cuidadora()->create();

    $this->actingAs($cuidadora, 'sanctum')->getJson($endpoint)->assertForbidden();
})->with([
    'encarregados' => ['/api/v1/guardians'],
    'cuidadoras' => ['/api/v1/caregivers'],
]);

test('encarregado nao lista cuidadoras', function () {
    $encarregado = User::factory()->encarregado()->create();

    $this->actingAs($encarregado, 'sanctum')->getJson('/api/v1/caregivers')->assertForbidden();
});
