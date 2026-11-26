# Modelo revisto — 34 tabelas de negócio

Este documento substitui `docs/Base de Dados.md` para efeitos de implementação. A precedência é: `docs/plano-de-acao.md` → secção `ALTERAÇÕES AO MODELO` → este documento → `docs/Base de Dados.md`.

## 1. Convenções

- Tabelas: inglês, plural, `snake_case`. Pivots simples: singular e ordem alfabética.
- Models e relações: inglês. Campos de negócio e JSON: português sem acentos nem cedilhas.
- Excepções: `id`, `*_id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, campos de autoria (`issued_by`, `changed_by`, `created_by`) e polimórficos (`auditable_type`).
- Todas as tabelas têm `id` e `timestamps`, excepto pivots simples e `audit_logs` (só `created_at`).
- `SD` indica `softDeletes`. `?` indica opcional. `U` indica restrição de unicidade.
- Dinheiro: `decimal(12,2)` em kwanzas, calculado com BCMath ou equivalente, nunca `float`.
- Estados e tipos: `string` na base de dados e Enum PHP no código.
- Chaves estrangeiras usam `restrictOnDelete()` por omissão.
- Registos financeiros não se apagam; anulam-se.

## 2. Lista das 34 tabelas

| # | Tabela | Model | Grupo | Alteração face ao modelo base |
| --- | --- | --- | --- | --- |
| 1 | `users` | `User` | Base/perfis | `perfil` inclui `cuidadora` |
| 2 | `guardians` | `Guardian` | Pessoas | sem alteração estrutural |
| 3 | `students` | `Student` | Pessoas | sem alteração estrutural |
| 4 | `guardian_student` | `GuardianStudent` | Pessoas | pivot com `id`, sem alteração |
| 5 | `caregivers` | `Caregiver` | Pessoas | acrescenta `user_id` |
| 6 | `grade_levels` | `GradeLevel` | Organização | **nova** |
| 7 | `academic_years` | `AcademicYear` | Organização | sem alteração |
| 8 | `school_classes` | `SchoolClass` | Organização | acrescenta `grade_level_id` |
| 9 | `caregiver_school_class` | `CaregiverSchoolClass` | Organização | pivot com `id`, sem alteração |
| 10 | `enrollments` | `Enrollment` | Matrículas | acrescenta `U(id, academic_year_id)` |
| 11 | `enrollment_class_histories` | `EnrollmentClassHistory` | Matrículas | **nova** |
| 12 | `fee_types` | `FeeType` | Finanças | `categoria` passa a `propina|servico` |
| 13 | `fee_prices` | `FeePrice` | Finanças | `grade_level_id`, `classe_chave`; sem FK para turma |
| 14 | `late_fee_rules` | `LateFeeRule` | Finanças | **nova** |
| 15 | `invoices` | `Invoice` | Finanças | sem alteração estrutural |
| 16 | `invoice_items` | `InvoiceItem` | Finanças | acrescenta campos de multa |
| 17 | `payments` | `Payment` | Finanças | sem alteração estrutural |
| 18 | `payment_allocations` | `PaymentAllocation` | Finanças | sem alteração |
| 19 | `receipts` | `Receipt` | Finanças | sem alteração |
| 20 | `document_sequences` | `DocumentSequence` | Finanças/documentos | sem alteração |
| 21 | `academic_records` | `AcademicRecord` | Aproveitamento | sem alteração |
| 22 | `development_areas` | `DevelopmentArea` | Aproveitamento | sem alteração |
| 23 | `grading_scales` | `GradingScale` | Aproveitamento | **nova** |
| 24 | `grading_scale_levels` | `GradingScaleLevel` | Aproveitamento | **nova** |
| 25 | `evaluation_periods` | `EvaluationPeriod` | Aproveitamento | **nova** |
| 26 | `development_assessments` | `DevelopmentAssessment` | Aproveitamento | escala, nível calculado e período |
| 27 | `daily_records` | `DailyRecord` | Aproveitamento | remove `visivel_encarregado` |
| 28 | `calendar_events` | `CalendarEvent` | Comunicação | sem alteração |
| 29 | `announcements` | `Announcement` | Comunicação | sem alteração |
| 30 | `calendar_event_school_class` | `CalendarEventSchoolClass` | Comunicação | pivot simples |
| 31 | `announcement_school_class` | `AnnouncementSchoolClass` | Comunicação | pivot simples |
| 32 | `issued_documents` | `IssuedDocument` | Documentos | sem alteração |
| 33 | `institution_settings` | `InstitutionSetting` | Configuração | um único registo |
| 34 | `audit_logs` | `AuditLog` | Auditoria | só `created_at` |

## 3. Utilizadores e pessoas

```text
users (User) SD
  nome, nome_utilizador U, email? U, telefone?, password
  perfil: gestor | secretaria | cuidadora | encarregado
  activo = true, deve_alterar_password = true
  ultimo_acesso_em?, remember_token?

guardians (Guardian) SD
  user_id? U -> users
  nome_completo, tipo_documento?, numero_documento?, telefone
  telefone_alternativo?, email?, morada?, profissao?, local_trabalho?
  U(tipo_documento, numero_documento)

students (Student) SD
  numero_processo U, nome_completo, data_nascimento, genero
  naturalidade?, nacionalidade?, numero_documento? U, morada?
  foto_caminho?, grupo_sanguineo?, alergias?, observacoes_saude?
  contacto_emergencia_nome, contacto_emergencia_telefone

guardian_student (pivot com id)
  guardian_id -> guardians, student_id -> students
  parentesco, e_principal = false, e_responsavel_financeiro = false
  pode_levantar_aluno = false, pode_consultar = false
  U(guardian_id, student_id)

caregivers (Caregiver) SD
  user_id? U -> users
  nome_completo, numero_documento? U, telefone, morada?
  funcao: cuidadora | educadora
  activo = true
```

Um encarregado pode existir sem conta. Quem só levanta a criança também é `guardian`, com `pode_consultar = false`. A cuidadora/educadora tem conta com `perfil = cuidadora` e ligação opcional a `users`.

## 4. Organização, classes, turmas e matrículas

```text
grade_levels (GradeLevel)
  nome U, ordem, activo = true

academic_years (AcademicYear)
  nome U, data_inicio, data_fim, activo = false

school_classes (SchoolClass)
  academic_year_id -> academic_years
  grade_level_id -> grade_levels
  nome, idade_minima?, idade_maxima?, turno, sala?, capacidade
  U(academic_year_id, nome)
  U(id, academic_year_id)

caregiver_school_class (pivot com id)
  caregiver_id -> caregivers, school_class_id -> school_classes
  e_responsavel = false, data_inicio, data_fim?
  U(caregiver_id, school_class_id, data_inicio)

enrollments (Enrollment)
  numero_matricula U
  student_id -> students
  academic_year_id -> academic_years
  school_class_id?
  tipo: nova | confirmacao
  estado: pendente | activa | cancelada | transferida | concluida
  data_matricula, observacoes?
  registered_by -> users
  U(student_id, academic_year_id)
  U(id, student_id)
  U(id, academic_year_id)
  FK(school_class_id, academic_year_id)
     -> school_classes(id, academic_year_id)

enrollment_class_histories (EnrollmentClassHistory)
  enrollment_id, academic_year_id, school_class_id
  data_inicio, data_fim?, motivo?, changed_by -> users
  aberta_chave = IF(data_fim IS NULL, enrollment_id, NULL)
  U(aberta_chave)
  FK(enrollment_id, academic_year_id)
     -> enrollments(id, academic_year_id)
  FK(school_class_id, academic_year_id)
     -> school_classes(id, academic_year_id)
```

`grade_level` é a classe/ano; `school_class` é a turma dentro da classe. Podem existir várias turmas por `grade_level`. `enrollments.school_class_id` é a turma actual. A primeira atribuição cria o histórico. `data_fim` é exclusiva e igual à `data_inicio` do período seguinte. Não há mudanças com data futura nesta versão.

## 5. Finanças

```text
fee_types (FeeType)
  nome U, categoria: propina | servico
  e_mensal = false, activo = true

fee_prices (FeePrice)
  fee_type_id -> fee_types, academic_year_id -> academic_years
  grade_level_id? -> grade_levels, valor
  classe_chave = COALESCE(grade_level_id, 0)
  U(fee_type_id, academic_year_id, classe_chave)

late_fee_rules (LateFeeRule)
  academic_year_id -> academic_years
  grade_level_id? -> grade_levels
  tipo: percentagem | valor_fixo
  valor, dias_tolerancia = 0, activo = true
  classe_chave = COALESCE(grade_level_id, 0)
  U(academic_year_id, classe_chave)

invoices (Invoice)
  numero U, student_id -> students, enrollment_id?
  guardian_id -> guardians, data_emissao, data_vencimento, total
  estado: emitida | parcialmente_paga | paga | anulada
  issued_by -> users, cancelled_by? -> users
  anulada_em?, motivo_anulacao?
  FK(enrollment_id, student_id) -> enrollments(id, student_id)

invoice_items (InvoiceItem)
  invoice_id -> invoices, fee_type_id -> fee_types
  late_fee_rule_id? -> late_fee_rules
  descricao, mes_referencia?, chave_cobranca? U
  quantidade = 1, valor_unitario, desconto = 0, motivo_desconto?, multa = 0, total
  multa_tipo?: percentagem | valor_fixo
  multa_taxa?, multa_aplicada_em?

payments (Payment)
  guardian_id? -> guardians, data_pagamento, valor
  metodo: numerario | transferencia | multicaixa | deposito | outro
  referencia?, comprovativo_caminho?
  estado: confirmado | anulado
  received_by -> users, cancelled_by? -> users
  anulado_em?, motivo_anulacao?

payment_allocations (PaymentAllocation)
  payment_id -> payments, invoice_id -> invoices, valor
  U(payment_id, invoice_id)

receipts (Receipt)
  payment_id U -> payments, numero U, emitido_em
  issued_by -> users

document_sequences (DocumentSequence)
  tipo, ano, ultimo_numero = 0
  U(tipo, ano)
```

Preço sem `grade_level_id` é o preço geral do ano; preço com `grade_level_id` tem prioridade. Regra de multa por classe prevalece sobre a regra do ano. Só propinas têm multa. Cada factura de propina tem um único item.

A multa é aplicada uma única vez, após `data_vencimento + dias_tolerancia`. Se percentual, incide sobre o saldo em dívida no fim do prazo. Arredondamento a duas casas, metade para cima. O item guarda tipo e taxa aplicados; alterar a regra não recalcula multas já aplicadas. A regra é editada no próprio registo, sem versões históricas.

Comando diário idempotente de multas. Ao registar um pagamento, avaliar a multa na mesma transacção, mesmo que o comando ainda não tenha corrido. Registos retroactivos ou anulações obrigam a reavaliar. Se sobrarem alocações superiores ao total, bloquear com 409 e explicar a correcção necessária. Actualizar `total` e `estado` da factura e auditar.

Pagamentos parciais são permitidos. Não há crédito, adiantamentos sem factura nem módulo de bolsas. Descontos continuam no item, só pelo gestor, auditados. Uma isenção é representada por `desconto = 100%` com `motivo_desconto` no item e registo em `audit_logs`; não existe tabela adicional.

## 6. Aproveitamento e comunicação

```text
academic_records (AcademicRecord)
  enrollment_id U -> enrollments
  necessidades_especiais?, observacoes_gerais?, parecer_final?
  updated_by -> users

development_areas (DevelopmentArea)
  nome U, descricao?, activo = true

grading_scales (GradingScale)
  academic_year_id -> academic_years
  nome, valor_minimo, valor_maximo, activo = true
  U(academic_year_id, nome)
  uma activa por ano

grading_scale_levels (GradingScaleLevel)
  grading_scale_id -> grading_scales
  designacao, descricao?, valor_minimo, valor_maximo
  U(grading_scale_id, designacao)
  U(id, grading_scale_id)

evaluation_periods (EvaluationPeriod)
  academic_year_id -> academic_years
  nome, ordem, data_inicio, data_fim
  U(academic_year_id, ordem)

development_assessments (DevelopmentAssessment)
  enrollment_id -> enrollments
  development_area_id -> development_areas
  evaluation_period_id -> evaluation_periods
  grading_scale_id -> grading_scales
  grading_scale_level_id -> grading_scale_levels
  valor, data_avaliacao, observacao?
  recorded_by -> users
  U(enrollment_id, development_area_id, evaluation_period_id)
  FK(grading_scale_level_id, grading_scale_id)
     -> grading_scale_levels(id, grading_scale_id)

daily_records (DailyRecord)
  enrollment_id -> enrollments, data
  presenca: presente | ausente | atrasado | justificado
  participacao?, comportamento?, alimentacao?, descanso?
  actividades?, observacoes?
  recorded_by -> users
  U(enrollment_id, data)

calendar_events (CalendarEvent) SD
  titulo, descricao?, inicio_em, fim_em?, local?
  para_todos = false, publicado_em?
  created_by -> users

announcements (Announcement) SD
  titulo, conteudo, para_todos = false
  publicado_em?, expira_em?
  created_by -> users

calendar_event_school_class (pivot)
  calendar_event_id -> calendar_events
  school_class_id -> school_classes
  PK(calendar_event_id, school_class_id)

announcement_school_class (pivot)
  announcement_id -> announcements
  school_class_id -> school_classes
  PK(announcement_id, school_class_id)
```

Valores de `valor_minimo`/`valor_maximo` e de `valor` são inteiros. Intervalos são fechados. A validação exige: mínimo <= máximo, tudo dentro dos limites da escala, sem sobreposições nem lacunas, cada mínimo igual ao máximo anterior mais um e cobertura total. Escala e níveis são gravados numa só operação. Escala já usada não se altera; cria-se outra.

O cliente envia `valor`, `grading_scale_id` e `evaluation_period_id`. A API valida a escala e o período, calcula o nível (`grading_scale_level_id`) a partir de `valor` e nunca aceita o nível enviado pelo cliente. Escala e período pertencem ao ano lectivo da matrícula. A data de um registo diário ou avaliação tem de coincidir com a presença do aluno e com a sua atribuição à turma.

`visivel_encarregado` foi removido de `development_assessments` e `daily_records`. As regras 12 e 14 da Base de Dados original deixam de se aplicar.

## 7. Documentos, configuração e auditoria

```text
issued_documents (IssuedDocument)
  numero U, tipo, student_id -> students, enrollment_id?
  emitido_em, dados (json), issued_by -> users
  FK(enrollment_id, student_id) -> enrollments(id, student_id)

institution_settings (InstitutionSetting)
  nome, nif?, morada?, telefone?, email?, logo_caminho?

audit_logs (AuditLog)
  user_id? -> users, accao, auditable_type, auditable_id
  valores_anteriores? (json), valores_novos? (json)
  created_at
```

`issued_documents.dados` guarda o conteúdo no momento da emissão, permitindo reimpressão sem alterações. `institution_settings` tem um único registo. Nunca registar palavras-passe, tokens ou dados de saúde em `audit_logs`.

## 8. Relacionamentos Eloquent

Em cada linha, o inverso é `belongsTo`, excepto nos `belongsToMany`, que o são nos dois lados.

| Model | Relação | Com | Cardinalidade |
| --- | --- | --- | --- |
| User | `hasOne` | Guardian | 1 : 0..1 |
| User | `hasOne` | Caregiver | 1 : 0..1 |
| Guardian | `belongsToMany` | Student | N : N |
| Caregiver | `belongsToMany` | SchoolClass | N : N |
| GradeLevel | `hasMany` | SchoolClass, FeePrice, LateFeeRule | 1 : N |
| AcademicYear | `hasMany` | SchoolClass, Enrollment, FeePrice, LateFeeRule, GradingScale, EvaluationPeriod, EnrollmentClassHistory | 1 : N |
| SchoolClass | `hasMany` | Enrollment, EnrollmentClassHistory | 1 : N |
| Student | `hasMany` | Enrollment, Invoice, IssuedDocument | 1 : N |
| Guardian | `hasMany` | Invoice, Payment | 1 : N |
| Enrollment | `hasOne` | AcademicRecord | 1 : 0..1 |
| Enrollment | `hasMany` | EnrollmentClassHistory, DailyRecord, DevelopmentAssessment, Invoice, IssuedDocument | 1 : N |
| DevelopmentArea | `hasMany` | DevelopmentAssessment | 1 : N |
| GradingScale | `hasMany` | GradingScaleLevel, DevelopmentAssessment | 1 : N |
| GradingScaleLevel | `hasMany` | DevelopmentAssessment | 1 : N |
| EvaluationPeriod | `hasMany` | DevelopmentAssessment | 1 : N |
| FeeType | `hasMany` | FeePrice, InvoiceItem | 1 : N |
| LateFeeRule | `hasMany` | InvoiceItem | 1 : N |
| Invoice | `hasMany` | InvoiceItem, PaymentAllocation | 1 : N |
| Payment | `hasMany` | PaymentAllocation | 1 : N |
| Payment | `hasOne` | Receipt | 1 : 1 |
| CalendarEvent | `belongsToMany` | SchoolClass | N : N |
| Announcement | `belongsToMany` | SchoolClass | N : N |
| User | `hasMany` | AuditLog | 1 : N |

Nos `belongsToMany` com dados extra, usar `withPivot()`. `Invoice` e `Payment` relacionam-se N : N por `payment_allocations`. Chaves de autoria usam nome explícito, por exemplo `belongsTo(User::class, 'issued_by')`. Chaves compostas são criadas nas migrations; o Eloquent continua a usar chave simples na relação.

## 9. Regras de negócio e integridade

Chaves e índices únicos ficam na base de dados. As regras abaixo são garantidas pela API, em transacções quando alteram vários registos.

**Matrículas**

1. Só há um ano lectivo activo.
2. Uma matrícula activa exige turma, pelo menos um encarregado principal e vaga. Ao verificar vaga, bloquear a turma com `lockForUpdate()`.
3. Cada aluno tem no máximo um encarregado principal e um responsável financeiro.
4. A mudança de turma usa endpoint próprio e transaccional: verifica vaga e motivo obrigatório, fecha o período, abre outro, actualiza `enrollments.school_class_id` e audita. A actualização genérica não muda a turma.
5. O histórico é visível na ficha do aluno. Uma mudança não altera facturas já emitidas.

**Finanças**

6. `total` do item é calculado com BCMath: `quantidade × valor_unitario − desconto + multa`, nunca negativo. A factura soma os itens.
7. A soma das alocações é igual ao valor do pagamento. Nenhuma excede o saldo da factura. Não há crédito nem pagamento adiantado sem factura.
8. Ao pagar, bloquear as facturas, criar pagamento, alocações e recibo, avaliar a multa e actualizar estados na mesma transacção.
9. Só pagamentos confirmados contam para o saldo. Ao anular um pagamento, os estados são recalculados e o recibo aparece como anulado.
10. Uma factura com pagamentos confirmados não pode ser anulada.
11. "Vencida" é calculado: há saldo e a data de vencimento já passou.
12. A numeração usa `document_sequences` com a linha bloqueada, dentro da transacção do documento.
13. Multa: só propinas, uma aplicação por item, após prazo e tolerância; percentual sobre saldo em dívida; arredondamento half-up a duas casas; tipo e taxa guardados no item; regras alteradas não recalculam multas antigas.
14. Registos retroactivos e anulações reavaliam multas. Se as alocações ficarem acima do total, responder 409 com a correcção necessária.
15. Descontos são só do gestor e auditados. Isenção é desconto de 100% com `motivo_desconto` no item.

**Acesso do encarregado**

16. Só consulta alunos ligados à sua conta com `pode_consultar = true`.
17. Vê todos os dados dos seus educandos, incluindo finanças, histórico e avaliações.
18. Um recibo ou pagamento partilhado mostra apenas as facturas e alocações dos seus educandos.
19. Não expõe dados de outras famílias, dados privados do pessoal nem `audit_logs`. Acesso é só de leitura.
20. Continua a regra 13 original: avisos e actividades publicados, não expirados, gerais ou das turmas dos educandos com matrícula activa.

**Avaliação**

21. Escala e níveis são validados quanto a limites, continuidade e cobertura total; gravação atómica.
22. Escala já usada não se altera; cria-se outra.
23. Períodos têm de estar dentro do ano lectivo e não se sobrepor.
24. Escala e período pertencem ao ano da matrícula; o nível é derivado pela API.

## 10. Seeders iniciais

- Gestor com palavra-passe por variável de ambiente.
- Dados da instituição (`institution_settings`).
- `grade_levels` propostos e `fee_types` com `propina`/`servico`.
- Áreas de desenvolvimento: `cognitiva`, `linguagem`, `motora`, `socioemocional`, `autonomia`.
- Não semear escalas, períodos nem regras de multa com valores fixos.
