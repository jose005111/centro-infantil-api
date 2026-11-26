# Endpoints da API v1

Todas as rotas usam o prefixo `/api/v1`. As listagens são paginadas e aceitam apenas filtros e ordenação explicitamente permitidos. As respostas usam API Resources. Erros seguem o formato comum em português: 401, 403, 404, 409 e 422.

As permissões de cada rota estão em `docs/matriz-permissoes.md`. Rotas marcadas com `PDF` devolvem ficheiro com download autorizado.

## Autenticação e sessão

| Método | Rota | Descrição |
| --- | --- | --- |
| `POST` | `/auth/login` | Login por `nome_utilizador` e password; regenera sessão e aplica limite de tentativas. |
| `POST` | `/auth/logout` | Termina a sessão actual. |
| `GET` | `/auth/me` | Dados do utilizador autenticado. |
| `POST` | `/auth/password/change` | Troca da própria palavra-passe, incluindo temporária. |

## Utilizadores

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/users` | Lista de utilizadores. |
| `POST` | `/users` | Criação de utilizador. |
| `GET` | `/users/{user}` | Detalhe de utilizador. |
| `PATCH` | `/users/{user}` | Edição de utilizador. |
| `DELETE` | `/users/{user}` | Inactivação/eliminação lógica de utilizador. |
| `POST` | `/users/{user}/password/reset` | Reposição de palavra-passe temporária. |

## Configuração e organização

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/institution-settings` | Dados da instituição. |
| `PATCH` | `/institution-settings` | Actualização dos dados da instituição. |
| `GET` | `/academic-years` | Lista de anos lectivos. |
| `POST` | `/academic-years` | Criar ano lectivo. |
| `GET` | `/academic-years/{academicYear}` | Detalhe de ano lectivo. |
| `PATCH` | `/academic-years/{academicYear}` | Editar ano lectivo. |
| `DELETE` | `/academic-years/{academicYear}` | Remover ano lectivo. |
| `PATCH` | `/academic-years/{academicYear}/activate` | Activar ano lectivo e desactivar os restantes. |
| `GET` | `/grade-levels` | Lista de classes/anos. |
| `POST` | `/grade-levels` | Criar classe. |
| `GET` | `/grade-levels/{gradeLevel}` | Detalhe de classe. |
| `PATCH` | `/grade-levels/{gradeLevel}` | Editar classe. |
| `DELETE` | `/grade-levels/{gradeLevel}` | Remover classe. |
| `GET` | `/school-classes` | Lista de turmas. |
| `POST` | `/school-classes` | Criar turma. |
| `GET` | `/school-classes/{schoolClass}` | Detalhe de turma. |
| `PATCH` | `/school-classes/{schoolClass}` | Editar turma. |
| `DELETE` | `/school-classes/{schoolClass}` | Remover turma. |
| `GET` | `/school-classes/{schoolClass}/list/pdf` | Lista da turma em PDF. |
| `POST` | `/school-classes/{schoolClass}/caregivers` | Atribuir cuidadora à turma. |
| `DELETE` | `/school-classes/{schoolClass}/caregivers/{caregiver}` | Remover cuidadora da turma. |

## Pessoas

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/students` | Lista de alunos. |
| `POST` | `/students` | Criar aluno. |
| `GET` | `/students/{student}` | Ficha do aluno. |
| `PATCH` | `/students/{student}` | Editar ficha administrativa. |
| `DELETE` | `/students/{student}` | Inactivação lógica do aluno. |
| `GET` | `/guardians` | Lista de encarregados. |
| `POST` | `/guardians` | Criar encarregado. |
| `GET` | `/guardians/{guardian}` | Detalhe do encarregado. |
| `PATCH` | `/guardians/{guardian}` | Editar encarregado. |
| `DELETE` | `/guardians/{guardian}` | Remover encarregado. |
| `POST` | `/guardian-students` | Ligar encarregado a aluno. |
| `PATCH` | `/guardian-students/{guardianStudent}` | Editar parentesco e permissões da ligação. |
| `DELETE` | `/guardian-students/{guardianStudent}` | Remover ligação. |
| `GET` | `/caregivers` | Lista de cuidadoras/educadoras. |
| `POST` | `/caregivers` | Criar cuidadora. |
| `GET` | `/caregivers/{caregiver}` | Detalhe da cuidadora. |
| `PATCH` | `/caregivers/{caregiver}` | Editar cuidadora. |
| `DELETE` | `/caregivers/{caregiver}` | Inactivar cuidadora. |

## Matrículas e histórico de turma

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/enrollments` | Lista de matrículas. |
| `POST` | `/enrollments` | Criar matrícula. |
| `GET` | `/enrollments/{enrollment}` | Detalhe da matrícula. |
| `PATCH` | `/enrollments/{enrollment}` | Editar matrícula, sem alterar turma. |
| `DELETE` | `/enrollments/{enrollment}` | Cancelar matrícula. |
| `POST` | `/enrollments/{enrollment}/activate` | Activar matrícula com validação de vaga e encarregado principal. |
| `POST` | `/enrollments/{enrollment}/class-change` | Mudança de turma transaccional com histórico e auditoria. |
| `GET` | `/enrollments/{enrollment}/class-history` | Histórico de turmas da matrícula. |
| `GET` | `/enrollments/{enrollment}/form/pdf` | Ficha de matrícula em PDF. |

## Finanças

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/fee-types` | Lista de tipos de emolumento. |
| `POST` | `/fee-types` | Criar tipo. |
| `GET` | `/fee-types/{feeType}` | Detalhe do tipo. |
| `PATCH` | `/fee-types/{feeType}` | Editar tipo. |
| `DELETE` | `/fee-types/{feeType}` | Inactivar tipo. |
| `GET` | `/fee-prices` | Lista de preçários. |
| `POST` | `/fee-prices` | Criar preço por ano/classe. |
| `GET` | `/fee-prices/{feePrice}` | Detalhe do preço. |
| `PATCH` | `/fee-prices/{feePrice}` | Editar preço. |
| `DELETE` | `/fee-prices/{feePrice}` | Remover preço. |
| `GET` | `/late-fee-rules` | Lista de regras de multa. |
| `POST` | `/late-fee-rules` | Criar regra por ano/classe. |
| `GET` | `/late-fee-rules/{lateFeeRule}` | Detalhe da regra. |
| `PATCH` | `/late-fee-rules/{lateFeeRule}` | Editar regra. |
| `DELETE` | `/late-fee-rules/{lateFeeRule}` | Inactivar regra. |
| `POST` | `/invoices/generate-tuitions` | Gerar propinas sem duplicados. |
| `GET` | `/invoices` | Lista de facturas. |
| `POST` | `/invoices` | Criar factura. |
| `GET` | `/invoices/{invoice}` | Detalhe da factura. |
| `PATCH` | `/invoices/{invoice}` | Editar factura. |
| `POST` | `/invoices/{invoice}/cancel` | Anular factura com verificação de pagamentos. |
| `GET` | `/invoice-items` | Lista de itens. |
| `POST` | `/invoice-items/{invoiceItem}/discount` | Aplicar desconto, só gestor e auditado. |
| `POST` | `/late-fees/apply` | Execução manual/idempotente do comando de multas, quando necessário. |
| `GET` | `/payments` | Lista de pagamentos. |
| `POST` | `/payments` | Registar pagamento com alocações e avaliação de multa na mesma transacção. |
| `GET` | `/payments/{payment}` | Detalhe do pagamento. |
| `POST` | `/payments/{payment}/cancel` | Anular pagamento e reavaliar saldos/multas. |
| `GET` | `/payment-allocations` | Lista de alocações. |
| `GET` | `/receipts/{receipt}` | Detalhe do recibo com escopo por educando. |
| `GET` | `/receipts/{receipt}/pdf` | Recibo em PDF com escopo por educando. |

## Aproveitamento

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/enrollments/{enrollment}/academic-record` | Ficha académica da matrícula. |
| `POST` | `/enrollments/{enrollment}/academic-record` | Criar ficha académica. |
| `PATCH` | `/enrollments/{enrollment}/academic-record` | Editar ficha académica. |
| `GET` | `/development-areas` | Lista de áreas de desenvolvimento. |
| `POST` | `/development-areas` | Criar área. |
| `GET` | `/development-areas/{developmentArea}` | Detalhe da área. |
| `PATCH` | `/development-areas/{developmentArea}` | Editar área. |
| `DELETE` | `/development-areas/{developmentArea}` | Inactivar área. |
| `GET` | `/grading-scales` | Lista de escalas. |
| `POST` | `/grading-scales` | Criar escala e níveis numa só operação. |
| `GET` | `/grading-scales/{gradingScale}` | Detalhe da escala. |
| `PATCH` | `/grading-scales/{gradingScale}` | Editar escala não usada. |
| `DELETE` | `/grading-scales/{gradingScale}` | Remover escala não usada. |
| `GET` | `/grading-scale-levels` | Lista de níveis. |
| `GET` | `/grading-scale-levels/{gradingScaleLevel}` | Detalhe do nível. |
| `POST` | `/grading-scale-levels` | Criar nível em escala não usada. |
| `PATCH` | `/grading-scale-levels/{gradingScaleLevel}` | Editar nível em escala não usada. |
| `DELETE` | `/grading-scale-levels/{gradingScaleLevel}` | Remover nível em escala não usada. |
| `GET` | `/evaluation-periods` | Lista de períodos. |
| `POST` | `/evaluation-periods` | Criar período. |
| `GET` | `/evaluation-periods/{evaluationPeriod}` | Detalhe do período. |
| `PATCH` | `/evaluation-periods/{evaluationPeriod}` | Editar período. |
| `DELETE` | `/evaluation-periods/{evaluationPeriod}` | Remover período sem avaliações. |
| `GET` | `/development-assessments` | Lista de avaliações. |
| `POST` | `/development-assessments` | Criar avaliação; nível derivado a partir de `valor`. |
| `GET` | `/development-assessments/{developmentAssessment}` | Detalhe da avaliação. |
| `PATCH` | `/development-assessments/{developmentAssessment}` | Editar avaliação. |
| `GET` | `/daily-records` | Lista de registos diários. |
| `POST` | `/daily-records` | Criar registo diário. |
| `GET` | `/daily-records/{dailyRecord}` | Detalhe do registo diário. |
| `PATCH` | `/daily-records/{dailyRecord}` | Editar registo diário. |

## Comunicação

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/announcements` | Lista de avisos visíveis para o perfil. |
| `POST` | `/announcements` | Criar aviso. |
| `GET` | `/announcements/{announcement}` | Detalhe do aviso. |
| `PATCH` | `/announcements/{announcement}` | Editar aviso. |
| `DELETE` | `/announcements/{announcement}` | Remover aviso. |
| `POST` | `/announcements/{announcement}/school-classes` | Associar aviso a turmas. |
| `DELETE` | `/announcements/{announcement}/school-classes/{schoolClass}` | Remover associação. |
| `GET` | `/calendar-events` | Lista de actividades/calendário. |
| `POST` | `/calendar-events` | Criar actividade. |
| `GET` | `/calendar-events/{calendarEvent}` | Detalhe da actividade. |
| `PATCH` | `/calendar-events/{calendarEvent}` | Editar actividade. |
| `DELETE` | `/calendar-events/{calendarEvent}` | Remover actividade. |
| `POST` | `/calendar-events/{calendarEvent}/school-classes` | Associar actividade a turmas. |
| `DELETE` | `/calendar-events/{calendarEvent}/school-classes/{schoolClass}` | Remover associação. |

## Documentos, área do encarregado, relatórios e auditoria

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/issued-documents` | Lista de documentos emitidos. |
| `POST` | `/issued-documents` | Emitir documento com cópia dos dados. |
| `GET` | `/issued-documents/{issuedDocument}` | Detalhe do documento. |
| `GET` | `/issued-documents/{issuedDocument}/pdf` | Documento em PDF. |
| `GET` | `/guardian/students` | Educandos do encarregado. |
| `GET` | `/guardian/students/{student}` | Ficha completa do educando, só leitura. |
| `GET` | `/guardian/students/{student}/progress` | Progresso e avaliações. |
| `GET` | `/guardian/students/{student}/daily-records` | Registos diários. |
| `GET` | `/guardian/students/{student}/finances` | Facturas, alocações e saldos do educando. |
| `GET` | `/guardian/receipts/{receipt}` | Recibo limitado às alocações dos educandos do encarregado. |
| `GET` | `/reports/academic` | Relatório académico. |
| `GET` | `/reports/enrollments` | Relatório de matrículas. |
| `GET` | `/reports/payments` | Relatório de pagamentos. |
| `GET` | `/reports/debts` | Relatório de dívidas. |
| `GET` | `/audit-logs` | Consulta de auditoria, sem segredos nem dados de saúde. |

## Notas de implementação

- Cada fase implementa apenas os endpoints do seu domínio, com Form Request, Policy, Resource e testes correspondentes.
- Operações com vários registos usam transacções; numeração e vagas usam `lockForUpdate()`.
- Filtros e ordenação são implementados com allowlists; não é permitido filtrar por campos arbitrários.
- A autenticação entre domínios diferentes usa Bearer tokens do Sanctum; cookies e CSRF do desenho original não se aplicam.
- A documentação OpenAPI é gerada apenas depois da instalação aprovada de `dedoc/scramble`.
