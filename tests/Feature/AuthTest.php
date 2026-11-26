<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('login com credenciais validas devolve token Bearer', function () {
    $user = User::factory()->create(['password' => 'password-secreta']);

    $response = $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $user->nome_utilizador,
        'password' => 'password-secreta',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonStructure(['token', 'expires_in']);

    expect($user->fresh()->ultimo_acesso_em)->not->toBeNull()
        ->and($user->tokens()->count())->toBe(1);
});

test('login com password incorrecta e rejeitado', function () {
    $user = User::factory()->create(['password' => 'password-secreta']);

    $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $user->nome_utilizador,
        'password' => 'errada',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('nome_utilizador');
});

test('conta inactiva nao consegue iniciar sessao', function () {
    $user = User::factory()->inactivo()->create(['password' => 'password-secreta']);

    $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $user->nome_utilizador,
        'password' => 'password-secreta',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('nome_utilizador');
});

test('perfil actual nao expoe a palavra-passe', function () {
    $user = User::factory()->gestor()->create(['password' => 'password-secreta']);
    $token = $user->createToken('api')->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/auth/me');

    $response->assertOk()->assertJsonPath('data.id', $user->id);
    expect($response->json('data'))->not->toHaveKey('password')
        ->not->toHaveKey('remember_token');
});

test('logout revoga apenas o token actual', function () {
    $user = User::factory()->create(['password' => 'password-secreta']);
    $token = $user->createToken('api')->plainTextToken;
    $outroToken = $user->createToken('outro')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    auth()->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->withToken($outroToken)->getJson('/api/v1/auth/me')->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('palavra-passe temporaria bloqueia outras rotas ate ser alterada', function () {
    $user = User::factory()->gestor()->mustChangePassword()->create(['password' => 'temporaria-123']);

    $login = $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $user->nome_utilizador,
        'password' => 'temporaria-123',
    ]);
    $login->assertOk();

    $token = $login->json('token');
    $outroToken = $user->createToken('outro')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

    $this->withToken($token)->postJson('/api/v1/auth/password/change', [
        'password_atual' => 'temporaria-123',
        'password_nova' => 'nova-secreta-123',
        'password_nova_confirmation' => 'nova-secreta-123',
    ])->assertOk();
    auth()->forgetGuards();

    expect($user->fresh()->deve_alterar_password)->toBeFalse()
        ->and(Hash::check('nova-secreta-123', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);

    $this->withToken($token)->getJson('/api/v1/users')->assertOk();
    auth()->forgetGuards();

    $this->withToken($outroToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('login tem limite de tentativas', function () {
    $user = User::factory()->create(['password' => 'password-secreta']);

    for ($tentativa = 0; $tentativa < 5; $tentativa++) {
        $this->postJson('/api/v1/auth/login', [
            'nome_utilizador' => $user->nome_utilizador,
            'password' => 'errada',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', [
        'nome_utilizador' => $user->nome_utilizador,
        'password' => 'errada',
    ])->assertStatus(429)
        ->assertJsonPath('message', 'Demasiadas tentativas. Tente novamente mais tarde.');
});
