<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create(['password' => 'gestor-secreto']);
});

test('gestor lista utilizadores com filtros e ordenacao', function () {
    $encarregado = User::factory()->encarregado()->create(['nome' => 'Ana Zebra']);
    User::factory()->create(['nome' => 'Bia Alfa']);

    $this->actingAs($this->gestor, 'sanctum')
        ->getJson('/api/v1/users?filter[perfil]=encarregado&sort=-id')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $encarregado->id);
});

test('perfis nao gestores nao listam utilizadores', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/users')
        ->assertForbidden();
});

test('gestor cria utilizador sem expor a palavra-passe', function () {
    $response = $this->actingAs($this->gestor, 'sanctum')->postJson('/api/v1/users', [
        'nome' => 'Joao Silva',
        'nome_utilizador' => 'joao.silva',
        'email' => 'joao@example.com',
        'telefone' => '900000000',
        'password' => 'inicial-secreta',
        'password_confirmation' => 'inicial-secreta',
        'perfil' => 'encarregado',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.nome_utilizador', 'joao.silva')
        ->assertJsonPath('data.perfil', 'encarregado');

    expect($response->json('data'))->not->toHaveKey('password');
    expect(User::query()->where('nome_utilizador', 'joao.silva')->firstOrFail()->deve_alterar_password)->toBeTrue();
});

test('secretaria nao cria utilizadores', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/users', [
        'nome' => 'Joao Silva',
        'nome_utilizador' => 'joao.silva',
        'password' => 'inicial-secreta',
        'password_confirmation' => 'inicial-secreta',
        'perfil' => 'gestor',
    ])->assertForbidden();
});

test('gestor ve e edita qualquer utilizador', function () {
    $encarregado = User::factory()->encarregado()->create(['nome' => 'Antes']);

    $this->actingAs($this->gestor, 'sanctum')
        ->getJson("/api/v1/users/{$encarregado->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $encarregado->id);

    $this->actingAs($this->gestor, 'sanctum')
        ->patchJson("/api/v1/users/{$encarregado->id}", ['nome' => 'Depois'])
        ->assertOk()
        ->assertJsonPath('data.nome', 'Depois');

    expect($encarregado->fresh()->nome)->toBe('Depois');
});

test('troca de ids nao permite a secretaria ver outros utilizadores', function () {
    $encarregado = User::factory()->encarregado()->create();
    $secretaria = User::factory()->create();

    $this->actingAs($secretaria, 'sanctum')
        ->getJson("/api/v1/users/{$encarregado->id}")
        ->assertForbidden();

    $this->actingAs($secretaria, 'sanctum')
        ->getJson("/api/v1/users/{$this->gestor->id}")
        ->assertForbidden();
});

test('reposicao de palavra-passe respeita o perfil', function () {
    $encarregado = User::factory()->encarregado()->create(['password' => 'antiga-senha']);
    $outroEncarregado = User::factory()->encarregado()->create(['password' => 'antiga-senha']);
    $encarregado->createToken('api');
    $secretaria = User::factory()->create();

    $respostaGestor = $this->actingAs($this->gestor, 'sanctum')
        ->postJson("/api/v1/users/{$encarregado->id}/password/reset")
        ->assertOk()
        ->assertJsonStructure(['password_temporaria']);

    $this->actingAs($secretaria, 'sanctum')
        ->postJson("/api/v1/users/{$outroEncarregado->id}/password/reset")
        ->assertOk();

    $this->actingAs($secretaria, 'sanctum')
        ->postJson("/api/v1/users/{$this->gestor->id}/password/reset")
        ->assertForbidden();

    $this->actingAs($encarregado, 'sanctum')
        ->postJson("/api/v1/users/{$outroEncarregado->id}/password/reset")
        ->assertForbidden();

    $password = $respostaGestor->json('password_temporaria');

    expect(Hash::check($password, $encarregado->fresh()->password))->toBeTrue()
        ->and($encarregado->tokens()->count())->toBe(0);

    $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $encarregado->nome_utilizador,
        'password' => $password,
    ])->assertOk();
});

test('desactivacao revoga tokens e protege o ultimo gestor', function () {
    $encarregado = User::factory()->encarregado()->create();
    $encarregado->createToken('api');

    $this->actingAs($this->gestor, 'sanctum')
        ->deleteJson("/api/v1/users/{$encarregado->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Utilizador desactivado.');

    $desactivado = User::withTrashed()->findOrFail($encarregado->id);

    expect($desactivado->trashed())->toBeTrue()
        ->and($desactivado->activo)->toBeFalse()
        ->and($encarregado->tokens()->count())->toBe(0);

    $this->actingAs($this->gestor, 'sanctum')
        ->deleteJson("/api/v1/users/{$this->gestor->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('user');
});

test('gestor nao altera o proprio perfil', function () {
    $this->actingAs($this->gestor, 'sanctum')
        ->patchJson("/api/v1/users/{$this->gestor->id}", ['perfil' => 'encarregado'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('perfil');
});
