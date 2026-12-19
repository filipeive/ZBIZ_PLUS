# Validação complementar — isolamento de tenant e modo suporte

Ramo `feature/security-data-integrity`, Dezembro 2026. Complementa `docs/05_MULTI_TENANCY.md`.
Nada neste documento foi executado em produção.

---

## 1. Operações fora do HTTP (sem enforcing)

Fora de pedidos HTTP o `TenantScope` só filtra se houver tenant no contexto ou utilizador autenticado. Em comandos Artisan, jobs e seeders normalmente não há nenhum dos dois, por isso **as consultas a modelos com `BelongsToTenant` devolvem dados de todos os tenants**. Nenhum destes pontos foi alterado nesta fase.

### 1.1 Globais por intenção (correctas)

| Operação | Motivo |
|---|---|
| `zbiz:new-tenant` (`CreateClientTenant`) | Cria um tenant novo; grava `tenant_id` explícito em todos os registos. |
| `zbiz:offline-setup` | Configuração inicial de instalação local; usa `withoutGlobalScopes` e `tenant_id` explícito. |
| `migrations:sync-legacy` | Opera só sobre a tabela `migrations`. |
| `passwords:cleanup` | Limpeza de senhas temporárias expiradas de todos os utilizadores (a tabela não tem `tenant_id`). Fora do âmbito: o comando usa colunas que não existem no esquema do repositório (Workstream E). |
| `test:permissions {email}` | Diagnóstico de permissões de um utilizador. |

### 1.2 Limitadas a um tenant e já correctamente filtradas

| Operação | Como filtra |
|---|---|
| `zbiz:sync-push` (agendado de 5 em 5 min) | Itera tenants com `withoutGlobalScopes()->where('tenant_id', $tenant->id)` em cada consulta. |
| `zbiz:seed-pharma-catalog {tenant_id?}` | `updateOrCreate` com `tenant_id` explícito. Sem argumento usa o primeiro tenant (`Tenant::first()`) — ver 1.4. |
| Webhook M-Pesa (`/api/webhooks/mpesa`) | Pedido HTTP sem tenant; pagamento por `withoutGlobalScopes` e subscrição pela chave do pagamento com `tenant_id` igual. |
| Sincronização por licença (`/api/sync/*`) | `withoutGlobalScopes` com `tenant_id` derivado da licença autenticada. |

### 1.3 Deveriam ser limitadas a um tenant — **risco**

**`finances:sync-missing-sales` (`SyncMissingSaleTransactions`) — risco crítico de contaminação financeira entre tenants.**
- Procura vendas de **todos** os tenants sem transacção financeira (`Sale::where(...)` sem scope na consola).
- Para cada venda chama `FinancialService::syncSaleTransaction()`, que resolve a conta com `getDefaultAccountForPaymentMethod()`: `FinancialAccount::where('slug', 'caixa-principal')->first()` **sem filtro de tenant nem de filial**. Na consola isto devolve a primeira conta encontrada, normalmente de outro tenant.
- Resultado: o recebimento de uma venda do tenant X pode ser lançado na conta e no saldo do tenant Y. O `tenant_id` da transacção criada também não é definido pelo contexto (não há tenant na consola).
- `--dry-run` não altera dados; a execução real sim.
- **Recomendação:** não executar em produção até ser corrigido (opção `--tenant` obrigatória, `TenantContext` definido por tenant e conta resolvida por `tenant_id` e `branch_id` da venda). A correcção toca regras financeiras e fica para aprovação no Workstream C.
- **Actualização (Workstream C5):** corrigido no ramo `feature/security-data-integrity`. A conta passa a ser resolvida pelo tenant e filial da venda, sem depender do contexto; sem conta, nada é lançado e fica erro em log. Confirmou-se em teste que o código antigo lançava na conta sem tenant criada pela migração `2026_04_15_120000`. Verificações de dados antes de qualquer execução: `docs/PAGAMENTOS-E-RAZAO-FINANCEIRO.md`. O comando não foi executado fora da base de testes.

**`zbiz:backup-cloud-push`**
- O fallback nativo exporta **todas as tabelas inteiras** (`DB::table($t)->get()`), e o `mysqldump` exporta a base completa. O envio é marcado com um único `tenant_id` (`--tenant` ou `Tenant::first()`, ou `1`).
- Correcto numa instalação local de um só tenant; **num servidor multi-tenant enviaria os dados de todos os tenants** para a nuvem associados a um deles.
- Recomendação: recusar a execução quando existir mais de um tenant, ou exportar apenas linhas do tenant.

### 1.4 Isolamento ainda por validar

| Operação | O que falta validar |
|---|---|
| `zbiz:seed-pharma-catalog` sem argumento e `MozambiqueNationalPharmaCatalogSeeder` | Escolhe `Tenant::first()`; num servidor multi-tenant semearia o catálogo no tenant errado se o argumento for omitido. |
| `DemoUserSeeder` + `POST /demo-login` (público) | O seeder cria `demo@reprosys.com` como **admin sem tenant**. Antes do fail-closed, qualquer visitante que usasse o login demo via dados de todos os tenants. Agora recebe 403 nas rotas de tenant (teste `test_demo_login_user_without_tenant_cannot_read_any_tenant_data`). Confirmar se o seeder foi executado em algum servidor e decidir se a rota deve existir. |
| Notificações em fila (`LowStockAlert`, `DebtOverdueNotification`, `OrderStatusChanged`) | Implementam `ShouldQueue`, mas nenhum ponto do código as dispara hoje. Quando forem usadas, o worker corre sem tenant: devem receber o `tenant_id` e filtrar explicitamente. |
| Jobs `UpdateOverdueDebtsJob`, `SendOrderReminderJob`, listener `SendOrderNotification` | Vazios e nunca despachados. Sem risco actual; mesmo requisito quando forem implementados. |
| Observers `ProductObserver`, `DebtObserver`, `OrderObserver` | Não estão registados. Se forem registados, correm também em comandos e seeders sem tenant. |

---

## 2. Contas com `tenant_id` nulo

### 2.1 Como identificar antes da publicação
Consultas **só de leitura**, para serem executadas pela equipa de operação (não foram executadas):

```sql
-- Utilizadores sem tenant, por papel. Só o super admin é legítimo.
SELECT u.id, u.email, r.name AS papel, u.is_active, u.last_login_at, u.created_at
FROM users u LEFT JOIN roles r ON r.id = u.role_id
WHERE u.tenant_id IS NULL
ORDER BY r.name, u.id;

-- Utilizadores ligados a um tenant inexistente (também ficam sem tenant resolvido → 403).
SELECT u.id, u.email, u.tenant_id
FROM users u LEFT JOIN tenants t ON t.id = u.tenant_id
WHERE u.tenant_id IS NOT NULL AND t.id IS NULL;
```

Classificação do resultado:
- papel `super_admin` → legítimo;
- `demo@reprosys.com` → conta demo; decidir se deve existir (ver 1.4);
- outros papéis → associar ao tenant correcto ou desactivar, **por decisão do responsável**, antes de publicar. Sem isso, estas contas recebem 403 após o login.

### 2.2 Caminhos que ainda criam utilizadores sem tenant
- `UserController::store` usa `current_tenant_id() ?? auth()->user()->tenant_id`: um super admin **fora do modo suporte** que crie um utilizador pelo ecrã de utilizadores gera um utilizador sem tenant.
- `RegisteredUserController` (Breeze) cria utilizador sem tenant, mas não está ligado a nenhuma rota (o registo usa `RegisterController`).

---

## 3. Linhas filhas com `tenant_id` nulo (`SaleItem`, `OrderItem`, `DebtItem`)

### 3.1 Origem — o código actual ainda cria linhas sem `tenant_id`
| Local | Modelo |
|---|---|
| `Order::convert` (`app/Models/Order.php`) | `SaleItem` |
| `OrderController` — conversão de pedido em venda (2 pontos, `$sale->items()->create`) | `SaleItem` |
| `OrderController` — pedido a crédito | `DebtItem` |
| `DebtController::update` (recriação dos itens) | `DebtItem` |

### 3.2 Impacto
- **Isolamento:** estes modelos não têm scope global (excepção justificada), por isso as linhas com `tenant_id` nulo continuam visíveis através do pai (venda, pedido, dívida), que tem scope. Acrescentar `BelongsToTenant` a estes modelos ocultaria estas linhas em ecrãs, recibos e relatórios — motivo da excepção.
- **Guarda de bindings:** um modelo com `tenant_id` nulo não é bloqueado. Hoje nenhuma rota activa vincula directamente estes modelos (as rotas `sales/{sale}/items/{item}/discount` apontam para métodos que não existem no `SaleController`).
- **Relatórios:** os relatórios web e o dashboard filtram por `sales.tenant_id` (join) e incluem estas linhas. A API `Api/V1/ReportController` filtra por `sale_items.tenant_id` e **exclui** as vendas geradas por pedidos (sub-contagem de quantidades e custo nesses relatórios). Situação preexistente.

### 3.3 Proposta (não executada)
1. Corrigir os quatro caminhos para gravar `tenant_id` (e `branch_id`) do pai.
2. Backfill aditivo, idempotente, a validar primeiro na base descartável:
   ```sql
   UPDATE sale_items si JOIN sales s ON s.id = si.sale_id SET si.tenant_id = s.tenant_id WHERE si.tenant_id IS NULL;
   UPDATE order_items oi JOIN orders o ON o.id = oi.order_id SET oi.tenant_id = o.tenant_id WHERE oi.tenant_id IS NULL;
   UPDATE debt_items di JOIN debts d ON d.id = di.debt_id SET di.tenant_id = d.tenant_id WHERE di.tenant_id IS NULL;
   ```
3. Só depois avaliar `BelongsToTenant` nestes modelos.

---

## 4. Contagem de testes (SQLite vs MariaDB)

| Execução | Total | Composição |
|---|---|---|
| SQLite (`php artisan test`) | 271 (hoje 299) | suite do projecto |
| MariaDB (`pest -c phpunit.mariadb.xml`) | 272 = 268 + 4 (hoje 300 = 296 + 4, para 299 em SQLite) | suite do projecto (271) **+ 1 teste-sonda** (`ConnectionProbeTest`, no scratchpad, fora do repositório) que confirma `driver=mysql`, porta 3399 e base `zbiz_phase1_test` antes de qualquer teste |
| Baseline MariaDB no commit anterior | 251 = 247 + 4 | 250 do projecto + a mesma sonda |

As 4 falhas em MariaDB são idênticas no baseline e não são causadas por este ramo: os testes usam IDs fixos (`tenant_id => 1`, `plan_id` inexistente) que só funcionam em SQLite, onde as chaves estrangeiras não são verificadas e os IDs recomeçam em cada teste. Testes afectados: `CloudBackupTest` (catálogo farmacêutico), `SettingsUpdateTest`, `LocalCloudSyncTest` (2).

A instância MariaDB 10.11 descartável **não substitui** a validação em MySQL 8.0 (versão de produção).

---

## 5. Consola do dono durante o modo suporte (validação final)

**Antes:** `EnsureOwnerAccess` só verificava `isSuperAdmin()`. Em modo suporte à Empresa A, todas as rotas `owner` continuavam disponíveis (listar, alterar, suspender e aprovar qualquer tenant; licenças; CMS; iniciar suporte noutro tenant), e o guarda de bindings isentava estas rotas. Em `UserController`, a listagem, as estatísticas e a folha salarial filtravam por tenant só para não super admins, mostrando utilizadores de todos os tenants durante o suporte.

**Depois:**
- `TenantContext::isSupportMode()` reflecte o modo suporte validado.
- `EnsureOwnerAccess` devolve 403 a todas as rotas `owner` em modo suporte, excepto a lista explícita `SUPPORT_MODE_ALLOWED_ROUTES` (`owner.tenants.leave-impersonate`). Operações globais exigem sair do suporte (acção explícita e registada).
- O guarda de bindings já não isenta rotas `owner` em modo suporte.
- `UserController`: âmbito global do super admin só sem tenant activo.
- API: o modo suporte é baseado em sessão e não existe na API (sem sessão); não há rotas `owner` na API. O super admin com `X-Tenant-ID` fica limitado a esse tenant pelo binding e os controladores da API v1 usam o `tenant_id` do utilizador (fail-closed).

**Evidência:** `tests/Feature/Security/OwnerConsoleSupportModeTest.php` — 6 dos 13 testes falhavam com o código anterior; todos passam agora, incluindo os cenários de acesso global fora do suporte.
