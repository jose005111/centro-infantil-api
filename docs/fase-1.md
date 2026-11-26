# FASE 1 — Autenticação, utilizadores e base

## Estado

Concluída. O rascunho de 28 tabelas foi substituído pela base do modelo revisto. As migrations correm numa base MySQL vazia (`centro_infantil_test`) e todos os testes da fase passam.

## Base criada

- `users`: quatro perfis via `UserProfile` (`gestor`, `secretaria`, `cuidadora`, `encarregado`), activo, palavra-passe temporária, último acesso e eliminação lógica.
- Tabelas técnicas: `cache`, `jobs`, `sessions`, `password_reset_tokens` e `personal_access_tokens`.
- `institution_settings`: registo único da instituição.
- `document_sequences`: numeração por tipo e ano, com `U(tipo, ano)`.
- `audit_logs`: accção, alvo polimórfico, autor e valores anterior/posterior em JSON; sem `updated_at`.
- Models, factories e seeders do rascunho das fases seguintes foram removidos. `tests/Feature/DatabaseSeedingTest.php` foi reescrito, não apagado.

## Endpoints implementados

| Método | Endpoint | Regra principal |
| --- | --- | --- |
| `POST` | `/api/v1/auth/login` | `nome_utilizador` + password; limite de 5 tentativas/minuto por utilizador e IP; devolve token Bearer. |
| `POST` | `/api/v1/auth/logout` | Revoga o token actual. |
| `GET` | `/api/v1/auth/me` | Dados mínimos do utilizador autenticado. |
| `POST` | `/api/v1/auth/password/change` | Troca da própria palavra-passe; obrigatória quando temporária; revoga os outros tokens. |
| `GET` | `/api/v1/users` | Só gestor; paginação e filtros explícitos (`nome`, `nome_utilizador`, `perfil`, `activo`) e ordenação por `id`, `nome`, `nome_utilizador`, `created_at`. |
| `POST` | `/api/v1/users` | Só gestor; palavra-passe inicial nunca devolvida nem auditada. |
| `GET` | `/api/v1/users/{user}` | Só gestor; troca de IDs testada. |
| `PATCH` | `/api/v1/users/{user}` | Só gestor; impede alterar o próprio perfil, desactivar a própria conta e remover o último gestor activo. |
| `DELETE` | `/api/v1/users/{user}` | Só gestor; desactiva, revoga tokens e regista auditoria. |
| `POST` | `/api/v1/users/{user}/password/reset` | Gestor para qualquer conta; secretaria apenas para `encarregado`; devolve a palavra-passe temporária uma vez e revoga tokens. |
| `GET` | `/api/v1/institution-settings` | Só gestor; registo único. |
| `PATCH` | `/api/v1/institution-settings` | Só gestor; actualização validada e auditada. |

`GET /api/v1/audit-logs` continua previsto para a Fase 5; nesta fase a auditoria é escrita e testada sem expor segredos.

## Segurança aplicada

- Bearer tokens Sanctum, sem cookies nem CSRF, com expiração de 1440 minutos e limpeza diária.
- Limite global de 60 pedidos/minuto por utilizador ou IP e limite de 5 tentativas/minuto no login, ambos com respostas em português.
- `EnsurePasswordIsChanged` bloqueia todas as rotas excepto `me`, `logout` e troca de palavra-passe enquanto `deve_alterar_password = true`.
- Policies por modelo; gestor é administrador global.
- `RecordAudit` remove chaves como `password`, `token` e `secret`, converte enums e datas e rejeita valores com aspecto de hash/JWT.
- Form Requests com mensagens de validação em português sem acentos, conforme a convenção de campos.

## Verificação executada

- `DB_DATABASE=centro_infantil_test php artisan migrate:fresh --force --no-interaction` — migrations aplicadas em base vazia.
- `php artisan route:list --path=api --except-vendor` — 12 rotas `/api/v1` listadas.
- `vendor/bin/pint --dirty --format agent` — passed.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — passed, 0 erros.
- `php artisan test --compact` — **34 passed, 125 assertions**.
- `composer validate --no-check-publish` — válido (verificado na Fase 0; dependências inalteradas nesta fase).

O workflow de CI passou a usar `--memory-limit=1G` no PHPStan, porque o limite padrão de 128M fazia o processo paralelo falhar.

## Testes adicionados

- `tests/Feature/AuthTest.php` — login, invalid credentials, conta inactiva, `me`, logout, palavra-passe temporária e rate limiting.
- `tests/Feature/UserManagementTest.php` — listagem/filtros, permissões, criação, edição, troca de IDs, reposição de palavra-passe, desactivação e protecção do último gestor.
- `tests/Feature/InstitutionSettingsTest.php` — leitura, actualização, validação e autorização.
- `tests/Feature/AuditTrailTest.php` — sanitização de segredos e auditoria de criação/reposição de utilizadores.
- `tests/Feature/DatabaseSeedingTest.php` — reescrito para as factories e seeders da base.

## Pendências

- DQ-02 (`fee_types.categoria` → `propina|servico`) continua em aberto para a Fase 3.
- HTTPS em produção, OpenAPI protegida e importação de dados antigos ficam para a Fase 6.
- As tabelas de negócio das fases 2 a 5 ainda não existem; foram removidas do rascunho e serão criadas pela ordem de dependências de `docs/fase-0.md`.
