<?php

use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('matricula criada recebe numero sequencial unico e estado pendente', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create([
        'nome' => 'Ano Lectivo 2026',
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
    ]);
    $aluno = Student::factory()->create();
    $outroAluno = Student::factory()->create();

    $primeira = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/enrollments', [
        'student_id' => $aluno->id,
        'academic_year_id' => $ano->id,
        'tipo' => 'nova',
        'data_matricula' => today()->toDateString(),
    ])->assertCreated()
        ->assertJsonPath('data.numero_matricula', 'MAT-2026-0001')
        ->assertJsonPath('data.estado', 'pendente')
        ->json('data');

    $segunda = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/enrollments', [
        'student_id' => $outroAluno->id,
        'academic_year_id' => $ano->id,
        'tipo' => 'confirmacao',
        'data_matricula' => today()->toDateString(),
    ])->assertCreated()->assertJsonPath('data.numero_matricula', 'MAT-2026-0002')->json('data');

    expect($primeira['numero_matricula'])->not->toBe($segunda['numero_matricula']);

    $this->assertDatabaseHas('enrollments', [
        'id' => $primeira['id'],
        'numero_matricula' => 'MAT-2026-0001',
        'estado' => EnrollmentStatus::Pendente->value,
    ]);
});

test('matricula com turma de outro ano lectivo e rejeitada', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $outroAno = AcademicYear::factory()->create();
    $turmaAlheia = SchoolClass::factory()->for($outroAno)->create();
    $aluno = Student::factory()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/enrollments', [
        'student_id' => $aluno->id,
        'academic_year_id' => $ano->id,
        'school_class_id' => $turmaAlheia->id,
        'tipo' => 'nova',
        'data_matricula' => today()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors('school_class_id');

    expect(Enrollment::query()->where('student_id', $aluno->id)->exists())->toBeFalse();
});

test('matricula duplicada por aluno e ano lectivo e rejeitada', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $aluno = Student::factory()->create();

    Enrollment::factory()->pendente()->for($aluno)->create(['academic_year_id' => $ano->id]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/enrollments', [
        'student_id' => $aluno->id,
        'academic_year_id' => $ano->id,
        'tipo' => 'nova',
        'data_matricula' => today()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors('student_id');

    expect(Enrollment::query()->where('student_id', $aluno->id)->count())->toBe(1);
});

test('activar matricula sem turma devolve 409', function () {
    $gestor = User::factory()->gestor()->create();
    $enrollment = Enrollment::factory()->pendente()->create();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/activate")
        ->assertConflict();

    expect($enrollment->fresh()->estado)->toBe(EnrollmentStatus::Pendente);
});

test('activar matricula sem encarregado principal devolve 409', function () {
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create();
    $enrollment = Enrollment::factory()->pendente()->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
        'school_class_id' => $turma->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/activate")
        ->assertConflict();

    expect($enrollment->fresh()->estado)->toBe(EnrollmentStatus::Pendente)
        ->and(EnrollmentClassHistory::query()->where('enrollment_id', $enrollment->id)->exists())->toBeFalse();
});

test('activar matricula com vaga abre historico com data de inicio de hoje', function () {
    $this->freezeTime();
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create(['capacidade' => 10]);
    $aluno = Student::factory()->create();
    $guardian = Guardian::factory()->create();

    GuardianStudent::factory()->principal()->for($guardian)->for($aluno)->create();

    $enrollment = Enrollment::factory()->pendente()->for($aluno)->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
        'school_class_id' => $turma->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.estado', 'activa')
        ->assertJsonPath('data.school_class_id', $turma->id);

    expect($enrollment->fresh()->estado)->toBe(EnrollmentStatus::Activa);

    $this->assertDatabaseHas('enrollments', [
        'id' => $enrollment->id,
        'estado' => EnrollmentStatus::Activa->value,
    ])->assertDatabaseHas('enrollment_class_histories', [
        'enrollment_id' => $enrollment->id,
        'school_class_id' => $turma->id,
        'data_inicio' => today()->toDateString(),
        'data_fim' => null,
    ]);
});

test('capacidade da turma impede activar a segunda matricula', function () {
    $this->freezeTime();
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create(['capacidade' => 1]);
    $primeiroAluno = Student::factory()->create();
    $segundoAluno = Student::factory()->create();
    $primeiroGuardian = Guardian::factory()->create();
    $segundoGuardian = Guardian::factory()->create();

    GuardianStudent::factory()->principal()->for($primeiroGuardian)->for($primeiroAluno)->create();
    GuardianStudent::factory()->principal()->for($segundoGuardian)->for($segundoAluno)->create();

    $primeira = Enrollment::factory()->pendente()->for($primeiroAluno)->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
        'school_class_id' => $turma->id,
    ]);
    $segunda = Enrollment::factory()->pendente()->for($segundoAluno)->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
        'school_class_id' => $turma->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$primeira->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.estado', 'activa');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$segunda->id}/activate")
        ->assertConflict();

    expect($segunda->fresh()->estado)->toBe(EnrollmentStatus::Pendente)
        ->and(EnrollmentClassHistory::query()->where('enrollment_id', $segunda->id)->exists())->toBeFalse();
});

test('mudanca de turma exige motivo', function () {
    $gestor = User::factory()->gestor()->create();
    $turmaOrigem = SchoolClass::factory()->create();
    $turmaDestino = SchoolClass::factory()->for($turmaOrigem->academicYear)->create();
    $enrollment = Enrollment::factory()->activa()->for($turmaOrigem)->create([
        'academic_year_id' => $turmaOrigem->academic_year_id,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/class-change", [
        'school_class_id' => $turmaDestino->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('motivo');

    expect($enrollment->fresh()->school_class_id)->toBe($turmaOrigem->id);
});

test('mudanca de turma rejeita turma igual e turma de outro ano', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $outroAno = AcademicYear::factory()->create();
    $turmaOrigem = SchoolClass::factory()->for($ano)->create();
    $turmaOutroAno = SchoolClass::factory()->for($outroAno)->create();
    $enrollment = Enrollment::factory()->activa()->for($turmaOrigem)->create([
        'academic_year_id' => $ano->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/class-change", [
        'school_class_id' => $turmaOrigem->id,
        'motivo' => 'Sem alteracao',
    ])->assertConflict();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/class-change", [
        'school_class_id' => $turmaOutroAno->id,
        'motivo' => 'Transferencia incorrecta',
    ])->assertConflict();

    expect($enrollment->fresh()->school_class_id)->toBe($turmaOrigem->id);
});

test('mudanca de turma fecha historico anterior e abre novo periodo', function () {
    $this->freezeTime();
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $turmaOrigem = SchoolClass::factory()->for($ano)->create();
    $turmaDestino = SchoolClass::factory()->for($ano)->create();
    $enrollment = Enrollment::factory()->activa()->for($turmaOrigem)->create([
        'academic_year_id' => $ano->id,
    ]);

    $historicoAnterior = EnrollmentClassHistory::factory()->aberta()->for($enrollment)->create([
        'academic_year_id' => $ano->id,
        'school_class_id' => $turmaOrigem->id,
        'data_inicio' => today()->subDay()->toDateString(),
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment->id}/class-change", [
        'school_class_id' => $turmaDestino->id,
        'motivo' => 'Pedido da familia',
    ])->assertOk()
        ->assertJsonPath('data.school_class_id', $turmaDestino->id);

    expect($enrollment->fresh()->school_class_id)->toBe($turmaDestino->id)
        ->and($historicoAnterior->fresh()->data_fim->toDateString())->toBe(today()->toDateString());

    $this->assertDatabaseHas('enrollment_class_histories', [
        'enrollment_id' => $enrollment->id,
        'school_class_id' => $turmaDestino->id,
        'data_inicio' => today()->toDateString(),
        'data_fim' => null,
        'motivo' => 'Pedido da familia',
    ]);

    expect(EnrollmentClassHistory::query()->where('enrollment_id', $enrollment->id)->whereNull('data_fim')->count())->toBe(1);
});

test('historico singleton aberta chave impede dois periodos abertos', function () {
    $enrollment = Enrollment::factory()->activa()->create();
    $turma = SchoolClass::factory()->for($enrollment->academicYear)->create();

    EnrollmentClassHistory::factory()->aberta()->create([
        'enrollment_id' => $enrollment->id,
        'academic_year_id' => $enrollment->academic_year_id,
        'school_class_id' => $turma->id,
    ]);

    expect(fn () => EnrollmentClassHistory::factory()->aberta()->create([
        'enrollment_id' => $enrollment->id,
        'academic_year_id' => $enrollment->academic_year_id,
        'school_class_id' => $turma->id,
    ]))->toThrow(QueryException::class);

    expect(EnrollmentClassHistory::query()->where('enrollment_id', $enrollment->id)->whereNull('data_fim')->count())->toBe(1);
});

test('actualizar matricula nao altera a turma', function () {
    $gestor = User::factory()->gestor()->create();
    $turmaOrigem = SchoolClass::factory()->create();
    $turmaDestino = SchoolClass::factory()->for($turmaOrigem->academicYear)->create();
    $enrollment = Enrollment::factory()->activa()->for($turmaOrigem)->create([
        'academic_year_id' => $turmaOrigem->academic_year_id,
    ]);

    $this->actingAs($gestor, 'sanctum')->patchJson("/api/v1/enrollments/{$enrollment->id}", [
        'school_class_id' => $turmaDestino->id,
        'observacoes' => 'Actualizacao permitida',
    ])->assertUnprocessable()->assertJsonValidationErrors('school_class_id');

    expect($enrollment->fresh()->school_class_id)->toBe($turmaOrigem->id)
        ->and($enrollment->fresh()->observacoes)->toBeNull();
});

test('cancelar matricula activa fecha historico e muda estado para cancelada', function () {
    $this->freezeTime();
    $gestor = User::factory()->gestor()->create();
    $turma = SchoolClass::factory()->create();
    $enrollment = Enrollment::factory()->activa()->for($turma)->create([
        'academic_year_id' => $turma->academic_year_id,
    ]);

    $historico = EnrollmentClassHistory::factory()->aberta()->for($enrollment)->create([
        'academic_year_id' => $turma->academic_year_id,
        'school_class_id' => $turma->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/enrollments/{$enrollment->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Matricula cancelada.');

    expect($enrollment->fresh()->estado)->toBe(EnrollmentStatus::Cancelada)
        ->and($historico->fresh()->data_fim->toDateString())->toBe(today()->toDateString());

    $this->assertDatabaseHas('enrollments', [
        'id' => $enrollment->id,
        'estado' => EnrollmentStatus::Cancelada->value,
    ]);
});

test('historico de turma e visivel para perfis autorizados e nao para outro encarregado', function () {
    $ano = AcademicYear::factory()->create();
    $turma = SchoolClass::factory()->for($ano)->create();
    $aluno = Student::factory()->create();
    $guardian = Guardian::factory()->comConta()->create();
    $outroGuardian = Guardian::factory()->comConta()->create();
    $cuidadora = Caregiver::factory()->comConta()->create();

    CaregiverSchoolClass::factory()
        ->for($cuidadora)
        ->for($turma)
        ->responsavel()
        ->create(['data_inicio' => today()->toDateString()]);

    GuardianStudent::factory()->principal()->for($guardian)->for($aluno)->create(['pode_consultar' => true]);

    $enrollment = Enrollment::factory()->activa()->for($aluno)->for($turma)->create([
        'academic_year_id' => $ano->id,
    ]);
    $historico = EnrollmentClassHistory::factory()->aberta()->for($enrollment)->create([
        'academic_year_id' => $ano->id,
        'school_class_id' => $turma->id,
    ]);

    $url = "/api/v1/enrollments/{$enrollment->id}/class-history";

    $this->actingAs(User::factory()->gestor()->create(), 'sanctum')->getJson($url)
        ->assertOk()->assertJsonPath('data.0.id', $historico->id);
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson($url)
        ->assertOk()->assertJsonPath('data.0.id', $historico->id);
    $this->actingAs($cuidadora->user, 'sanctum')->getJson($url)
        ->assertOk()->assertJsonPath('data.0.id', $historico->id);
    $this->actingAs($guardian->user, 'sanctum')->getJson($url)
        ->assertOk()->assertJsonPath('data.0.id', $historico->id);
    $this->actingAs($outroGuardian->user, 'sanctum')->getJson($url)->assertNotFound();
});

test('formulario PDF da matricula e acessivel a gestor e encarregado, mas nao a cuidadora', function () {
    $ano = AcademicYear::factory()->create();
    $turma = SchoolClass::factory()->for($ano)->create();
    $aluno = Student::factory()->comAlergias()->create();
    $guardian = Guardian::factory()->comConta()->create();
    $cuidadora = Caregiver::factory()->comConta()->create();

    CaregiverSchoolClass::factory()
        ->for($cuidadora)
        ->for($turma)
        ->responsavel()
        ->create(['data_inicio' => today()->toDateString()]);

    GuardianStudent::factory()->principal()->for($guardian)->for($aluno)->create(['pode_consultar' => true]);

    $enrollment = Enrollment::factory()->activa()->for($aluno)->for($turma)->create([
        'academic_year_id' => $ano->id,
    ]);
    $url = "/api/v1/enrollments/{$enrollment->id}/form/pdf";

    $this->actingAs(User::factory()->gestor()->create(), 'sanctum')->get($url)
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($guardian->user, 'sanctum')->get($url)
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($cuidadora->user, 'sanctum')->get($url)->assertForbidden();
});

test('acoes de matricula gravam auditoria sem valores sensiveis', function () {
    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create();
    $turmaOrigem = SchoolClass::factory()->for($ano)->create();
    $turmaDestino = SchoolClass::factory()->for($ano)->create();
    $aluno = Student::factory()->create();
    $guardian = Guardian::factory()->create();

    GuardianStudent::factory()->principal()->for($guardian)->for($aluno)->create();

    $enrollment = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/enrollments', [
        'student_id' => $aluno->id,
        'academic_year_id' => $ano->id,
        'school_class_id' => $turmaOrigem->id,
        'tipo' => 'nova',
        'data_matricula' => today()->toDateString(),
    ])->assertCreated()->json('data');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment['id']}/activate")->assertOk();
    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/enrollments/{$enrollment['id']}/class-change", [
        'school_class_id' => $turmaDestino->id,
        'motivo' => 'Reorganizacao da turma',
    ])->assertOk();
    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/enrollments/{$enrollment['id']}")->assertOk();

    $accaoes = AuditLog::query()
        ->whereIn('accao', [
            'matricula.criada',
            'matricula.activada',
            'matricula.turma_alterada',
            'matricula.cancelada',
        ])
        ->pluck('accao')
        ->all();

    expect($accaoes)->toContain('matricula.criada')
        ->toContain('matricula.activada')
        ->toContain('matricula.turma_alterada')
        ->toContain('matricula.cancelada');

    $valores = (string) AuditLog::query()->get()->toJson();

    expect($valores)->not->toContain('"password"')
        ->not->toContain('password_temporaria')
        ->not->toContain('$2y$');
});
