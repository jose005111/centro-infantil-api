<?php

use App\Enums\UserProfile;
use App\Models\AuditLog;
use App\Models\DocumentSequence;
use App\Models\InstitutionSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ManagerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('todas as factories da base criam registos', function () {
    $models = [
        AuditLog::class,
        DocumentSequence::class,
        InstitutionSetting::class,
        User::class,
    ];

    foreach ($models as $model) {
        $record = $model::factory()->createOne();

        expect($record->exists)->toBeTrue();
    }
});

test('seeders iniciais são idempotentes', function () {
    config()->set('seeding.manager_password', 'gestor-secret');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $gestor = User::query()->where('nome_utilizador', 'gestor')->firstOrFail();

    expect($gestor->perfil)->toBe(UserProfile::Gestor)
        ->and($gestor->activo)->toBeTrue()
        ->and($gestor->deve_alterar_password)->toBeTrue()
        ->and(Hash::check('gestor-secret', $gestor->password))->toBeTrue()
        ->and(User::query()->count())->toBe(1)
        ->and(InstitutionSetting::query()->count())->toBe(1);
});

test('gestor não é criado sem palavra-passe configurada', function () {
    config()->set('seeding.manager_password', null);

    $this->seed(ManagerSeeder::class);

    expect(User::query()->count())->toBe(0);
});
