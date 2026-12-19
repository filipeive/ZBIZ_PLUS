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
   * **Ciclo de vida:** o `TenantContext` é um singleton. Cada pedido começa com tenant e filial a `null` (evita herdar o contexto do pedido anterior em processos persistentes) e o enforcing é reposto em `finally`, também quando há excepção.
3. **Guarda de bindings `EnforceTenantRouteBindings`** (grupos `web` e `api`, prioridade logo **depois** de `SubstituteBindings`): com tenant activo, qualquer modelo vinculado à rota com `tenant_id` de outro tenant devolve **404**. Cobre modelos sem `BelongsToTenant` (`User`, `Branch`, linhas filhas) sem depender de verificações nos controladores. Excepções: sem tenant activo (consola do dono fora do modo suporte), rotas com middleware `owner` (âmbito de plataforma) e modelos com `tenant_id` nulo.
4. **Middleware `tenant.required`** (`EnsureTenantResolved`), aplicado ao grupo protegido de `routes/web.php` e ao grupo `auth:sanctum` de `routes/api.php`: utilizador autenticado, não super admin, sem tenant resolvido → **403**.
5. **Modo suporte:** iniciado e terminado apenas em `Owner\TenantControlCenterController` (`impersonate` / `leaveImpersonate`, ambos exigem super admin). Início e fim ficam registados em log (`support_owner_id`, `tenant_id`, IP).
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
8. **Testes de isolamento:** `tests/Feature/Security/` — `TenantIsolationFailClosedTest`, `SupportModeAuthorizationTest`, `TenantRouteBindingTest`, `TenantModelArchitectureTest`, `CrossTenantUserAccessTest`, `QuotationAuthorizationTest`.

## 3. LIMITAÇÕES CONHECIDAS
* Fora de pedidos HTTP (comandos Artisan, jobs em fila) o scope não falha fechado; cada comando deve filtrar por tenant.
* Rotas da consola do dono (`owner`) não passam pelo guarda de bindings: em modo suporte, o super admin continua a ver todos os tenants nessas rotas (âmbito de plataforma).
* Modelos vinculados com `tenant_id` nulo (linhas antigas) não são bloqueados pelo guarda.
* Os controladores da API v1 resolvem o tenant por `$request->user()->tenant_id`; o super admin não opera tenants pela API (devolve 404).
* Levantamento das operações fora do HTTP e verificações de dados antes da publicação: `docs/TENANT-ISOLATION-VALIDACAO-2026-12.md`.
* Utilizadores não super admin com `tenant_id` nulo deixam de aceder às rotas de tenant (403). Antes de publicar em produção, confirmar com uma consulta só de leitura que não existem contas nessa situação.
