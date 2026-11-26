<?php

use App\Models\AcademicRecord;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\DailyRecord;
use App\Models\DevelopmentArea;
use App\Models\DevelopmentAssessment;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\EvaluationPeriod;
use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function contextoAcademico(bool $comCuidadora = false, bool $comOutraTurma = false): array
{
    $ano = AcademicYear::factory()->create([
        'nome' => 'Ano Lectivo '.fake()->unique()->numberBetween(2020, 2040),
        'data_inicio' => today()->subMonths(10)->toDateString(),
        'data_fim' => today()->addMonths(2)->toDateString(),
    ]);
    $turma = SchoolClass::factory()->create([
        'academic_year_id' => $ano->id,
        'capacidade' => 20,
    ]);
    $aluno = Student::factory()->create();
    $guardian = Guardian::factory()->comConta()->create();

    GuardianStudent::factory()->principal()->for($guardian)->for($aluno)->create([
        'pode_consultar' => true,
    ]);

    $matricula = Enrollment::factory()->activa()->for($aluno)->for($turma)->create([
        'academic_year_id' => $ano->id,
        'school_class_id' => $turma->id,
        'data_matricula' => today()->subDay()->toDateString(),
    ]);

    EnrollmentClassHistory::factory()->aberta()->for($matricula)->create([
        'academic_year_id' => $ano->id,
        'school_class_id' => $turma->id,
        'data_inicio' => today()->subDay()->toDateString(),
    ]);

    $cuidadora = null;

    if ($comCuidadora) {
        $cuidadora = Caregiver::factory()->comConta()->create();

        CaregiverSchoolClass::factory()->for($cuidadora)->for($turma)->responsavel()->create([
            'data_inicio' => today()->subDay()->toDateString(),
        ]);
    }

    $outraTurma = null;
    $outraMatricula = null;

    if ($comOutraTurma) {
        $outraTurma = SchoolClass::factory()->create([
            'academic_year_id' => $ano->id,
            'capacidade' => 20,
        ]);
        $outroAluno = Student::factory()->create();
        $outraMatricula = Enrollment::factory()->activa()->for($outroAluno)->for($outraTurma)->create([
            'academic_year_id' => $ano->id,
            'school_class_id' => $outraTurma->id,
            'data_matricula' => today()->subDay()->toDateString(),
        ]);

        EnrollmentClassHistory::factory()->aberta()->for($outraMatricula)->create([
            'academic_year_id' => $ano->id,
            'school_class_id' => $outraTurma->id,
            'data_inicio' => today()->subDay()->toDateString(),
        ]);
    }

    return compact('ano', 'turma', 'aluno', 'guardian', 'matricula', 'cuidadora', 'outraTurma', 'outraMatricula');
}

function criarEscalaPadrao(AcademicYear $ano): array
{
    $escala = GradingScale::factory()->create([
        'academic_year_id' => $ano->id,
        'nome' => 'Escale '.fake()->unique()->numerify('#####'),
        'valor_minimo' => 0,
        'valor_maximo' => 20,
        'activo' => true,
    ]);

    $niveis = collect([
        ['designacao' => 'Insuficiente', 'valor_minimo' => 0, 'valor_maximo' => 5],
        ['designacao' => 'Suficiente', 'valor_minimo' => 6, 'valor_maximo' => 10],
        ['designacao' => 'Bom', 'valor_minimo' => 11, 'valor_maximo' => 15],
        ['designacao' => 'Excelente', 'valor_minimo' => 16, 'valor_maximo' => 20],
    ])->map(fn (array $nivel): GradingScaleLevel => GradingScaleLevel::factory()->for($escala)->create($nivel));

    return [$escala, $niveis];
}

function criarPeriodoDeAvaliacao(AcademicYear $ano, int $ordem = 1): EvaluationPeriod
{
    return EvaluationPeriod::factory()->create([
        'academic_year_id' => $ano->id,
        'nome' => 'Periodo '.$ordem,
        'ordem' => $ordem,
        'data_inicio' => $ano->data_inicio->toDateString(),
        'data_fim' => $ano->data_fim->toDateString(),
    ]);
}

test('gestor cria le e actualiza ficha academica com registo de auditoria', function () {
    $gestor = User::factory()->gestor()->create();
    ['matricula' => $matricula] = contextoAcademico();
    $url = "/api/v1/enrollments/{$matricula->id}/academic-record";

    $criada = $this->actingAs($gestor, 'sanctum')->postJson($url, [
        'necessidades_especiais' => 'Apoio de fala',
        'observacoes_gerais' => 'Adaptacao inicial',
        'parecer_final' => 'Progresso satisfatorio',
    ])->assertCreated()
        ->assertJsonPath('data.enrollment_id', $matricula->id)
        ->assertJsonPath('data.necessidades_especiais', 'Apoio de fala')
        ->assertJsonPath('data.matricula', $matricula->numero_matricula)
        ->json('data');

    $this->assertDatabaseHas('academic_records', [
        'id' => $criada['id'],
        'enrollment_id' => $matricula->id,
        'parecer_final' => 'Progresso satisfatorio',
        'updated_by' => $gestor->id,
    ]);

    $this->actingAs($gestor, 'sanctum')->getJson($url)
        ->assertOk()
        ->assertJsonPath('data.id', $criada['id'])
        ->assertJsonPath('data.observacoes_gerais', 'Adaptacao inicial');

    $this->actingAs($gestor, 'sanctum')->patchJson($url, [
        'observacoes_gerais' => 'Adaptacao consolidada',
        'parecer_final' => 'Excelente evolucao',
    ])->assertOk()
        ->assertJsonPath('data.id', $criada['id'])
        ->assertJsonPath('data.parecer_final', 'Excelente evolucao');

    $this->assertDatabaseHas('academic_records', [
        'id' => $criada['id'],
        'observacoes_gerais' => 'Adaptacao consolidada',
        'parecer_final' => 'Excelente evolucao',
    ]);

    expect(AuditLog::query()
        ->where('accao', 'ficha_academica.guardada')
        ->where('auditable_type', AcademicRecord::class)
        ->where('auditable_id', $criada['id'])
        ->count())->toBe(2);
});

test('cuidadora nao acede nem edita ficha academica', function () {
    ['matricula' => $matricula, 'cuidadora' => $cuidadora] = contextoAcademico(true);
    $url = "/api/v1/enrollments/{$matricula->id}/academic-record";
    $utilizador = $cuidadora->user;

    $this->actingAs($utilizador, 'sanctum')->getJson($url)->assertForbidden();
    $this->actingAs($utilizador, 'sanctum')->postJson($url, [
        'observacoes_gerais' => 'Sem acesso',
    ])->assertForbidden();
    $this->actingAs($utilizador, 'sanctum')->patchJson($url, [
        'observacoes_gerais' => 'Sem acesso',
    ])->assertForbidden();

    expect(AcademicRecord::query()->where('enrollment_id', $matricula->id)->exists())->toBeFalse();
});

test('encarregado le ficha do proprio educando mas nao a de outro', function () {
    ['matricula' => $matricula, 'guardian' => $guardian] = contextoAcademico(false, true);
    $outraMatricula = contextoAcademico()['matricula'];

    $registo = AcademicRecord::factory()->for($matricula)->create([
        'parecer_final' => 'Progresso regular',
    ]);
    $alheio = AcademicRecord::factory()->for($outraMatricula)->create([
        'parecer_final' => 'Dados de outra familia',
    ]);

    $this->actingAs($guardian->user, 'sanctum')
        ->getJson("/api/v1/enrollments/{$matricula->id}/academic-record")
        ->assertOk()
        ->assertJsonPath('data.id', $registo->id)
        ->assertJsonPath('data.parecer_final', 'Progresso regular');

    $this->actingAs($guardian->user, 'sanctum')
        ->getJson("/api/v1/enrollments/{$outraMatricula->id}/academic-record")
        ->assertNotFound();

    expect($alheio->exists())->toBeTrue();
});

test('secretaria nao cria area de desenvolvimento e gestor cria area unica', function () {
    ['ano' => $ano] = contextoAcademico();
    $secretaria = User::factory()->create();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/development-areas', [
        'nome' => 'Linguagem',
    ])->assertForbidden();

    expect(DevelopmentArea::query()->where('nome', 'Linguagem')->exists())->toBeFalse();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-areas', [
        'nome' => 'Linguagem',
        'descricao' => 'Area de linguagem',
    ])->assertCreated()
        ->assertJsonPath('data.nome', 'Linguagem')
        ->assertJsonPath('data.descricao', 'Area de linguagem');

    $this->assertDatabaseHas('development_areas', [
        'nome' => 'Linguagem',
        'descricao' => 'Area de linguagem',
        'activo' => true,
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-areas', [
        'nome' => 'Linguagem',
    ])->assertUnprocessable()->assertJsonValidationErrors('nome');

    $this->assertDatabaseCount('development_areas', 1);
    expect($ano->exists())->toBeTrue();
});

test('gestor cria escala e niveis de forma atomica', function () {
    ['ano' => $ano] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();

    $escala = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/grading-scales', [
        'academic_year_id' => $ano->id,
        'nome' => 'Escala 0 a 20',
        'valor_minimo' => 0,
        'valor_maximo' => 20,
        'niveis' => [
            ['designacao' => 'Insuficiente', 'valor_minimo' => 0, 'valor_maximo' => 5],
            ['designacao' => 'Suficiente', 'valor_minimo' => 6, 'valor_maximo' => 10],
            ['designacao' => 'Bom', 'valor_minimo' => 11, 'valor_maximo' => 15],
            ['designacao' => 'Excelente', 'valor_minimo' => 16, 'valor_maximo' => 20],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.nome', 'Escala 0 a 20')
        ->assertJsonCount(4, 'data.niveis')
        ->json('data');

    $niveis = collect($escala['niveis'])->sortBy('valor_minimo')->values()->all();

    expect(array_column($niveis, 'designacao'))->toBe(['Insuficiente', 'Suficiente', 'Bom', 'Excelente'])
        ->and(array_column($niveis, 'valor_minimo'))->toBe([0, 6, 11, 16])
        ->and(array_column($niveis, 'valor_maximo'))->toBe([5, 10, 15, 20]);

    $this->assertDatabaseHas('grading_scales', [
        'id' => $escala['id'],
        'academic_year_id' => $ano->id,
        'valor_minimo' => 0,
        'valor_maximo' => 20,
    ]);
    expect(GradingScaleLevel::query()->where('grading_scale_id', $escala['id'])->count())->toBe(4);
});

test('escala com lacunas sobreposicoes ou limites fora e rejeitada com 409', function (array $niveis, int $valorMaximo) {
    ['ano' => $ano] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/grading-scales', [
        'academic_year_id' => $ano->id,
        'nome' => 'Escala invalida',
        'valor_minimo' => 0,
        'valor_maximo' => $valorMaximo,
        'niveis' => $niveis,
    ])->assertConflict();

    expect(GradingScale::query()->where('nome', 'Escala invalida')->exists())->toBeFalse()
        ->and(GradingScaleLevel::query()->count())->toBe(0);
})->with([
    'lacuna' => [
        [
            ['designacao' => 'Primeiro', 'valor_minimo' => 0, 'valor_maximo' => 4],
            ['designacao' => 'Segundo', 'valor_minimo' => 6, 'valor_maximo' => 20],
        ],
        20,
    ],
    'sobreposicao' => [
        [
            ['designacao' => 'Primeiro', 'valor_minimo' => 0, 'valor_maximo' => 10],
            ['designacao' => 'Segundo', 'valor_minimo' => 5, 'valor_maximo' => 20],
        ],
        20,
    ],
    'fora da escala' => [
        [
            ['designacao' => 'Primeiro', 'valor_minimo' => 0, 'valor_maximo' => 21],
        ],
        20,
    ],
]);

test('gestor cria edita e remove niveis de escala nao usada', function () {
    ['ano' => $ano] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();
    $escala = GradingScale::factory()->create([
        'academic_year_id' => $ano->id,
        'nome' => 'Escala sem uso',
        'valor_minimo' => 0,
        'valor_maximo' => 10,
        'activo' => false,
    ]);

    $nivel = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/grading-scale-levels', [
        'grading_scale_id' => $escala->id,
        'designacao' => 'Insuficiente',
        'valor_minimo' => 0,
        'valor_maximo' => 10,
    ])->assertCreated()
        ->assertJsonPath('data.designacao', 'Insuficiente')
        ->json('data');

    $this->actingAs($gestor, 'sanctum')->patchJson("/api/v1/grading-scale-levels/{$nivel['id']}", [
        'descricao' => 'Nivel revisto',
    ])->assertOk()->assertJsonPath('data.descricao', 'Nivel revisto');

    $this->assertDatabaseHas('grading_scale_levels', [
        'id' => $nivel['id'],
        'descricao' => 'Nivel revisto',
    ]);

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/grading-scale-levels/{$nivel['id']}")
        ->assertOk()
        ->assertJsonPath('message', 'Nivel removido.');

    $this->assertDatabaseMissing('grading_scale_levels', ['id' => $nivel['id']]);
    expect(GradingScaleLevel::query()->where('grading_scale_id', $escala->id)->count())->toBe(0);
});

test('escala usada rejeita alteracao e remocao de nivel com 409', function () {
    ['ano' => $ano, 'matricula' => $matricula] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();
    [$escala, $niveis] = criarEscalaPadrao($ano);
    $periodo = criarPeriodoDeAvaliacao($ano);

    DevelopmentAssessment::factory()->create([
        'enrollment_id' => $matricula->id,
        'grading_scale_id' => $escala->id,
        'grading_scale_level_id' => $niveis[1]->id,
        'evaluation_period_id' => $periodo->id,
        'valor' => 8,
        'recorded_by' => $gestor->id,
    ]);

    $nivel = $niveis[1];

    $this->actingAs($gestor, 'sanctum')->patchJson("/api/v1/grading-scale-levels/{$nivel->id}", [
        'descricao' => 'Nao permitido',
    ])->assertConflict();

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/grading-scale-levels/{$nivel->id}")
        ->assertConflict();

    expect($nivel->fresh()->descricao)->toBeNull()
        ->and(GradingScaleLevel::query()->where('grading_scale_id', $escala->id)->count())->toBe(4);
});

test('periodos de avaliacao ficam dentro do ano e nao se sobrepoem', function () {
    ['ano' => $ano] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();

    $periodo = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/evaluation-periods', [
        'academic_year_id' => $ano->id,
        'nome' => 'Periodo 1',
        'ordem' => 1,
        'data_inicio' => $ano->data_inicio->toDateString(),
        'data_fim' => $ano->data_fim->toDateString(),
    ])->assertCreated()
        ->assertJsonPath('data.nome', 'Periodo 1')
        ->assertJsonPath('data.data_inicio', $ano->data_inicio->toDateString())
        ->json('data');

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/evaluation-periods', [
        'academic_year_id' => $ano->id,
        'nome' => 'Periodo sobreposto',
        'ordem' => 2,
        'data_inicio' => $ano->data_inicio->toDateString(),
        'data_fim' => $ano->data_fim->toDateString(),
    ])->assertConflict();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/evaluation-periods', [
        'academic_year_id' => $ano->id,
        'nome' => 'Periodo fora do ano',
        'ordem' => 3,
        'data_inicio' => '1900-01-01',
        'data_fim' => '1900-06-30',
    ])->assertConflict();

    expect(EvaluationPeriod::query()->where('academic_year_id', $ano->id)->count())->toBe(1);

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/evaluation-periods/{$periodo['id']}")
        ->assertOk()
        ->assertJsonPath('message', 'Periodo removido.');

    $this->assertDatabaseMissing('evaluation_periods', ['id' => $periodo['id']]);
});

test('avaliacao deriva nivel a partir do valor e rejeita nivel enviado pelo cliente', function () {
    ['ano' => $ano, 'matricula' => $matricula] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();
    [$escala, $niveis] = criarEscalaPadrao($ano);
    $periodo = criarPeriodoDeAvaliacao($ano);
    $area = DevelopmentArea::factory()->create();

    $payload = [
        'enrollment_id' => $matricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'valor' => 8,
        'data_avaliacao' => today()->toDateString(),
        'observacao' => 'Boa progressao',
    ];

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', [
        ...$payload,
        'grading_scale_level_id' => $niveis[3]->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('grading_scale_level_id');

    expect(DevelopmentAssessment::query()->count())->toBe(0);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', $payload)
        ->assertCreated()
        ->assertJsonPath('data.grading_scale_level_id', $niveis[1]->id)
        ->assertJsonPath('data.nivel_escala.designacao', 'Suficiente')
        ->assertJsonPath('data.valor', 8)
        ->assertJsonPath('data.registado_por', $gestor->nome);

    $this->assertDatabaseHas('development_assessments', [
        'enrollment_id' => $matricula->id,
        'grading_scale_id' => $escala->id,
        'grading_scale_level_id' => $niveis[1]->id,
        'valor' => 8,
        'recorded_by' => $gestor->id,
    ]);
});

test('avaliacao com valor fora da escala ou contexto de outro ano e rejeitada', function () {
    ['ano' => $ano, 'matricula' => $matricula] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();
    [$escala, $niveis] = criarEscalaPadrao($ano);
    $periodo = criarPeriodoDeAvaliacao($ano);
    $area = DevelopmentArea::factory()->create();
    $outroAno = AcademicYear::factory()->create([
        'nome' => 'Ano Lectivo '.fake()->unique()->numberBetween(2020, 2040),
        'data_inicio' => today()->subMonths(10)->toDateString(),
        'data_fim' => today()->addMonths(2)->toDateString(),
    ]);
    [$outraEscala] = criarEscalaPadrao($outroAno);
    $outroPeriodo = criarPeriodoDeAvaliacao($outroAno);

    $base = [
        'enrollment_id' => $matricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'valor' => 21,
        'data_avaliacao' => today()->toDateString(),
    ];

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', $base)
        ->assertConflict();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', [
        ...$base,
        'valor' => 8,
        'grading_scale_id' => $outraEscala->id,
    ])->assertConflict();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', [
        ...$base,
        'valor' => 8,
        'evaluation_period_id' => $outroPeriodo->id,
    ])->assertConflict();

    expect(DevelopmentAssessment::query()->count())->toBe(0)
        ->and($niveis)->toHaveCount(4);
});

test('cuidadora cria e edita avaliacoes apenas na turma e data atribuidas', function () {
    [
        'ano' => $ano,
        'matricula' => $matricula,
        'cuidadora' => $cuidadora,
        'outraMatricula' => $outraMatricula,
    ] = contextoAcademico(true, true);
    [$escala, $niveis] = criarEscalaPadrao($ano);
    $periodo = criarPeriodoDeAvaliacao($ano);
    $area = DevelopmentArea::factory()->create();
    $utilizador = $cuidadora->user;

    $payload = [
        'enrollment_id' => $matricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'valor' => 18,
        'data_avaliacao' => today()->toDateString(),
    ];

    $avaliacao = $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/development-assessments', $payload)
        ->assertCreated()
        ->assertJsonPath('data.grading_scale_level_id', $niveis[3]->id)
        ->json('data');

    $this->actingAs($utilizador, 'sanctum')->patchJson("/api/v1/development-assessments/{$avaliacao['id']}", [
        'valor' => 9,
    ])->assertOk()
        ->assertJsonPath('data.grading_scale_level_id', $niveis[1]->id);

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/development-assessments', [
        ...$payload,
        'enrollment_id' => $outraMatricula->id,
        'valor' => 7,
    ])->assertConflict();

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/development-assessments', [
        ...$payload,
        'data_avaliacao' => today()->subDays(5)->toDateString(),
    ])->assertConflict();

    $alheia = DevelopmentAssessment::factory()->create([
        'enrollment_id' => $outraMatricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'grading_scale_level_id' => $niveis[0]->id,
        'valor' => 3,
        'recorded_by' => $utilizador->id,
    ]);

    $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/development-assessments')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $avaliacao['id']);

    $this->actingAs($utilizador, 'sanctum')
        ->getJson("/api/v1/development-assessments/{$alheia->id}")
        ->assertNotFound();

    expect(DevelopmentAssessment::query()->count())->toBe(2);
});

test('cuidadora cria e edita registos diarios apenas na turma e data atribuidas', function () {
    [
        'matricula' => $matricula,
        'cuidadora' => $cuidadora,
        'outraMatricula' => $outraMatricula,
    ] = contextoAcademico(true, true);
    $utilizador = $cuidadora->user;

    $registo = $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presente',
        'observacoes' => 'Participou',
    ])->assertCreated()
        ->assertJsonPath('data.data_registo', today()->toDateString())
        ->assertJsonPath('data.presenca', 'presente')
        ->assertJsonPath('data.observacoes', 'Participou')
        ->json('data');

    $this->actingAs($utilizador, 'sanctum')->patchJson("/api/v1/daily-records/{$registo['id']}", [
        'presenca' => 'atrasado',
    ])->assertOk()->assertJsonPath('data.presenca', 'atrasado');

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $outraMatricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presente',
    ])->assertConflict();

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->subDays(5)->toDateString(),
        'presenca' => 'presente',
    ])->assertConflict();

    $alheio = DailyRecord::factory()->create([
        'enrollment_id' => $outraMatricula->id,
        'data' => today()->toDateString(),
        'recorded_by' => $utilizador->id,
    ]);

    $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/daily-records')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $registo['id']);

    $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/daily-records/{$alheio->id}")
        ->assertNotFound();
});

test('encarregado le avaliacoes e registos do educando mas nao escreve', function () {
    [
        'ano' => $ano,
        'matricula' => $matricula,
        'guardian' => $guardian,
        'outraMatricula' => $outraMatricula,
    ] = contextoAcademico(false, true);
    $gestor = User::factory()->gestor()->create();
    [$escala, $niveis] = criarEscalaPadrao($ano);
    $periodo = criarPeriodoDeAvaliacao($ano);
    $area = DevelopmentArea::factory()->create();
    $utilizador = $guardian->user;

    $avaliacao = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/development-assessments', [
        'enrollment_id' => $matricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'valor' => 12,
        'data_avaliacao' => today()->toDateString(),
    ])->assertCreated()->json('data');

    $registo = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presente',
    ])->assertCreated()->json('data');

    $avaliacaoAlheia = DevelopmentAssessment::factory()->create([
        'enrollment_id' => $outraMatricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'grading_scale_level_id' => $niveis[0]->id,
        'valor' => 2,
        'recorded_by' => $gestor->id,
    ]);
    $registoAlheio = DailyRecord::factory()->create([
        'enrollment_id' => $outraMatricula->id,
        'data' => today()->toDateString(),
        'recorded_by' => $gestor->id,
    ]);

    $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/development-assessments')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $avaliacao['id']);

    $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/daily-records')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $registo['id']);

    $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/development-assessments/{$avaliacaoAlheia->id}")->assertNotFound();
    $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/daily-records/{$registoAlheio->id}")->assertNotFound();

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/development-assessments', [
        'enrollment_id' => $matricula->id,
        'development_area_id' => $area->id,
        'evaluation_period_id' => $periodo->id,
        'grading_scale_id' => $escala->id,
        'valor' => 7,
        'data_avaliacao' => today()->toDateString(),
    ])->assertForbidden();

    $this->actingAs($utilizador, 'sanctum')->patchJson("/api/v1/development-assessments/{$avaliacao['id']}", [
        'valor' => 8,
    ])->assertForbidden();

    $this->actingAs($utilizador, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presente',
    ])->assertForbidden();

    $this->actingAs($utilizador, 'sanctum')->patchJson("/api/v1/daily-records/{$registo['id']}", [
        'presenca' => 'ausente',
    ])->assertForbidden();
});

test('registo diario e idempotente por matricula e data e valida presenca', function () {
    ['matricula' => $matricula] = contextoAcademico();
    $gestor = User::factory()->gestor()->create();

    $primeiro = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presente',
        'observacoes' => 'Primeiro registo',
    ])->assertCreated()->json('data');

    $segundo = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'ausente',
        'observacoes' => 'Registo actualizado',
    ])->assertCreated()->json('data');

    expect($segundo['id'])->toBe($primeiro['id']);

    $this->assertDatabaseCount('daily_records', 1)
        ->assertDatabaseHas('daily_records', [
            'id' => $primeiro['id'],
            'enrollment_id' => $matricula->id,
            'data' => today()->toDateString(),
            'presenca' => 'ausente',
            'observacoes' => 'Registo actualizado',
        ]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/daily-records', [
        'enrollment_id' => $matricula->id,
        'data' => today()->toDateString(),
        'presenca' => 'presentee',
    ])->assertUnprocessable()->assertJsonValidationErrors('presenca');

    $this->assertDatabaseCount('daily_records', 1);
});
