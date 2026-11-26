<?php

use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('gestor cria ano lectivo, classe e turma', function () {
    $gestor = User::factory()->gestor()->create();

    $ano = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/academic-years', [
        'nome' => 'Ano Lectivo 2026',
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
    ])->assertCreated()->json('data');

    $classe = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/grade-levels', [
        'nome' => 'Infancia I',
        'ordem' => 1,
    ])->assertCreated()->json('data');

    $turma = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/school-classes', [
        'academic_year_id' => $ano['id'],
        'grade_level_id' => $classe['id'],
        'nome' => 'Turma Arco-iris',
        'turno' => 'manha',
        'capacidade' => 20,
    ])->assertCreated()->json('data');

    expect($ano['nome'])->toBe('Ano Lectivo 2026')
        ->and($classe['nome'])->toBe('Infancia I')
        ->and($turma['nome'])->toBe('Turma Arco-iris')
        ->and($turma['capacidade'])->toBe(20);

    $this->assertDatabaseHas('academic_years', ['id' => $ano['id'], 'nome' => 'Ano Lectivo 2026'])
        ->assertDatabaseHas('grade_levels', ['id' => $classe['id'], 'nome' => 'Infancia I'])
        ->assertDatabaseHas('school_classes', [
            'id' => $turma['id'],
            'academic_year_id' => $ano['id'],
            'grade_level_id' => $classe['id'],
            'capacidade' => 20,
        ]);
});

test('criar segundo ano lectivo activo desactiva o primeiro', function () {
    $gestor = User::factory()->gestor()->create();
    $primeiro = AcademicYear::factory()->activo()->create([
        'nome' => 'Ano Lectivo 2025',
        'data_inicio' => '2025-01-15',
        'data_fim' => '2025-12-20',
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/academic-years', [
        'nome' => 'Ano Lectivo 2026',
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
        'activo' => true,
    ])->assertCreated()->assertJsonPath('data.activo', true);

    expect($primeiro->fresh()->activo)->toBeFalse()
        ->and(AcademicYear::query()->where('activo', true)->count())->toBe(1);

    $this->assertDatabaseHas('academic_years', ['id' => $primeiro->id, 'activo' => false]);
});

test('nome da turma e unico dentro do mesmo ano lectivo', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $outroAno = AcademicYear::factory()->create();
    $classe = GradeLevel::factory()->create();

    $payload = [
        'academic_year_id' => $ano->id,
        'grade_level_id' => $classe->id,
        'nome' => 'Turma Unica',
        'turno' => 'tarde',
        'capacidade' => 15,
    ];

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/school-classes', $payload)->assertCreated();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/school-classes', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nome');

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/school-classes', [
        ...$payload,
        'academic_year_id' => $outroAno->id,
    ])->assertCreated();

    expect(SchoolClass::query()->where('nome', 'Turma Unica')->count())->toBe(2);
});

test('capacidade da turma nao pode ser zero', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $classe = GradeLevel::factory()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/school-classes', [
        'academic_year_id' => $ano->id,
        'grade_level_id' => $classe->id,
        'nome' => 'Turma Sem Vaga',
        'turno' => 'manha',
        'capacidade' => 0,
    ])->assertUnprocessable()->assertJsonValidationErrors('capacidade');

    expect(SchoolClass::query()->where('nome', 'Turma Sem Vaga')->exists())->toBeFalse();
});

test('secretaria cria e actualiza turmas', function () {
    $secretaria = User::factory()->create();
    $ano = AcademicYear::factory()->create();
    $classe = GradeLevel::factory()->create();

    $turma = $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/school-classes', [
        'academic_year_id' => $ano->id,
        'grade_level_id' => $classe->id,
        'nome' => 'Turma da Secretaria',
        'turno' => 'integral',
        'capacidade' => 18,
    ])->assertCreated()->json('data');

    $this->actingAs($secretaria, 'sanctum')->patchJson("/api/v1/school-classes/{$turma['id']}", [
        'capacidade' => 25,
    ])->assertOk()->assertJsonPath('data.capacidade', 25);

    expect(SchoolClass::findOrFail($turma['id'])->capacidade)->toBe(25);
});

test('secretaria nao cria ano lectivo', function () {
    $secretaria = User::factory()->create();

    $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/academic-years', [
        'nome' => 'Ano Lectivo 2027',
        'data_inicio' => '2027-01-15',
        'data_fim' => '2027-12-20',
    ])->assertForbidden();

    expect(AcademicYear::query()->where('nome', 'Ano Lectivo 2027')->exists())->toBeFalse();
});

test('secretaria nao cria classe', function () {
    $secretaria = User::factory()->create();

    $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/grade-levels', [
        'nome' => 'Classe da Secretaria',
        'ordem' => 99,
    ])->assertForbidden();

    expect(GradeLevel::query()->where('nome', 'Classe da Secretaria')->exists())->toBeFalse();
});

test('cuidadora nao cria turma', function () {
    $cuidadora = User::factory()->cuidadora()->create();
    $ano = AcademicYear::factory()->create();
    $classe = GradeLevel::factory()->create();

    $this->actingAs($cuidadora, 'sanctum')->postJson('/api/v1/school-classes', [
        'academic_year_id' => $ano->id,
        'grade_level_id' => $classe->id,
        'nome' => 'Turma da Cuidadora',
        'turno' => 'manha',
        'capacidade' => 20,
    ])->assertForbidden();

    expect(SchoolClass::query()->where('nome', 'Turma da Cuidadora')->exists())->toBeFalse();
});

test('encarregado nao cria turma', function () {
    $encarregado = User::factory()->encarregado()->create();
    $ano = AcademicYear::factory()->create();
    $classe = GradeLevel::factory()->create();

    $this->actingAs($encarregado, 'sanctum')->postJson('/api/v1/school-classes', [
        'academic_year_id' => $ano->id,
        'grade_level_id' => $classe->id,
        'nome' => 'Turma do Encarregado',
        'turno' => 'manha',
        'capacidade' => 20,
    ])->assertForbidden();

    expect(SchoolClass::query()->where('nome', 'Turma do Encarregado')->exists())->toBeFalse();
});

test('cuidadora lista apenas as turmas atribuidas', function () {
    $cuidadora = Caregiver::factory()->comConta()->create();
    $turmaAtribuida = SchoolClass::factory()->create();
    $turmaAlheia = SchoolClass::factory()->create();

    CaregiverSchoolClass::factory()
        ->for($cuidadora)
        ->for($turmaAtribuida)
        ->responsavel()
        ->create(['data_inicio' => today()->toDateString()]);

    $this->actingAs($cuidadora->user, 'sanctum')->getJson('/api/v1/school-classes')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $turmaAtribuida->id);

    expect($turmaAlheia->exists())->toBeTrue();
});

test('encarregado lista apenas a turma dos educandos com matricula activa', function () {
    $guardian = Guardian::factory()->comConta()->create();
    $aluno = Student::factory()->create();
    $turmaVisivel = SchoolClass::factory()->create();
    $turmaAlheia = SchoolClass::factory()->create();
    $turmaPendente = SchoolClass::factory()->create();

    GuardianStudent::factory()
        ->for($guardian)
        ->for($aluno)
        ->create(['pode_consultar' => true]);

    Enrollment::factory()->activa()->for($aluno)->for($turmaVisivel)->create([
        'academic_year_id' => $turmaVisivel->academic_year_id,
    ]);
    Enrollment::factory()->activa()->for($turmaAlheia)->create([
        'academic_year_id' => $turmaAlheia->academic_year_id,
    ]);
    Enrollment::factory()->pendente()->for($aluno)->for($turmaPendente)->create([
        'academic_year_id' => $turmaPendente->academic_year_id,
        'school_class_id' => $turmaPendente->id,
    ]);

    $ids = $this->actingAs($guardian->user, 'sanctum')->getJson('/api/v1/school-classes')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toBe([$turmaVisivel->id]);
});

test('gestor e secretaria listam todas as turmas', function (callable $criarUtilizador) {
    $utilizador = $criarUtilizador();
    SchoolClass::factory()->count(2)->create();

    $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/school-classes')
        ->assertOk()
        ->assertJsonCount(2, 'data');
})->with([
    'gestor' => [fn () => User::factory()->gestor()->create()],
    'secretaria' => [fn () => User::factory()->create()],
]);

test('gestor atribui e remove cuidadora da turma', function () {
    $this->freezeTime();
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create();
    $cuidadora = Caregiver::factory()->create();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/school-classes/{$turma->id}/caregivers", [
        'caregiver_id' => $cuidadora->id,
        'data_inicio' => today()->toDateString(),
    ])->assertCreated()->assertJsonPath('message', 'Cuidadora atribuida a turma.');

    $this->assertDatabaseHas('caregiver_school_class', [
        'school_class_id' => $turma->id,
        'caregiver_id' => $cuidadora->id,
        'data_inicio' => today()->toDateString(),
        'data_fim' => null,
    ]);

    $this->actingAs($gestor, 'sanctum')
        ->deleteJson("/api/v1/school-classes/{$turma->id}/caregivers/{$cuidadora->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Cuidadora removida da turma.');

    $this->assertDatabaseHas('caregiver_school_class', [
        'school_class_id' => $turma->id,
        'caregiver_id' => $cuidadora->id,
        'data_fim' => today()->toDateString(),
    ]);
});

test('baixar capacidade abaixo das matriculas activas devolve 409', function () {
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create(['capacidade' => 5]);

    Enrollment::factory()->count(2)->activa()->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
    ]);

    $this->actingAs($gestor, 'sanctum')->patchJson("/api/v1/school-classes/{$turma->id}", [
        'capacidade' => 1,
    ])->assertConflict();

    expect($turma->fresh()->capacidade)->toBe(5)
        ->and(Enrollment::query()->where('school_class_id', $turma->id)
            ->where('estado', EnrollmentStatus::Activa->value)->count())->toBe(2);
});

test('gestor descarrega lista da turma em PDF', function () {
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create();

    $this->actingAs($gestor, 'sanctum')->get("/api/v1/school-classes/{$turma->id}/list/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('cuidadora atribuida descarrega lista da turma em PDF', function () {
    $cuidadora = Caregiver::factory()->comConta()->create();
    $turma = SchoolClass::factory()->create();

    CaregiverSchoolClass::factory()
        ->for($cuidadora)
        ->for($turma)
        ->responsavel()
        ->create(['data_inicio' => today()->toDateString()]);

    $this->actingAs($cuidadora->user, 'sanctum')->get("/api/v1/school-classes/{$turma->id}/list/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('encarregado sem acesso nao descarrega lista da turma em PDF', function () {
    $encarregado = User::factory()->encarregado()->create();
    $turma = SchoolClass::factory()->create();

    $this->actingAs($encarregado, 'sanctum')->get("/api/v1/school-classes/{$turma->id}/list/pdf")
        ->assertNotFound();
});
