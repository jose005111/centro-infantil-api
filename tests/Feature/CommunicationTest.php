<?php

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function contextoComunicacao(): array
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
    $outraTurma = SchoolClass::factory()->create([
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

    $cuidadora = Caregiver::factory()->comConta()->create();

    CaregiverSchoolClass::factory()->for($cuidadora)->for($turma)->responsavel()->create([
        'data_inicio' => today()->subDay()->toDateString(),
    ]);

    return compact('ano', 'turma', 'outraTurma', 'aluno', 'guardian', 'matricula', 'cuidadora');
}

test('gestor e secretaria criam avisos e cuidadora e encarregado nao', function () {
    ['guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();
    $secretaria = User::factory()->create();

    $avisoGestor = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso da gestao',
        'conteudo' => 'Reuniao de pais',
        'para_todos' => true,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()
        ->assertJsonPath('data.titulo', 'Aviso da gestao')
        ->json('data');

    $this->actingAs($secretaria, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso da secretaria',
        'conteudo' => 'Entrega de documentos',
        'para_todos' => true,
    ])->assertCreated()->assertJsonPath('data.created_by', $secretaria->id);

    $this->actingAs($cuidadora->user, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso da cuidadora',
        'conteudo' => 'Sem permissao',
        'para_todos' => true,
    ])->assertForbidden();

    $this->actingAs($guardian->user, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso do encarregado',
        'conteudo' => 'Sem permissao',
        'para_todos' => true,
    ])->assertForbidden();

    $this->assertDatabaseCount('announcements', 2)
        ->assertDatabaseHas('announcements', ['id' => $avisoGestor['id'], 'created_by' => $gestor->id]);
});

test('aviso e actividade gerais publicados sao visiveis a todos os perfis', function () {
    ['guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();
    $secretaria = User::factory()->create();

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso geral',
        'conteudo' => 'Todos os pais devem comparecer',
        'para_todos' => true,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $evento = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'titulo' => 'Festa geral',
        'descricao' => 'Actividade para todas as turmas',
        'inicio_em' => now()->addDay()->toIso8601String(),
        'local' => 'Patio',
        'para_todos' => true,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    foreach ([$gestor, $secretaria, $cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.id', $aviso['id']);
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso['id']}")
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Aviso geral');

        $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/calendar-events')
            ->assertOk()
            ->assertJsonPath('data.0.id', $evento['id']);
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$evento['id']}")
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Festa geral');
    }
});

test('itens nao publicados sao visiveis apenas para gestor e secretaria', function () {
    ['guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();
    $secretaria = User::factory()->create();

    $aviso = Announcement::factory()->paraTodos()->create([
        'created_by' => $gestor->id,
    ]);
    $evento = CalendarEvent::factory()->paraTodos()->create([
        'created_by' => $gestor->id,
    ]);

    foreach ([$gestor, $secretaria] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $aviso->id);
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$evento->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $evento->id);
    }

    foreach ([$cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso->id}")->assertNotFound();
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$evento->id}")->assertNotFound();

        $avisos = $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/announcements')
            ->assertOk()->json('data.*.id');
        $eventos = $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/calendar-events')
            ->assertOk()->json('data.*.id');

        expect($avisos)->not->toContain($aviso->id)
            ->and($eventos)->not->toContain($evento->id);
    }
});

test('aviso e actividade dirigidos a turma sao visiveis apenas ao publico alvo', function () {
    [
        'turma' => $turma,
        'outraTurma' => $outraTurma,
        'guardian' => $guardian,
        'cuidadora' => $cuidadora,
    ] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso da turma',
        'conteudo' => 'Actividade especifica',
        'para_todos' => false,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $evento = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'titulo' => 'Saida da turma',
        'inicio_em' => now()->addDay()->toIso8601String(),
        'para_todos' => false,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    foreach ([
        "/api/v1/announcements/{$aviso['id']}/school-classes",
        "/api/v1/calendar-events/{$evento['id']}/school-classes",
    ] as $url) {
        $this->actingAs($gestor, 'sanctum')->postJson($url, [
            'school_class_ids' => [$turma->id],
        ])->assertCreated()->assertJsonPath('data.turmas.0.id', $turma->id);
    }

    foreach ([$gestor, $cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso['id']}")
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Aviso da turma');
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$evento['id']}")
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Saida da turma');
    }

    $avisoAlheio = Announcement::factory()->published()->create([
        'created_by' => $gestor->id,
    ]);
    $eventoAlheio = CalendarEvent::factory()->published()->create([
        'created_by' => $gestor->id,
    ]);
    $avisoAlheio->schoolClasses()->attach($outraTurma);
    $eventoAlheio->schoolClasses()->attach($outraTurma);

    foreach ([$cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$avisoAlheio->id}")->assertNotFound();
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$eventoAlheio->id}")->assertNotFound();

        $avisos = $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/announcements')
            ->assertOk()->json('data.*.id');
        $eventos = $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/calendar-events')
            ->assertOk()->json('data.*.id');

        expect($avisos)->toBe([$aviso['id']])
            ->and($eventos)->toBe([$evento['id']]);
    }
});

test('gestor anexa e desanexa turmas e cuidadora e encarregado nao', function () {
    ['turma' => $turma, 'outraTurma' => $outraTurma, 'guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso com turmas',
        'conteudo' => 'Conteudo',
        'para_todos' => false,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $evento = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'titulo' => 'Evento com turmas',
        'inicio_em' => now()->addDay()->toIso8601String(),
        'para_todos' => false,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/announcements/{$aviso['id']}/school-classes", [
        'school_class_ids' => [$turma->id, $outraTurma->id],
    ])->assertCreated()->assertJsonCount(2, 'data.turmas');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/calendar-events/{$evento['id']}/school-classes", [
        'school_class_ids' => [$turma->id],
    ])->assertCreated()->assertJsonPath('data.turmas.0.id', $turma->id);

    $this->assertDatabaseHas('announcement_school_class', [
        'announcement_id' => $aviso['id'],
        'school_class_id' => $turma->id,
    ])->assertDatabaseHas('calendar_event_school_class', [
        'calendar_event_id' => $evento['id'],
        'school_class_id' => $turma->id,
    ]);

    foreach ([$cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->postJson("/api/v1/announcements/{$aviso['id']}/school-classes", [
            'school_class_ids' => [$outraTurma->id],
        ])->assertForbidden();
        $this->actingAs($utilizador, 'sanctum')->deleteJson("/api/v1/announcements/{$aviso['id']}/school-classes/{$turma->id}")
            ->assertForbidden();
        $this->actingAs($utilizador, 'sanctum')->postJson("/api/v1/calendar-events/{$evento['id']}/school-classes", [
            'school_class_ids' => [$outraTurma->id],
        ])->assertForbidden();
        $this->actingAs($utilizador, 'sanctum')->deleteJson("/api/v1/calendar-events/{$evento['id']}/school-classes/{$turma->id}")
            ->assertForbidden();
    }

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/announcements/{$aviso['id']}/school-classes/{$turma->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Turma removida do aviso.');

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/calendar-events/{$evento['id']}/school-classes/{$turma->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Turma removida da actividade.');

    $this->assertDatabaseMissing('announcement_school_class', [
        'announcement_id' => $aviso['id'],
        'school_class_id' => $turma->id,
    ])->assertDatabaseMissing('calendar_event_school_class', [
        'calendar_event_id' => $evento['id'],
        'school_class_id' => $turma->id,
    ]);
});

test('aviso expirado fica oculto para cuidadora e encarregado', function () {
    $this->travelTo('2026-11-26 12:00:00');
    ['guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso expirado',
        'conteudo' => 'Ja sem validade',
        'para_todos' => true,
        'publicado_em' => now()->subDays(3)->toIso8601String(),
        'expira_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $this->actingAs($gestor, 'sanctum')->getJson("/api/v1/announcements/{$aviso['id']}")
        ->assertOk()
        ->assertJsonPath('data.titulo', 'Aviso expirado');

    foreach ([$cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso['id']}")
            ->assertNotFound();

        $ids = $this->actingAs($utilizador, 'sanctum')->getJson('/api/v1/announcements')
            ->assertOk()->json('data.*.id');

        expect($ids)->not->toContain($aviso['id']);
    }
});

test('gestor e secretaria actualizam e apagam avisos e actividades', function () {
    ['guardian' => $guardian, 'cuidadora' => $cuidadora] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();
    $secretaria = User::factory()->create();

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso inicial',
        'conteudo' => 'Conteudo inicial',
        'para_todos' => true,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $evento = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'titulo' => 'Evento inicial',
        'inicio_em' => now()->addDay()->toIso8601String(),
        'para_todos' => true,
        'publicado_em' => now()->subDay()->toIso8601String(),
    ])->assertCreated()->json('data');

    $this->actingAs($secretaria, 'sanctum')->patchJson("/api/v1/announcements/{$aviso['id']}", [
        'titulo' => 'Aviso actualizado',
    ])->assertOk()->assertJsonPath('data.titulo', 'Aviso actualizado');

    $this->actingAs($secretaria, 'sanctum')->patchJson("/api/v1/calendar-events/{$evento['id']}", [
        'titulo' => 'Evento actualizado',
    ])->assertOk()->assertJsonPath('data.titulo', 'Evento actualizado');

    $this->assertDatabaseHas('announcements', ['id' => $aviso['id'], 'titulo' => 'Aviso actualizado'])
        ->assertDatabaseHas('calendar_events', ['id' => $evento['id'], 'titulo' => 'Evento actualizado']);

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/announcements/{$aviso['id']}")
        ->assertOk()
        ->assertJsonPath('message', 'Aviso removido.');

    $this->actingAs($gestor, 'sanctum')->deleteJson("/api/v1/calendar-events/{$evento['id']}")
        ->assertOk()
        ->assertJsonPath('message', 'Actividade removida.');

    $this->assertSoftDeleted('announcements', ['id' => $aviso['id']])
        ->assertSoftDeleted('calendar_events', ['id' => $evento['id']]);

    foreach ([$cuidadora->user, $guardian->user] as $utilizador) {
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/announcements/{$aviso['id']}")->assertNotFound();
        $this->actingAs($utilizador, 'sanctum')->getJson("/api/v1/calendar-events/{$evento['id']}")->assertNotFound();
    }
});

test('payloads invalidos de comunicacao sao rejeitados com 422', function () {
    ['guardian' => $guardian, 'outraTurma' => $outraTurma] = contextoComunicacao();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'para_todos' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors(['titulo', 'conteudo']);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Datas invalidas',
        'conteudo' => 'Conteudo',
        'para_todos' => true,
        'publicado_em' => now()->toIso8601String(),
        'expira_em' => now()->subDay()->toIso8601String(),
    ])->assertUnprocessable()->assertJsonValidationErrors('expira_em');

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'inicio_em' => now()->toIso8601String(),
        'para_todos' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('titulo');

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/calendar-events', [
        'titulo' => 'Datas invalidas',
        'inicio_em' => now()->toIso8601String(),
        'fim_em' => now()->subDay()->toIso8601String(),
        'para_todos' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('fim_em');

    $aviso = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/announcements', [
        'titulo' => 'Aviso valido',
        'conteudo' => 'Conteudo',
        'para_todos' => false,
    ])->assertCreated()->json('data');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/announcements/{$aviso['id']}/school-classes", [
        'school_class_ids' => [],
    ])->assertUnprocessable()->assertJsonValidationErrors('school_class_ids');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/announcements/{$aviso['id']}/school-classes", [
        'school_class_ids' => [$outraTurma->id + 100000],
    ])->assertUnprocessable()->assertJsonValidationErrors('school_class_ids.0');

    expect($guardian->user->exists())->toBeTrue();
});
