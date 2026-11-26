<?php

use App\Models\InstitutionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create();
    $this->setting = InstitutionSetting::factory()->create(['nome' => 'Centro Antigo']);
});

test('gestor consulta os dados da instituicao', function () {
    $this->actingAs($this->gestor, 'sanctum')
        ->getJson('/api/v1/institution-settings')
        ->assertOk()
        ->assertJsonPath('data.nome', 'Centro Antigo');
});

test('outros perfis nao consultam os dados da instituicao', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/institution-settings')
        ->assertForbidden();
});

test('gestor actualiza os dados da instituicao', function () {
    $this->actingAs($this->gestor, 'sanctum')
        ->patchJson('/api/v1/institution-settings', [
            'nome' => 'Centro Novo',
            'nif' => '123456789',
            'morada' => 'Rua Principal, Luanda',
        ])
        ->assertOk()
        ->assertJsonPath('data.nome', 'Centro Novo')
        ->assertJsonPath('data.nif', '123456789');

    expect($this->setting->fresh()->nome)->toBe('Centro Novo');
});

test('actualizacao da instituicao valida os dados em portugues', function () {
    $this->actingAs($this->gestor, 'sanctum')
        ->patchJson('/api/v1/institution-settings', [
            'nome' => '',
            'email' => 'nao-e-email',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Os dados enviados são inválidos.')
        ->assertJsonValidationErrors(['nome', 'email']);
});

test('secretaria nao actualiza os dados da instituicao', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->patchJson('/api/v1/institution-settings', ['nome' => 'Centro Novo'])
        ->assertForbidden();

    expect($this->setting->fresh()->nome)->toBe('Centro Antigo');
});
