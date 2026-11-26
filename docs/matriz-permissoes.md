# Matriz de permissões

Esta matriz é proposta para aprovação na Fase 0. Cada linha será convertida num teste Pest, incluindo tentativas de acesso por troca de IDs quando a rota usar identificadores.

## Legenda

| Símbolo | Significado |
| --- | --- |
| `S` | Permitido de forma global. |
| `E` | Permitido apenas no escopo indicado na coluna `Escopo / nota`. |
| `P` | Leitura proposta e aprovada na Fase 0 (DQ-07); equivale a leitura no escopo indicado. |
| `N` | Negado. |

O perfil `gestor` foi confirmado como administrador global (DQ-08).

## Autenticação e utilizadores

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| AUTH-01 | Login | `POST /auth/login` | S | S | S | S | `nome_utilizador` + password; sem registo público | T-AUTH-01 |
| AUTH-02 | Logout | `POST /auth/logout` | S | S | S | S | Sessão própria | T-AUTH-02 |
| AUTH-03 | Perfil actual | `GET /auth/me` | S | S | S | S | Dados mínimos do próprio utilizador | T-AUTH-03 |
| AUTH-04 | Trocar palavra-passe | `POST /auth/password/change` | S | S | S | S | Obrigatório se `deve_alterar_password` | T-AUTH-04 |
| AUTH-05 | Repor palavra-passe | `POST /users/{user}/password/reset` | S | E | N | N | Secretaria só contas `encarregado`; nunca `gestor` | T-AUTH-05 |
| USR-01 | Listar utilizadores | `GET /users` | S | N | N | N | Paginação e filtros explícitos | T-USR-01 |
| USR-02 | Criar utilizador | `POST /users` | S | N | N | N | Secretaria não cria gestores | T-USR-02 |
| USR-03 | Ver/editar/utilizador | `GET\|PATCH\|DELETE /users/{user}` | S | N | N | N | Troca de IDs testada | T-USR-03 |

## Configuração e organização

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CFG-01 | Dados da instituição | `GET\|PATCH /institution-settings` | S | N | N | N | Um único registo | T-CFG-01 |
| CFG-02 | Anos lectivos | `GET /academic-years` | S | P | P | P | Leitura operacional proposta | T-CFG-02 |
| CFG-03 | Gerir anos lectivos | `POST\|PATCH\|DELETE /academic-years` | S | N | N | N | Só um activo | T-CFG-03 |
| CFG-04 | Classes/anos | `GET /grade-levels` | S | P | P | P | Leitura operacional proposta | T-CFG-04 |
| CFG-05 | Gerir classes/anos | `POST\|PATCH\|DELETE /grade-levels` | S | N | N | N | `nome` único | T-CFG-05 |
| CFG-06 | Listar turmas | `GET /school-classes` | S | E | E | P | Cuidadora só turmas atribuídas | T-CFG-06 |
| CFG-07 | Gerir turmas | `POST\|PATCH\|DELETE /school-classes` | S | E | N | N | Capacidade sob concorrência | T-CFG-07 |
| CFG-08 | Atribuir cuidadora à turma | `POST\|DELETE /school-classes/{schoolClass}/caregivers` | S | E | N | N | Várias cuidadoras por turma | T-CFG-08 |
| CFG-09 | Lista de turma em PDF | `GET /school-classes/{schoolClass}/list/pdf` | S | E | E | P | Mesmo escopo de `CFG-06` | T-CFG-09 |

## Pessoas e matrículas

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PPL-01 | Alunos | `GET /students` | S | S | E | E | Cuidadora: só turmas actuais; encarregado: só educandos com `pode_consultar` | T-PPL-01 |
| PPL-02 | Gerir alunos | `POST\|PATCH\|DELETE /students` | S | S | N | N | Cuidadora não edita ficha administrativa | T-PPL-02 |
| PPL-03 | Encarregados | `GET /guardians` | S | S | N | N | Troca de IDs testada | T-PPL-03 |
| PPL-04 | Gerir encarregados | `POST\|PATCH\|DELETE /guardians` | S | S | N | N | Inclui criação/reposição de conta | T-PPL-04 |
| PPL-05 | Ligação aluno/encarregado | `POST\|PATCH\|DELETE /guardian-students` | S | S | N | N | Um principal e um responsável financeiro por aluno | T-PPL-05 |
| PPL-06 | Cuidadoras | `GET /caregivers` | S | S | N | N | Dados privados do pessoal não vão para encarregado | T-PPL-06 |
| PPL-07 | Gerir cuidadoras | `POST\|PATCH\|DELETE /caregivers` | S | S | N | N | Perfil `cuidadora` criado só por gestor/secretaria | T-PPL-07 |
| ENR-01 | Matrículas | `GET /enrollments` | S | S | E | E | Escopo por turma/educando | T-ENR-01 |
| ENR-02 | Gerir matrículas | `POST\|PATCH\|DELETE /enrollments` | S | S | N | N | Ano e turma coerentes | T-ENR-02 |
| ENR-03 | Activar matrícula | `POST /enrollments/{enrollment}/activate` | S | S | N | N | Exige turma, principal e vaga com `lockForUpdate` | T-ENR-03 |
| ENR-04 | Mudança de turma | `POST /enrollments/{enrollment}/class-change` | S | S | N | N | Motivo obrigatório; actualização genérica não muda turma | T-ENR-04 |
| ENR-05 | Histórico de turma | `GET /enrollments/{enrollment}/class-history` | S | S | E | E | Visível na ficha do aluno | T-ENR-05 |
| ENR-06 | Ficha de matrícula em PDF | `GET /enrollments/{enrollment}/form/pdf` | S | S | N | E | Encarregado só educandos próprios | T-ENR-06 |

## Finanças

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| FIN-01 | Tipos de emolumento | `GET /fee-types` | S | P | N | N | Leitura proposta para secretaria | T-FIN-01 |
| FIN-02 | Gerir tipos | `POST\|PATCH\|DELETE /fee-types` | S | N | N | N | `propina\|servico` | T-FIN-02 |
| FIN-03 | Preçários | `GET /fee-prices` | S | P | N | N | Prioridade classe/ano | T-FIN-03 |
| FIN-04 | Gerir preçários | `POST\|PATCH\|DELETE /fee-prices` | S | N | N | N | `classe_chave` | T-FIN-04 |
| FIN-05 | Regras de multa | `GET /late-fee-rules` | S | P | N | N | Regra da classe prevalece | T-FIN-05 |
| FIN-06 | Gerir regras de multa | `POST\|PATCH\|DELETE /late-fee-rules` | S | N | N | N | DQ-06 | T-FIN-06 |
| FIN-07 | Gerar propinas | `POST /invoices/generate-tuitions` | S | S | N | N | Sem duplicados por `chave_cobranca` | T-FIN-07 |
| FIN-08 | Facturas | `GET /invoices` | S | S | N | E | Encarregado só facturas dos educandos | T-FIN-08 |
| FIN-09 | Gerir facturas | `POST\|PATCH /invoices` | S | S | N | N | Cuidadora nunca vê finanças | T-FIN-09 |
| FIN-10 | Anular factura | `POST /invoices/{invoice}/cancel` | S | N | N | N | Bloqueada se houver pagamentos confirmados | T-FIN-10 |
| FIN-11 | Desconto em item | `POST /invoice-items/{item}/discount` | S | N | N | N | Só gestor; auditado | T-FIN-11 |
| FIN-12 | Itens da factura | `GET /invoice-items` | S | S | N | E | Encarregado só itens dos educandos | T-FIN-12 |
| FIN-13 | Pagamentos | `GET /payments` | S | S | N | E | Encarregado só alocações dos educandos | T-FIN-13 |
| FIN-14 | Registar pagamento | `POST /payments` | S | S | N | N | Parcial permitido; transacção com alocações | T-FIN-14 |
| FIN-15 | Anular pagamento | `POST /payments/{payment}/cancel` | S | N | N | N | Reavaliar multas e estados | T-FIN-15 |
| FIN-16 | Alocações | `GET /payment-allocations` | S | S | N | E | Limite por educando | T-FIN-16 |
| FIN-17 | Recibo em PDF | `GET /receipts/{receipt}/pdf` | S | S | N | E | Recibo partilhado limitado por educando | T-FIN-17 |
| FIN-18 | Relatório de pagamentos/dívidas | `GET /reports/payments`, `GET /reports/debts` | S | P | N | N | Leitura proposta para secretaria | T-FIN-18 |

## Aproveitamento, comunicação e documentos

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| EDU-01 | Ficha académica | `GET\|POST\|PATCH /enrollments/{enrollment}/academic-record` | S | S | N | E | Cuidadora não edita ficha administrativa | T-EDU-01 |
| EDU-02 | Áreas de desenvolvimento | `GET /development-areas` | S | P | P | P | Leitura proposta | T-EDU-02 |
| EDU-03 | Gerir áreas | `POST\|PATCH\|DELETE /development-areas` | S | N | N | N | Nomes únicos | T-EDU-03 |
| EDU-04 | Escalas | `GET /grading-scales` | S | P | P | P | Uma activa por ano | T-EDU-04 |
| EDU-05 | Gerir escalas e níveis | `POST\|PATCH\|DELETE /grading-scales`, `/grading-scale-levels` | S | N | N | N | Gravação atómica; escala usada não se altera | T-EDU-05 |
| EDU-06 | Períodos | `GET /evaluation-periods` | S | P | P | P | Sem sobreposição | T-EDU-06 |
| EDU-07 | Gerir períodos | `POST\|PATCH\|DELETE /evaluation-periods` | S | N | N | N | Definido pela administração | T-EDU-07 |
| EDU-08 | Avaliações | `GET /development-assessments` | S | S | E | E | Cuidadora só turmas; encarregado só educandos | T-EDU-08 |
| EDU-09 | Criar/editar avaliação | `POST\|PATCH /development-assessments` | S | S | E | N | `valor` inteiro; nível calculado pela API | T-EDU-09 |
| EDU-10 | Registos diários | `GET /daily-records` | S | S | E | E | Mesmo escopo de `EDU-08` | T-EDU-10 |
| EDU-11 | Criar/editar registo diário | `POST\|PATCH /daily-records` | S | S | E | N | Data tem de coincidir com presença e atribuição | T-EDU-11 |
| COM-01 | Avisos | `GET /announcements` | S | S | E | E | Publicados, não expirados, gerais ou das turmas | T-COM-01 |
| COM-02 | Gerir avisos | `POST\|PATCH\|DELETE /announcements` | S | S | N | N | Regra 13 mantida | T-COM-02 |
| COM-03 | Actividades/calendário | `GET /calendar-events` | S | S | E | E | Mesmo escopo de `COM-01` | T-COM-03 |
| COM-04 | Gerir actividades | `POST\|PATCH\|DELETE /calendar-events` | S | S | N | N | Ligação a turmas | T-COM-04 |
| DOC-01 | Documentos emitidos | `GET /issued-documents` | S | S | N | E | Cópia dos dados no momento da emissão | T-DOC-01 |
| DOC-02 | Emitir documento | `POST /issued-documents` | S | S | N | N | Numeração por `document_sequences` | T-DOC-02 |
| DOC-03 | Documento em PDF | `GET /issued-documents/{document}/pdf` | S | S | N | E | Só educandos do encarregado | T-DOC-03 |

## Área do encarregado e auditoria

| ID | Recurso / acção | Endpoint | Gestor | Secretaria | Cuidadora | Encarregado | Escopo / nota | Teste |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| GUARD-01 | Educandos | `GET /guardian/students` | N | N | N | E | Só com `pode_consultar = true` | T-GUARD-01 |
| GUARD-02 | Ficha completa do educando | `GET /guardian/students/{student}` | N | N | N | E | Inclui saúde, turma e histórico | T-GUARD-02 |
| GUARD-03 | Progresso e avaliações | `GET /guardian/students/{student}/progress` | N | N | N | E | Troca de ID de aluno testada | T-GUARD-03 |
| GUARD-04 | Registos diários | `GET /guardian/students/{student}/daily-records` | N | N | N | E | Sem `visivel_encarregado` | T-GUARD-04 |
| GUARD-05 | Finanças do educando | `GET /guardian/students/{student}/finances` | N | N | N | E | Só facturas e alocações do educando | T-GUARD-05 |
| GUARD-06 | Recibo partilhado | `GET /guardian/receipts/{receipt}` | N | N | N | E | Valores limitados por educando | T-GUARD-06 |
| AUD-01 | Registos de auditoria | `GET /audit-logs` | S | N | N | N | Nunca expor segredos ou dados de saúde | T-AUD-01 |

## Regras comuns dos testes

- Cada teste de `S` verifica o caminho de sucesso e a resposta esperada.
- Cada teste de `N` verifica `403`, ou `404` quando o recurso não deve ser revelado.
- Cada teste de `E` verifica acesso permitido dentro do escopo e recusa fora dele.
- Em rotas com `{user}`, `{student}`, `{enrollment}`, `{invoice}`, `{payment}`, `{receipt}` ou `{schoolClass}`, trocar o ID por outro recurso e confirmar recusa.
- Nenhum teste usa dados reais; todos os dados vêm de factories com dados fictícios.
