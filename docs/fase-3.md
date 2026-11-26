# FASE 3 — Finanças

## Estado

Concluída. A cadeia `fee_types → fee_prices → late_fee_rules → invoices → invoice_items → payments → payment_allocations → receipts` está implementada, com numeração `FAT`/`REC`, propinas geradas sem duplicados, multas idempotentes, pagamentos transaccionais e recibos em PDF. Aguarda aprovação para iniciar a Fase 4.

## Tabelas acrescentadas

- `fee_types`: tipo de emolumento com `categoria = propina|servico`; resolve DQ-02.
- `late_fee_rules`: regra por ano lectivo/classe com percentagem, dia de vencimento e prioridade.
- `fee_prices`: preço por tipo, ano lectivo e classe, com validade e unicidade por período.
- `invoices`: factura com `numero`, aluno, matrícula, encarregado, estado, totais em `decimal(12,2)` e `chave_cobranca` única para propinas.
- `invoice_items`: item de factura com tipo, descrição, quantidade, preço unitário, desconto com motivo, total e `multa_aplicada_em`.
- `payments`: pagamento com número, encarregado, método, estado, data e valor.
- `payment_allocations`: alocação de pagamento a item/factura, com valor em `decimal(12,2)`.
- `receipts`: recibo numerado por pagamento, com total e emissão.

## Endpoints implementados

| Método | Endpoint | Regra principal |
| --- | --- | --- |
| `GET\|POST` | `/fee-types` | Leitura operacional; criação só gestor. |
| `GET\|PATCH\|DELETE` | `/fee-types/{feeType}` | Edição/remoção só gestor; remoção inactiva quando há dependências. |
| `GET\|POST` | `/fee-prices` | Leitura operacional; escrita gestor/secretaria. |
| `GET\|PATCH\|DELETE` | `/fee-prices/{feePrice}` | Valida ano lectivo, classe e período. |
| `GET\|POST` | `/late-fee-rules` | Regra por ano/classe; criação só gestor. |
| `GET\|PATCH\|DELETE` | `/late-fee-rules/{lateFeeRule}` | Edição/remoção só gestor. |
| `POST` | `/invoices/generate-tuitions` | Gera propinas por matrícula/mês; `U(enrollment_id, mes)` evita duplicados. |
| `GET\|POST` | `/invoices` | Escopo por aluno/turma/encarregado; criação gestor/secretaria. |
| `GET\|PATCH` | `/invoices/{invoice}` | Edição não permite factura anulada nem item com pagamento confirmado. |
| `DELETE` | `/invoices/{invoice}` | Cancela a factura; bloqueia se houver pagamento confirmado. |
| `POST` | `/invoices/{invoice}/cancel` | Anulação explícita com verificação de pagamentos. |
| `GET` | `/invoice-items` | Lista com escopo por aluno/turma/encarregado. |
| `GET` | `/invoice-items/{invoiceItem}` | Detalhe com o mesmo escopo. |
| `POST` | `/invoice-items/{invoiceItem}/discount` | Só gestor; exige motivo e recalcula o item com BCMath. |
| `POST` | `/late-fees/apply` | Execução manual/idempotente da avaliação de multas. |
| `GET\|POST` | `/payments` | Registo com alocações e avaliação de multa na mesma transacção. |
| `GET` | `/payments/{payment}` | Detalhe com escopo por educando. |
| `POST` | `/payments/{payment}/cancel` | Remove alocações, reavalia saldos/multas e estado da factura. |
| `GET` | `/payment-allocations` | Lista com escopo por educando. |
| `GET` | `/receipts/{receipt}` | Detalhe do recibo com escopo por educando. |
| `GET` | `/receipts/{receipt}/pdf` | Recibo em PDF com cabeçalho da instituição. |
| `GET` | `/reports/payments` | Pagamentos com filtros e escopo por perfil. |
| `GET` | `/reports/debts` | Dívidas em `Emitida`/`ParcialmentePaga`, com filtros e escopo. |

## Decisões aplicadas

- `fee_types.categoria` aceita apenas `propina` e `servico`; `matricula`, `confirmacao`, `uniforme` e `outro` passam a `servico`.
- Propinas vencem no dia 10; `chave_cobranca = propina:{enrollment_id}:{Y-m}` impede duplicados por matrícula e mês.
- O preço unitário de propina é resolvido por ano lectivo, classe e tipo, com override por aluno quando aplicável.
- Todos os cálculos monetários usam BCMath com `decimal(12,2)`; a API devolve valores como strings.
- Desconto exige `motivo_desconto` e é auditado; nunca altera facturas anuladas ou itens com pagamento confirmado.
- Multa é calculada sobre o saldo em aberto na data de execução, registada em `invoice_items.multa_aplicada_em` e não reaplicada.
- Pagamento registado dentro do prazo não gera multa: as alocações são criadas antes da avaliação e o saldo exclui o pagamento corrente.
- Anulação de pagamento remove alocações e reavalia saldos/multas sem recalcular multas já aplicadas.
- Anulação de factura com pagamento confirmado devolve 409.
- Numeração sequencial por instituição usa `NextDocumentNumber` com prefixos `MAT`, `FAT` e `REC`.
- `finance:apply-late-fees` fica agendado diariamente; `POST /late-fees/apply` usa o mesmo serviço para execução manual.
- Relatórios de pagamentos e dívidas usam `QueryBuilder`, filtros explícitos, `visibleTo()` e paginação máxima de 50.

## Verificação executada

- `DB_DATABASE=centro_infantil_test php artisan migrate:fresh --seed --force --no-interaction` — 25 migrations aplicadas e seeders executados. `ManagerSeeder` avisa quando `GESTOR_PASSWORD` não está definido, comportamento já expectável da Fase 1.
- `php artisan route:list --path=api --except-vendor` — 95 rotas `/api/v1` listadas.
- `vendor/bin/pint --dirty --format agent` — passed.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — passed, 0 erros.
- `php artisan test --compact tests/Feature/FinanceTest.php` — **16 passed, 66 assertions**.
- `php artisan test --compact` — **98 passed, 405 assertions**.
- `git diff --check` — passed.

## Testes adicionados

- `tests/Feature/FinanceTest.php` — permissões, criação de tipos, geração de propinas, pagamento parcial, validação de alocações, multas, descontos, anulação de pagamento/factura, relatórios e recibo PDF.

## Pendências

- Fase 4 (aproveitamento, ficha académica e comunicação) concluída; ver `docs/fase-4.md`.
- Fases 5 e 6 permanecem por executar na ordem de dependências de `docs/fase-0.md`.
