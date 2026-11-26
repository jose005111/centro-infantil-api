# FASE 2 — Alunos, pessoas, turmas e matrículas

## Estado

Concluída. A cadeia `grade_levels → academic_years → school_classes → enrollments → enrollment_class_histories` e o grafo de pessoas estão implementados, com isolamento por turma/educando,PDFs e migração validada numa base MySQL vazia.

## Tabelas acrescentadas

- `grade_levels`: classe/ano com `nome` único, `ordem` e `activo`.
- `academic_years`: ano lectivo com datas; coluna gerada `activa_chave` garante no máximo um ano activo.
- `students`: ficha administrativa e de saúde, com eliminação lógica.
- `guardians` e `guardian_student`: encarregados com conta opcional; colunas geradas `principal_chave` e `financeiro_chave` garantem um principal e um responsável financeiro por aluno.
- `caregivers` e `caregiver_school_class`: cuidadora/educadora com conta opcional e atribuição por turma, não directa a crianças.
- `school_classes`: turma por ano lectivo e classe, com `turno`, `sala` e `capacidade`; `U(id, academic_year_id)` permite FKs compostas.
- `enrollments`: matrícula por aluno e ano, com `U(id, academic_year_id)` e FK composta para a turma.
- `enrollment_class_histories`: períodos por turma; `data_fim` é exclusiva e igual à `data_inicio` seguinte; coluna gerada `aberta_chave` impede dois períodos abertos.

## Endpoints implementados

| Método | Endpoint | Regra principal |
| --- | --- | --- |
| `GET\|POST` | `/academic-years` | Leitura operacional; criação só gestor. |
| `GET\|PATCH\|DELETE` | `/academic-years/{academicYear}` | Edição/remoção só gestor; remoção bloqueada se houver dependências. |
| `PATCH` | `/academic-years/{academicYear}/activate` | Desactiva os outros anos lectivos na mesma transacção. |
| `GET\|POST` | `/grade-levels` | Leitura operacional; criação só gestor. |
| `GET\|PATCH\|DELETE` | `/grade-levels/{gradeLevel}` | Edição/remoção só gestor; remoção bloqueada se houver turmas. |
| `GET\|POST` | `/school-classes` | Cuidadora vê só turmas atribuídas; encarregado vê só turmas dos educandos. |
| `GET\|PATCH\|DELETE` | `/school-classes/{schoolClass}` | Gestor/secretaria; capacidade nunca inferior a matrículas activas. |
| `POST` | `/school-classes/{schoolClass}/caregivers` | Atribui cuidadora à turma com `data_inicio` até hoje. |
| `DELETE` | `/school-classes/{schoolClass}/caregivers/{caregiver}` | Fecha a atribuição com `data_fim = hoje`. |
| `GET` | `/school-classes/{schoolClass}/list/pdf` | Mesmo escopo de leitura da turma. |
| `GET\|POST` | `/students` | Leitura por escopo; escrita gestor/secretaria. |
| `GET\|PATCH\|DELETE` | `/students/{student}` | Troca de IDs não permite ver alunos de outro encarregado. |
| `GET\|POST` | `/guardians` | Gestor/secretaria; `conta` opcional cria utilizador `encarregado`. |
| `GET\|PATCH\|DELETE` | `/guardians/{guardian}` | Gestor/secretaria. |
| `GET\|POST` | `/guardian-students` | Um principal e um responsável financeiro por aluno. |
| `GET\|PATCH\|DELETE` | `/guardian-students/{guardianStudent}` | Gestor/secretaria; edição de parentesco e permissões. |
| `GET\|POST` | `/caregivers` | Gestor/secretaria; `conta` opcional cria utilizador `cuidadora`. |
| `GET\|PATCH\|DELETE` | `/caregivers/{caregiver}` | Gestor/secretaria; encarregado não tem acesso. |
| `GET\|POST` | `/enrollments` | Escopo por turma/educando; criação gera `MAT-ANO-0001`. |
| `GET\|PATCH\|DELETE` | `/enrollments/{enrollment}` | `PATCH` nunca altera a turma; `DELETE` cancela e fecha histórico. |
| `POST` | `/enrollments/{enrollment}/activate` | Exige turma, encarregado principal e vaga com `lockForUpdate()`. |
| `POST` | `/enrollments/{enrollment}/class-change` | Transaccional, com motivo obrigatório, vaga, histórico e auditoria. |
| `GET` | `/enrollments/{enrollment}/class-history` | Escopo por turma/educando. |
| `GET` | `/enrollments/{enrollment}/form/pdf` | Gestor/secretaria/encarregado do educando; cuidadora sem acesso. |

## Decisões aplicadas

- `grade_level` é a classe/ano; `school_class` é a turma dentro dela. Podem existir várias turmas por classe.
- `enrollments.school_class_id` é a turma actual. A primeira atribuição cria o histórico e a mudança de turma usa endpoint próprio.
- Activação e mudança de turma usam transacção com `lockForUpdate()` na matrícula e na turma; turma cheia devolve 409.
- Não há mudanças com data futura nesta versão: `data_fim` e `data_inicio` usam sempre o dia corrente em `Africa/Luanda`.
- Contas de encarregado/cuidadora criadas no mesmo payload devolvem `password_temporaria` uma única vez; a palavra-passe não entra em Resources nem em `audit_logs`.
- Listagens usam `QueryBuilder` com filtros/ordenação explícitos e `visibleTo()` nos modelos para isolamento por perfil.
- PDFs usam `barryvdh/laravel-dompdf` com fonte `DejaVu Sans` e cabeçalho dos dados da instituição.

## Verificação executada

- `DB_DATABASE=centro_infantil_test php artisan migrate:fresh --seed --force --no-interaction` — 18 migrations aplicadas e seeders executados. `ManagerSeeder` avisa quando `GESTOR_PASSWORD` não está definido, comportamento já expectável da Fase 1.
- `php artisan route:list --path=api --except-vendor` — 60 rotas `/api/v1` listadas.
- `vendor/bin/pint --dirty --format agent` — passed.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — passed, 0 erros.
- `php artisan test --compact` — **82 passed, 339 assertions** (48 testes novos de Fase 2: `OrganizationTest`, `PeopleTest` e `EnrollmentTest`).

## Testes adicionados

- `tests/Feature/OrganizationTest.php` — anos activos, permissões, turmas, atribuição de cuidadoras, capacidade e lista PDF.
- `tests/Feature/PeopleTest.php` — fichas, escopo do encarregado, contas temporárias, ligações principal/financeira e negação a cuidadora/encarregado.
- `tests/Feature/EnrollmentTest.php` — numeração, coerência ano/turma, activação concorrencial com vaga, histórico, mudança de turma, cancelamento, PDF e auditoria.

## Pendências

- DQ-02 (`fee_types.categoria` → `propina|servico`) foi resolvida na Fase 3.
- O histórico de turma não altera facturas já emitidas; a Fase 3 avalia apenas saldos em aberto e não recalcula facturas fechadas.
- As tabelas das fases 4 a 6 permanecem por criar na ordem de dependências de `docs/fase-0.md`.
