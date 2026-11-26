# FASE 0 — Análise e preparação

## Resumo do entendimento

- A base teórica é `docs/Base de Dados.md` (28 tabelas de negócio), mas a secção `ALTERAÇÕES AO MODELO` de `docs/plano-de-acao.md` prevalece e eleva o modelo para **34 tabelas de negócio**.
- As respostas da secção 11 do documento de base já estão incorporadas no plano: cuidadoras com conta, atribuição à turma, multas, escala definida pela administração e histórico de turma.
- O trabalho já existente no repositório (migrations, models, factories, seeders e testes para 28 tabelas) é um **rascunho desatualizado**. Por decisão do projeto, será substituído pelo modelo revisto, não usado como base de produção.
- O plano exige uma fase de cada vez e aprovação no fim de cada fase. Nesta Fase 0 não se altera código de aplicação: apenas se entregam documentos, matriz e lista de endpoints.
- Stack confirmada: Laravel 13, PHP 8.3+, MySQL 8.4 (InnoDB, `utf8mb4`). Testes de integridade em MySQL, nunca em SQLite.
- Convenções: inglês para tabelas, models, relações, classes e rotas; português sem acentos para campos de negócio e JSON; `*_id`, campos Laravel e autoria em inglês; mensagens de erro/validação em português; fuso `Africa/Luanda`; datas ISO 8601.
- Dinheiro em kwanzas, `decimal(12,2)`, com BCMath ou equivalente — nunca `float`. Em JSON, valores monetários são strings.
- Estados e tipos são Enums PHP. API REST em `/api/v1`, controllers finos, Form Requests, Policies, API Resources e Actions/Services para regras de negócio.
- Listagens paginadas; filtros e ordenação apenas em campos explicitamente permitidos. Erros consistentes: 401, 403, 404, 409 e 422. Operações com vários registos usam transacções e `lockForUpdate()` quando há concorrência.
- Para os quatro perfis fixos usam-se Enums e Policies, sem pacote de permissões. Auditoria usa `audit_logs`.

## Decisões já confirmadas

| ID | Decisão |
| --- | --- |
| D-01 | `users.perfil` passa a ter quatro valores: `gestor`, `secretaria`, `cuidadora`, `encarregado`. |
| D-02 | Cuidadoras/educadoras têm conta; `caregivers.user_id` é opcional e único; `User hasOne Caregiver`. |
| D-03 | A atribuição é à turma por `caregiver_school_class`, nunca directamente à criança. |
| D-04 | `classe`/ano (`grade_level`) e `turma` (`school_class`) são conceitos distintos; pode haver várias turmas por classe. |
| D-05 | Mais de uma cuidadora pode estar vinculada à mesma turma. |
| D-06 | A multa aplica-se uma única vez; quando percentual, incide sobre o saldo em dívida no fim do prazo. |
| D-07 | Notas são inteiros com descrições definidas pela administração; os exemplos `Mau`, `Bom`, `Muito Bom` não são fixos no código. |
| D-08 | O histórico de mudanças de turma é obrigatório na ficha do aluno. |
| D-09 | O encarregado vê ficha, saúde, turma, histórico, progresso, avaliações, registos diários e finanças dos seus educandos, sempre com `guardian_student.pode_consultar = true`. |
| D-10 | Recibos/pagamentos partilhados por vários alunos mostram apenas as facturas e alocações dos educandos do encarregado. Confirmado pelo utilizador nesta Fase 0. |
| D-11 | Isenções são representadas por desconto de 100% no item, com motivo e auditoria. O modelo mantém 34 tabelas. |
| D-12 | A base MySQL de teste chama-se `centro_infantil_test`; credenciais ficam apenas em variáveis de ambiente / `.env.testing`. |
| D-13 | O gestor é administrador global, conforme assumido na matriz de permissões. |
| D-14 | O cliente envia `valor`, escala e período na avaliação; o nível é derivado e validado pela API. |
| D-15 | Regras de multa são editadas no próprio registo, sem histórico de versões. Multas já aplicadas não são recalculadas. |
| D-16 | Todas as leituras marcadas como `P` na matriz de permissões foram aprovadas. |

## Contradições e dúvidas (estado actual)

Estas perguntas bloqueiam a implementação das fases indicadas, porque afectam dados, dinheiro ou permissões.

| ID | Tema | Impacto | Decisão necessária | Fase |
| --- | --- | --- | --- | --- |
| DQ-01 | Isenções de serviços e mensalidades: o plano pede isenção com motivos e documentação, mas não cria tabela para isso no modelo de 34 tabelas. | Dinheiro/dados | **Resolvido (D-11):** `desconto = 100%` no item, com motivo no próprio item e auditoria; sem tabela adicional. | 3 |
| DQ-02 | `fee_types.categoria` passa de cinco valores para `propina|servico`. | Dados/dinheiro | **Resolvido:** `propina` mantém-se; `matricula`, `confirmacao`, `uniforme` e `outro` passam a `servico`. | 3 |
| DQ-03 | Sanctum com cookies e CSRF exige cliente e API no mesmo domínio principal. | Autenticação | **Resolvido:** domínios diferentes; aprovado Bearer tokens com Sanctum, sem cookies/CSRF. | 1 |
| DQ-04 | Em `development_assessments`, o cliente envia `valor`; a API calcula o nível. O modelo também lista `grading_scale_level_id`. | Validação | **Resolvido (D-14):** cliente envia `valor`, escala e período; `grading_scale_level_id` é derivado e validado pela API. | 4 |
| DQ-05 | Testes de integridade devem correr em MySQL. | Verificação | **Resolvido (D-12):** `centro_infantil_test`; credenciais em variáveis de ambiente / `.env.testing`. | 0/1 |
| DQ-06 | `late_fee_rules` tem `U(academic_year_id, classe_chave)` e `activo`. | Dinheiro | **Resolvido (D-15):** regra editada no próprio registo, sem versões; multas já aplicadas não são recalculadas. | 3 |
| DQ-07 | O plano detalha gestão para gestor/secretaria, mas não diz explicitamente quais tabelas de configuração (`grade_levels`, `grading_scales`, `evaluation_periods`, `late_fee_rules`) podem ser apenas listadas por outras perfis. | Permissões | **Resolvido (D-16):** todas as leituras `P` da matriz foram aprovadas. | 1-5 |
| DQ-08 | O plano não afirma explicitamente que o gestor tem acesso global a todas as áreas operacionais. | Permissões | **Resolvido (D-13):** gestor confirmado como administrador global. | 1-6 |

## Autenticação aprovada para domínios diferentes

O plano original prevê Sanctum com cookies e CSRF no mesmo domínio principal. Como o React e a API estão em domínios diferentes, essa configuração não se aplica.

| Opção | Decisão | Descrição |
| --- | --- | --- |
| Sanctum com `personal_access_tokens` e `Authorization: Bearer` | **Aprovada** | CORS restrito à origem exata do React, HTTPS obrigatório, token guardado em memória no cliente e revogado no logout. Não usa cookies nem CSRF. |
| Proxy reverso no mesmo domínio | Não escolhida | Manteria cookies e CSRF, mas exige alteração de alojamento. |
| Cookies `SameSite=None; Secure` entre domínios | Não escolhida | Risco de bloqueio de cookies de terceiros pelos browsers. |

Configuração aplicada: `SANCTUM_TOKEN_EXPIRATION=1440`, limpeza diária de tokens expirados (`sanctum:prune-expired --hours=24`) e `CORS_ALLOWED_ORIGINS` restrito.

## Preparação aplicada após aprovação desta Fase 0

O projecto já existe; a configuração abaixo foi aplicada antes da Fase 1.

| Configuração | Estado |
| --- | --- |
| Fuso horário | Aplicado: `Africa/Luanda` em `config/app.php` e `APP_TIMEZONE`. |
| Testes | Aplicado: MySQL `centro_infantil_test` em `phpunit.xml`; credenciais em variáveis de ambiente. |
| Erros | Aplicado: respostas JSON 401/403/404/409/422 em português em `bootstrap/app.php`. |
| Segurança | Aplicado: CORS restrito e `supports_credentials=false`. Pendente na implementação: HTTPS, armazenamento privado e validação de ficheiros. |
| Autenticação entre domínios | Aplicado: Bearer tokens com Sanctum, expiração de 24 h e limpeza diária. |
| Ambiente | Aplicado: `.env.testing.example` e `.env.testing` ignorado pelo Git. |
| Qualidade | Aplicado: Pest, Pint, Larastan e workflow de CI. |

### Pacotes

Os pacotes seguintes estavam pré-aprovados no plano. Foram instalados com o Composer a resolver versões e sem `--ignore-platform-reqs`.

| Pacote | Problema que resolve | Alternativa nativa | Versão instalada |
| --- | --- | --- | --- |
| `laravel/sanctum` | Autenticação da API | Sessões Laravel puras | `4.5.0` |
| `barryvdh/laravel-dompdf` | Geração de PDF (fichas, listas, recibos) | Renderização HTML do browser, sem PDF no servidor | `3.1.2` |
| `spatie/laravel-query-builder` | Filtros e ordenação explícitos e seguros | Query builder manual com allowlists | `7.3.9` |
| `dedoc/scramble` | Documentação OpenAPI a partir das rotas | Documentação manual em Markdown | `0.13.55` |
| `larastan/larastan` | Análise estática para Laravel | PHPStan sem extensões Laravel | `3.15.0` |
| `maatwebsite/excel` | Importação de dados antigos e exportação de relatórios | Modelo Excel normalizado + leitura manual | Condicional: não instalado |

`pestphp/pest`, `pestphp/pest-plugin-laravel` e `laravel/pint` já estavam instalados.

## Ordem das migrations

A ordem respeita dependências. Estas migrations devem correr numa base vazia de teste; o rascunho actual de 28 tabelas será substituído, não incrementado.

1. `users` e tabelas técnicas (`cache`, `jobs`, `sessions`, `password_reset_tokens`, `personal_access_tokens`)
2. `institution_settings`
3. `document_sequences`
4. `audit_logs`
5. `grade_levels`
6. `students`, `guardians`, `guardian_student`
7. `caregivers` (com `user_id`)
8. `academic_years`
9. `school_classes` (com `grade_level_id`)
10. `caregiver_school_class`
11. `enrollments` (com `U(id, academic_year_id)`)
12. `enrollment_class_histories`
13. `grading_scales`
14. `grading_scale_levels`
15. `evaluation_periods`
16. `development_areas`
17. `academic_records`
18. `development_assessments` (com escala, nível calculado e período)
19. `daily_records` (sem `visivel_encarregado`)
20. `fee_types`
21. `late_fee_rules`
22. `fee_prices` (com `grade_level_id` e `classe_chave`)
23. `invoices`
24. `invoice_items` (com campos de multa)
25. `payments`
26. `payment_allocations`
27. `receipts`
28. `calendar_events`, `announcements`
29. `calendar_event_school_class`, `announcement_school_class`
30. `issued_documents`

Seeders iniciais: gestor com palavra-passe por variável de ambiente, dados da instituição, níveis/classes propostos, tipos de emolumento (`propina`/`servico`) e áreas de desenvolvimento. Escalas, períodos e regras de multa não são semeados com valores fixos, porque são definidos pela administração.

## Documentos desta Fase 0

- `docs/modelo-revisto.md` — modelo de 34 tabelas, relações e regras de integridade.
- `docs/matriz-permissoes.md` — matriz por perfil, com identificadores de teste.
- `docs/endpoints.md` — lista de endpoints `/api/v1`.

## Critérios de aceitação

- Quatro documentos entregues e coerentes entre si.
- Dúvidas com impacto em dados, dinheiro ou permissões explicitamente listadas e decididas, excepto DQ-02.
- Nenhuma migration, factory ou seeder de negócio alterado nesta fase; ajustes de preparação, dois models do rascunho e teste de formato de erro alterados.
- Fase 0, preparação e pacotes aprovados e instalados; verificação com Pint, Larastan e Pest passou.
- Alternativa de autenticação aprovada e configurada; apenas DQ-02 fica em aberto para a Fase 3.
