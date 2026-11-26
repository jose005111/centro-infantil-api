<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

test('returns a Portuguese JSON response for unauthenticated API requests', function () {
    Route::get('/api/__error_unauthenticated', fn () => throw new AuthenticationException);

    $this->getJson('/api/__error_unauthenticated')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Não autenticado.']);
});

test('returns a Portuguese JSON response for forbidden API requests', function () {
    Route::get('/api/__error_forbidden', fn () => throw new AuthorizationException);

    $this->getJson('/api/__error_forbidden')
        ->assertForbidden()
        ->assertExactJson(['message' => 'Sem permissão para esta operação.']);
});

test('returns a Portuguese JSON response for invalid API payloads', function () {
    Route::post('/api/__error_validation', fn (Request $request) => $request->validate(['nome' => 'required']));

    $this->postJson('/api/__error_validation', [])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Os dados enviados são inválidos.')
        ->assertJsonStructure(['errors' => ['nome']]);
});

test('returns a Portuguese JSON response for missing API resources', function () {
    Route::get('/api/__error_not_found', fn () => abort(404));

    $this->getJson('/api/__error_not_found')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso não encontrado.']);
});

test('returns a Portuguese JSON response for API conflicts', function () {
    Route::get('/api/__error_conflict', fn () => abort(409));

    $this->getJson('/api/__error_conflict')
        ->assertConflict()
        ->assertExactJson(['message' => 'Conflito com o estado actual do recurso.']);
});
