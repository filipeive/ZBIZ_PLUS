# ARQUITETURA MULTI-TENANT: ZBIZ+
## `docs/05_MULTI_TENANCY.md`

---

## 1. DECISÃO: SINGLE DATABASE COM `tenant_id`
Optou-se pelo modelo de banco de dados único com isolamento lógico estrito por coluna `tenant_id`.

### Vantagens:
* Custo mínimo de infraestrutura (executa centenas de tenants num servidor acessível).
* Manutenção simplificada (migrações executadas de forma centralizada).
* Facilidade para cópias de segurança automatizadas.

## 2. MECANISMO DE ISOLAMENTO
1. **Trait `BelongsToTenant` + `App\Scopes\TenantScope`:**
   * Preenche automaticamente `tenant_id` (e `branch_id`, quando aplicável) no hook `creating`.
   * O scope global decide, por esta ordem:
     1. Bypass explícito (`TenantContext::withoutTenant(fn () => ...)`) → sem filtro.
     2. Tenant resolvido (contexto ou `tenant_id` do utilizador autenticado) → `where tenant_id = ?`.
     3. Super admin autenticado sem tenant (consola do dono) → sem filtro (âmbito de plataforma).
     4. **Pedido HTTP sem tenant resolvido → falha fechado: nenhuma linha (`1 = 0`).**
     5. Consola, filas e seeders fora de pedido HTTP → sem filtro (comportamento anterior). Estes caminhos devem filtrar `tenant_id` explicitamente ou usar `withoutTenant`.
   * O modo "enforcing" é activado pelo `IdentifyTenant` só durante o pedido e reposto no fim (`finally`).
2. **Middleware `IdentifyTenant`** (grupos `web` e `api`), ordem de resolução:
   1. Modo suporte — só se o utilizador for super admin **e** `support_owner_id` for o seu id. Caso contrário as chaves `is_support_mode`, `support_owner_id`, `current_tenant_id` e `current_branch_id` são removidas da sessão e o evento é registado (`Log::warning`, sem dados sensíveis).
   2. `tenant_id` do utilizador autenticado (web ou Sanctum).
   3. `current_tenant_id` da sessão — **só para super admin**. Um utilizador sem tenant não herda tenant da sessão.
   4. Cabeçalhos `X-Tenant-ID` / `X-Tenant-Slug` — só sem utilizador ou para super admin.
   5. Subdomínio.
   * **Ordem de middleware:** `IdentifyTenant` está na lista de prioridade **antes** de `SubstituteBindings` (`bootstrap/app.php`). O route model binding corre já com o tenant resolvido e com enforcing activo, incluindo o tenant suportado em modo suporte.
   * **Ciclo de vida:** o `TenantContext` é um singleton. Cada pedido começa com tenant, filial e modo suporte a `null`/`false` (evita herdar o contexto do pedido anterior em processos persistentes) e o enforcing é reposto em `finally`, também quando há excepção. O tenant **não** é limpo no fim do pedido de propósito: callbacks `terminating` e trabalhos `afterResponse` do mesmo pedido continuam no tenant certo; o isolamento entre pedidos é garantido pela reposição no início do pedido seguinte (testes `test_context_from_previous_request_*` e `test_request_ending_in_exception_does_not_leak_context_into_next_request`).
3. **Guarda de bindings `EnforceTenantRouteBindings`** (grupos `web` e `api`, prioridade logo **depois** de `SubstituteBindings`): com tenant activo, qualquer modelo vinculado à rota com `tenant_id` de outro tenant devolve **404**. Cobre modelos sem `BelongsToTenant` (`User`, `Branch`, linhas filhas) sem depender de verificações nos controladores. Excepções: sem tenant activo (consola do dono fora do modo suporte), rotas com middleware `owner` **fora do modo suporte** (âmbito de plataforma) e modelos com `tenant_id` nulo.
4. **Middleware `tenant.required`** (`EnsureTenantResolved`), aplicado ao grupo protegido de `routes/web.php` e ao grupo `auth:sanctum` de `routes/api.php`: utilizador autenticado, não super admin, sem tenant resolvido → **403**.
5. **Modo suporte:** iniciado e terminado apenas em `Owner\TenantControlCenterController` (`impersonate` / `leaveImpersonate`, ambos exigem super admin). Início e fim ficam registados em log (`support_owner_id`, `tenant_id`, IP).
   * O modo suporte validado fica em `TenantContext::isSupportMode()` (definido só pelo `IdentifyTenant`).
   * **Durante o modo suporte a consola do dono está bloqueada** (`EnsureOwnerAccess` → 403), excepto as rotas em `EnsureOwnerAccess::SUPPORT_MODE_ALLOWED_ROUTES` (hoje só `owner.tenants.leave-impersonate`). Qualquer operação global (listar ou alterar outros tenants, licenças, CMS, iniciar suporte noutro tenant) exige sair explicitamente do modo suporte, o que fica registado.
   * Em controladores de tenant, o super admin só tem âmbito global sem tenant activo (ex.: `UserController` — listagem, estatísticas, folha salarial e `ensureSameTenant`).
   * Fora do modo suporte o super admin mantém o acesso global à consola.
6. **Modelos com `tenant_id` sem o trait** — excepções justificadas, verificadas por `tests/Feature/Security/TenantModelArchitectureTest.php` (um modelo novo com `tenant_id` sem trait nem justificação faz o teste falhar):

   | Modelo | Motivo |
   |---|---|
   | `User` | Autenticação consulta utilizadores sem tenant; controllers filtram com `ensureSameTenant`. |
   | `Branch` | `IdentifyTenant` filtra explicitamente; a consola do dono lista todas. |
   | `SaleItem`, `OrderItem`, `DebtItem` | Linhas filhas acedidas pelo pai (com scope); dados antigos podem ter `tenant_id` nulo. |
   | `Notification` | Inclui notificações de plataforma; consultas filtram por `user_id`. |
   | `Setting` | Inclui definições globais (`tenant_id` nulo). `Setting::get/set` usam o tenant actual e só recorrem à definição global. |
   | `UserActivity` | Registos de login/logout criados sem `tenant_id`. |
   | `LicenseKey`, `LicenseAuditLog` | Dados de plataforma (consola do dono e sincronização por licença). |

7. **Pedidos externos sem tenant** (webhooks, sincronização por licença) devem obter registos por chave explícita com `withoutGlobalScopes()` e `where('tenant_id', ...)`. Exemplo: o webhook M-Pesa obtém a subscrição pela chave do pagamento validado.
8. **Testes de isolamento:** `tests/Feature/Security/` — `TenantIsolationFailClosedTest`, `SupportModeAuthorizationTest`, `TenantRouteBindingTest`, `OwnerConsoleSupportModeTest`, `TenantModelArchitectureTest`, `CrossTenantUserAccessTest`, `QuotationAuthorizationTest`; financeiro: `tests/Feature/Finance/SyncMissingSaleTransactionsIsolationTest`.

9. **Razão financeiro:** a conta de um recebimento é resolvida por `FinancialAccountResolver` com o `tenant_id` e o `branch_id` da própria operação (nunca pelo contexto do pedido), e `createTransaction`/`recordTransaction` recusam contas de outro tenant. Assim os lançamentos ficam correctos também na consola e em filas (`finances:sync-missing-sales`). Ver `docs/PAGAMENTOS-E-RAZAO-FINANCEIRO.md`.

## 3. LIMITAÇÕES CONHECIDAS
* Fora de pedidos HTTP (comandos Artisan, jobs em fila) o scope não falha fechado; cada comando deve filtrar por tenant.
* Contas financeiras sem tenant criadas pela migração `2026_04_15_120000` em instalações vazias continuam a existir (não foram alteradas); deixaram de ser usadas para recebimentos.
* Fora do modo suporte, as rotas `owner` não passam pelo guarda de bindings (âmbito de plataforma, intencional).
* `AdminController` (definições) usa `Tenant::first()` para o super admin sem tenant activo. O ficheiro tem alterações locais preexistentes e não foi alterado nesta fase.
* Modelos vinculados com `tenant_id` nulo (linhas antigas) não são bloqueados pelo guarda.
* Os controladores da API v1 resolvem o tenant por `$request->user()->tenant_id`; o super admin não opera tenants pela API (devolve 404).
* Levantamento das operações fora do HTTP e verificações de dados antes da publicação: `docs/TENANT-ISOLATION-VALIDACAO-2026-12.md`.
* Utilizadores não super admin com `tenant_id` nulo deixam de aceder às rotas de tenant (403). Antes de publicar em produção, confirmar com uma consulta só de leitura que não existem contas nessa situação.
