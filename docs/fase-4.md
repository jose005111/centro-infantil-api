# FASE 4 — Aproveitamento, ficha académica e comunicação

## Estado

Implementada. A cadeia `grading_scales → grading_scale_levels → evaluation_periods → development_assessments`, a ficha académica, os registos diários e a comunicação com turmas estão concluídos. Aguarda aprovação para iniciar a Fase 5.

## Tabelas acrescentadas

- `development_areas`: áreas de desenvolvimento usadas nas avaliações.
- `grading_scales`: escala de avaliação por ano lectivo, com chave gerada para garantir uma escala activa por ano.
- `grading_scale_levels`: níveis contínuos e não sobrepostos de cada escala.
- `evaluation_periods`: períodos de avaliação dentro do ano lectivo.
- `academic_records`: ficha académica por matrícula.
- `development_assessments`: avaliação por matrícula, área e período, com nível derivado do valor.
- `daily_records`: registo diário por matrícula e data, com presença e campos de cuidado.
- `calendar_events`: eventos do calendário com publicação e validade.
- `announcements`: avisos com publicação e validade.
- `calendar_event_school_class`: associação de eventos a turmas.
- `announcement_school_class`: associação de avisos a turmas.

## Endpoints implementados

| Método | Endpoint | Regra principal |
| --- | --- | --- |
| `GET\|POST` | `/development-areas` | Leitura operacional; criação só gestor. |
| `GET\|PATCH\|DELETE` | `/development-areas/{developmentArea}` | Edição/remoção só gestor. |
| `GET\|POST` | `/grading-scales` | Leitura operacional; criação só gestor; níveis enviados no mesmo payload. |
| `GET\|PATCH\|DELETE` | `/grading-scales/{gradingScale}` | Bloqueia alteração/remoção de escala já usada em avaliações. |
| `GET\|POST` | `/grading-scale-levels` | Criação só gestor; valida intervalo dentro da escala. |
| `GET\|PATCH\|DELETE` | `/grading-scale-levels/{gradingScaleLevel}` | Bloqueia remoção de nível já usado. |
| `GET\|POST` | `/evaluation-periods` | Períodos dentro do ano lectivo e sem sobreposição. |
| `GET\|PATCH\|DELETE` | `/evaluation-periods/{evaluationPeriod}` | Bloqueia remoção de período já usado. |
| `GET\|POST\|PATCH` | `/enrollments/{enrollment}/academic-record` | Ficha por matrícula; gestor/secretaria escrevem; encarregado lê apenas o educando. |
| `GET\|POST\|PATCH` | `/development-assessments` | Nível derivado de `valor`; cliente não envia `grading_scale_level_id`. |
| `GET\|PATCH` | `/development-assessments/{developmentAssessment}` | Escopo por aluno/turma/encarregado. |
| `GET\|POST` | `/daily-records` | Upsert por matrícula e data; valida turma, história e atribuição da cuidadora. |
| `GET\|PATCH` | `/daily-records/{dailyRecord}` | Escopo por aluno/turma/encarregado. |
| `GET\|POST` | `/announcements` | Publicação por gestor/secretaria; leitura com filtro de visibilidade. |
| `GET\|PATCH\|DELETE` | `/announcements/{announcement}` | Remoção lógica; edição e associação de turmas só gestor/secretaria. |
| `POST` | `/announcements/{announcement}/school-classes` | Associa aviso a várias turmas. |
| `DELETE` | `/announcements/{announcement}/school-classes/{schoolClass}` | Remove associação do aviso à turma. |
| `GET\|POST` | `/calendar-events` | Criação por gestor/secretaria; leitura com filtro de visibilidade. |
| `GET\|PATCH\|DELETE` | `/calendar-events/{calendarEvent}` | Remoção lógica; edição e associação de turmas só gestor/secretaria. |
| `POST` | `/calendar-events/{calendarEvent}/school-classes` | Associa evento a várias turmas. |
| `DELETE` | `/calendar-events/{calendarEvent}/school-classes/{schoolClass}` | Remove associação do evento à turma. |

## Decisões aplicadas

- Os `DELETE` de escalas, níveis e períodos pedidos na matriz foram incluídos e alinhados em `docs/endpoints.md`.
- As tabelas de associação de avisos/eventos a turmas usam `id`, `timestamps` e par único, seguindo a convenção já usada por `caregiver_school_class`, em vez de chave primária composta.
- Apenas `development_areas` são semeadas; escalas, níveis e períodos ficam para configuração durante a implementação.
- Níveis de escala são intervalos fechados, contínuos e não sobrepostos; falhas devolvem 409.
- Uma escala ou período usado em avaliação não pode ser alterado ou removido; é necessário criar outro.
- Uma escala activa por ano lectivo é garantida por chave gerada no banco.
- A avaliação deriva `grading_scale_level_id` de `valor`; o cliente não pode enviar o nível.
- A data de avaliação/registo é validada contra matrícula activa, histórico de turma e atribuição activa da cuidadora.
- `visivel_encarregado` foi removido; a presença é gravada em `daily_records.presenca`.
- `daily_records` tem unicidade por matrícula e data, pelo que um segundo `POST` actualiza o registo existente.
- A auditoria regista criação/edição/remoção sem incluir dados sensíveis dos registos diários.
- Avisos e eventos são visíveis quando publicados, não expirados e globais ou associados à turma do utilizador; gestor/secretaria vêem todos.
- O campo de data da resposta de registo diário chama-se `data_registo` para não colidir com o envelope `data` dos Resources.
- Durante os testes foram corrigidos três problemas reais: `UpdateAcademicRecordRequest` chamava a policy `update` com a classe em vez da instância, `DevelopmentAreaController::store` não atualizava o modelo após `create()` e `DailyRecordResource` devolvia o registo sem envelope por causa da colisão de `data`.

## Verificação executada

- `DB_DATABASE=centro_infantil_test php artisan migrate:fresh --seed --force --no-interaction` — 36 migrations aplicadas e seeders executados. `ManagerSeeder` avisa quando `GESTOR_PASSWORD` não está definido, comportamento já expectável da Fase 1.
- `php artisan route:list --path=api --except-vendor` — 140 rotas `/api/v1` listadas, 45 acrescentadas nesta fase.
- `vendor/bin/pint --dirty --format agent` — passed.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — passed, 0 erros.
- `php artisan test --compact tests/Feature/AcademicTest.php tests/Feature/CommunicationTest.php` — **25 passed, 295 assertions**.
- `php artisan test --compact` — **123 passed, 700 assertions**.
- `git diff --check` — passed.

## Testes adicionados

- `tests/Feature/AcademicTest.php` — ficha académica, áreas, escalas, níveis, períodos, avaliações, registos diários, permissões e troca de IDs.
- `tests/Feature/CommunicationTest.php` — avisos, eventos, publicação, expiração, associação de turmas, permissões e troca de IDs.

## Pendências

- Fase 5 (área do encarregado, documentos e relatórios) não iniciada; aguarda aprovação.
- Fase 6 (consolidação e entrega) permanece por executar.
