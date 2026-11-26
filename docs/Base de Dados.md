# Base de Dados: modelo lógico

O modelo tem 28 tabelas de negócio em MySQL (InnoDB, `utf8mb4`), além das tabelas técnicas do Laravel. É uma primeira versão, a validar com o Centro.

## 1. Convenções

- **Tabelas:** inglês, plural e `snake_case`. As tabelas pivot usam os nomes no singular, por ordem alfabética.
- **Models e relacionamentos:** inglês, como `Student` e `guardians()`.
- **Campos de negócio:** português, sem acentos nem cedilhas, como `data_nascimento`.
- **Excepções do Laravel:** `id`, chaves `*_id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password` e `remember_token`. Os campos de autoria, como `issued_by`, e os polimórficos, como `auditable_type`, também ficam em inglês.
- **Dinheiro:** `decimal(12,2)`, em kwanzas. Nunca `float`.
- **Estados e tipos:** `string` na base de dados e Enum do PHP no código, com valores em português.
- **Histórico:** registos financeiros não se apagam, anulam-se. As chaves estrangeiras usam `restrictOnDelete()` por omissão.

**Notação das secções seguintes:** `?` = opcional; `U` = único; `->` = chave estrangeira; `=` = valor inicial. Todas as tabelas têm `id` e `timestamps`, excepto as pivot simples, sem `id`, e `audit_logs`, que só tem `created_at`. `SD` indica `softDeletes`.

## 2. Diagrama das entidades principais

&#91;embedded content: entidades principais e cardinalidades\]

O diagrama mostra o tipo de cada ligação e omite algumas, como as de Student e Guardian com Invoice. A secção 8 indica o sentido de cada relação.

## 3. Utilizadores e pessoas

```
users (User) SD
  nome, nome_utilizador U, email? U, telefone?, password
  perfil: gestor | secretaria | encarregado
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
  nome_completo, numero_documento? U, telefone, morada?
  funcao: cuidadora | educadora
  activo = true
```

Um encarregado pode existir sem conta. Quem só está autorizado a levantar a criança também é registado em `guardians`, com `pode_consultar = false`. Sem email, a secretaria repõe a palavra-passe com uma temporária, de troca obrigatória.

## 4. Organização académica e matrículas

```
academic_years (AcademicYear)
  nome U, data_inicio, data_fim, activo = false

school_classes (SchoolClass)
  academic_year_id -> academic_years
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
  FK(school_class_id, academic_year_id)
     -> school_classes(id, academic_year_id)
```

- A chave composta impede matricular o aluno numa turma de outro ano lectivo.
- A turma usa `SchoolClass` porque `class` é palavra reservada do PHP.
- As cuidadoras ligam-se às crianças através da turma.
- Há uma matrícula por aluno e ano. Uma matrícula cancelada é reactivada, não duplicada. As mudanças de turma ficam em `audit_logs`.

## 5. Finanças

```
fee_types (FeeType)
  nome U, categoria: matricula | confirmacao | propina | uniforme | outro
  e_mensal = false, activo = true

fee_prices (FeePrice)
  fee_type_id -> fee_types, academic_year_id -> academic_years
  school_class_id?, valor
  turma_chave: coluna gerada = COALESCE(school_class_id, 0)
  U(fee_type_id, academic_year_id, turma_chave)
  FK(school_class_id, academic_year_id)
     -> school_classes(id, academic_year_id)

invoices (Invoice)
  numero U, student_id -> students, enrollment_id?
  guardian_id -> guardians, data_emissao, data_vencimento, total
  estado: emitida | parcialmente_paga | paga | anulada
  issued_by -> users, cancelled_by? -> users
  anulada_em?, motivo_anulacao?
  FK(enrollment_id, student_id) -> enrollments(id, student_id)

invoice_items (InvoiceItem)
  invoice_id -> invoices, fee_type_id -> fee_types
  descricao, mes_referencia?, chave_cobranca? U
  quantidade = 1, valor_unitario, desconto = 0, multa = 0, total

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

- `payment_allocations` permite pagar uma factura em parcelas ou várias facturas de uma vez.
- O valor da factura é copiado para os itens. Alterar o preçário não altera facturas antigas.
- `turma_chave` é necessária porque o MySQL aceita vários `NULL` num índice único. Um preço sem turma é o preço geral; o preço da turma tem prioridade.
- Para a propina, `enrollment_id` e `mes_referencia` (dia 1 do mês) são obrigatórios. `chave_cobranca` junta matrícula, emolumento e mês, o que impede cobranças repetidas. Ao anular a factura, a chave passa a `NULL`.

## 6. Aproveitamento académico

```
academic_records (AcademicRecord)
  enrollment_id U -> enrollments
  necessidades_especiais?, observacoes_gerais?, parecer_final?
  updated_by -> users

development_areas (DevelopmentArea)
  nome U, descricao?, activo = true

development_assessments (DevelopmentAssessment)
  enrollment_id -> enrollments
  development_area_id -> development_areas
  periodo, data_avaliacao
  nivel: nao_iniciado | em_desenvolvimento | adquirido
  observacao?, visivel_encarregado = false
  recorded_by -> users
  U(enrollment_id, development_area_id, periodo)

daily_records (DailyRecord)
  enrollment_id -> enrollments, data
  presenca: presente | ausente | atrasado | justificado
  participacao?, comportamento?, alimentacao?, descanso?
  actividades?, observacoes?, visivel_encarregado = false
  recorded_by -> users
  U(enrollment_id, data)
```

As áreas iniciais propostas são cognitiva, linguagem, motora, socioemocional e autonomia. A escala e os 3 períodos são provisórios, até vermos as fichas do Centro.

## 7. Comunicação, documentos e auditoria

```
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

- `issued_documents.dados` guarda o conteúdo no momento da emissão, para reimprimir declarações sem alterações.
- Fichas de matrícula, listas de turma e relatórios são gerados por consultas, sem tabelas próprias.
- `institution_settings` tem um único registo.
- **Tabelas técnicas:** `personal_access_tokens` (Sanctum), `password_reset_tokens`, `sessions`, `cache` e `jobs`, conforme a configuração.

## 8. Relacionamentos Eloquent

Em cada linha, o inverso é `belongsTo`, excepto nos `belongsToMany`, que o são nos dois lados.

| Model           | Relação         | Com                                                         | Cardinalidade |
| --------------- | --------------- | ----------------------------------------------------------- | ------------- |
| User            | `hasOne`        | Guardian                                                    | 1 : 0..1      |
| Guardian        | `belongsToMany` | Student                                                     | N : N         |
| Caregiver       | `belongsToMany` | SchoolClass                                                 | N : N         |
| AcademicYear    | `hasMany`       | SchoolClass, Enrollment, FeePrice                           | 1 : N         |
| SchoolClass     | `hasMany`       | Enrollment, FeePrice                                        | 1 : N         |
| Student         | `hasMany`       | Enrollment, Invoice, IssuedDocument                         | 1 : N         |
| Guardian        | `hasMany`       | Invoice, Payment                                            | 1 : N         |
| Enrollment      | `hasOne`        | AcademicRecord                                              | 1 : 0..1      |
| Enrollment      | `hasMany`       | DailyRecord, DevelopmentAssessment, Invoice, IssuedDocument | 1 : N         |
| DevelopmentArea | `hasMany`       | DevelopmentAssessment                                       | 1 : N         |
| FeeType         | `hasMany`       | FeePrice, InvoiceItem                                       | 1 : N         |
| Invoice         | `hasMany`       | InvoiceItem, PaymentAllocation                              | 1 : N         |
| Payment         | `hasMany`       | PaymentAllocation                                           | 1 : N         |
| Payment         | `hasOne`        | Receipt                                                     | 1 : 1         |
| CalendarEvent   | `belongsToMany` | SchoolClass                                                 | N : N         |
| Announcement    | `belongsToMany` | SchoolClass                                                 | N : N         |
| User            | `hasMany`       | AuditLog                                                    | 1 : N         |

- Nos `belongsToMany` com dados extra, usar `withPivot()`. `Invoice` e `Payment` relacionam-se N : N através de `payment_allocations`.
- As chaves de autoria precisam de nome explícito, por exemplo `belongsTo(User::class, 'issued_by')`.
- As chaves compostas são criadas nas migrations. No Eloquent, a relação continua a usar a chave simples.

## 9. Regras de negócio e integridade

As chaves e os índices únicos ficam na base de dados. As regras abaixo são garantidas pela API, em transacções quando alteram vários registos.

**Matrículas**

1. Só há um ano lectivo activo.
2. Uma matrícula activa exige turma, pelo menos um encarregado principal e vaga. Ao verificar a vaga, bloquear a turma com `lockForUpdate()`.
3. Cada aluno tem no máximo um encarregado principal e um responsável financeiro.

**Finanças**

4. Item: `total = quantidade × valor_unitario − desconto + multa`, nunca negativo. A factura soma os itens.
5. A soma das alocações é igual ao valor do pagamento. Nenhuma excede o saldo da factura. Nesta versão não há crédito nem pagamento adiantado sem factura.
6. Ao pagar, bloquear as facturas, criar pagamento, alocações e recibo, e actualizar os estados na mesma transacção.
7. Só pagamentos confirmados contam para o saldo. Ao anular um pagamento, os estados são recalculados e o recibo aparece como anulado.
8. Uma factura com pagamentos confirmados não pode ser anulada.
9. "Vencida" é calculado: há saldo e a data de vencimento já passou.
10. A numeração usa `document_sequences` com a linha bloqueada, dentro da transacção do documento.

**Acesso do encarregado**

11. Só consulta alunos ligados à sua conta com `pode_consultar = true`.
12. Só vê avaliações e registos diários com `visivel_encarregado = true`.
13. Só vê avisos e actividades publicados, não expirados, gerais ou das turmas dos educandos com matrícula activa.
14. A área do encarregado não inclui dados financeiros nesta versão. Se passar a incluir, um recibo com vários alunos só é visível a quem tiver acesso a todos.

**Registos académicos:** a secretaria cria e actualiza. A data tem de estar dentro do ano lectivo da matrícula.

## 10. Ordem das migrations

1. `users` e tabelas técnicas, `institution_settings`, `document_sequences`, `audit_logs`
2. `students`, `guardians`, `guardian_student`, `caregivers`
3. `academic_years`, `school_classes`, `caregiver_school_class`, `enrollments`
4. `fee_types`, `fee_prices`, `invoices`, `invoice_items`, `payments`, `payment_allocations`, `receipts`
5. `development_areas`, `academic_records`, `development_assessments`, `daily_records`
6. `calendar_events`, `announcements`, respectivas pivots e `issued_documents`

**Seeders iniciais:** gestor (palavra-passe definida por variável de ambiente), dados da instituição, áreas de desenvolvimento e emolumentos.

## 11. A validar com o Centro

- [ ] As cuidadoras ou educadoras terão conta no sistema? Sim devem
- [ ] Uma cuidadora é atribuída à turma ou directamente a cada criança? a turma
- [ ] Há pagamentos adiantados, crédito, multas ou bolsas? o que podemos pagar, são mensalidades e serviços, as mensalidades têm multa pois tem prazo se passar tem uma multa que pode ser definida por percentagem/valor fixo isso para cada classe ou ano
- [ ] Os encarregados devem consultar facturas e recibos? encarregados podem ver todos os dados do seu educando, progresso, avaliaçoões e finanças
- [ ] Qual é a escala de avaliação e quantos períodos há? A escala de avaliação será definida pela administração, para além de valor poderemos associar que valores entre 0 - 5 equivale a mau, 6 - 10 - mediocre, etc, sempre intervalos fechados, e os valores devem estar dentro do limite deifinido pela instituição
- [ ] É necessário histórico detalhado das mudanças de turma? Sim é, se um estudante mudar da turma A para B deve constar no histórico do estudante
- [ ] Que requisitos legais de facturação se aplicam? A confirmar com um contabilista ou com a AGT. O modelo financeiro actual não garante essa conformidade. Podemos avançar assim mesmo
