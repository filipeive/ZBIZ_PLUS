# Matriz de Lacunas de Implementação — ZBIZ+

**Actualizado:** 2026-12-21 · Ver contexto em [MATURITY-AUDIT-2026-12.md](MATURITY-AUDIT-2026-12.md)

Estados: **IMPLEMENTED** (funciona e verificado) · **PARTIALLY IMPLEMENTED** · **NOT IMPLEMENTED** · **NEEDS IMPROVEMENT** · **NEEDS VALIDATION**.
Prioridade: P0 crítico · P1 alto · P2 médio · P3 baixo.

---

## 1. Segurança e isolamento

### 1.1 Gestão de utilizadores entre tenants — IMPLEMENTED (neste ramo) · P0
- **Esperado:** um admin só gere utilizadores do seu tenant.
- **Antes:** `User` não tem scope de tenant e `UserController` usava route model binding sem verificação. Admin do tenant A podia ver, editar, repor senha, activar/desactivar e eliminar qualquer utilizador, incluindo o super admin.
- **Local:** `app/Http/Controllers/UserController.php`
- **Correcção:** `ensureSameTenant()` em todas as rotas `{user}` (404), lista branca de campos, `branch_id` validado contra o tenant.
- **Aceitação:** `tests/Feature/Security/CrossTenantUserAccessTest.php` (11 testes).

### 1.2 Escalada para `super_admin` — IMPLEMENTED (neste ramo) · P0
- **Antes:** `role_id` validado com `exists:roles,id`. Um admin de tenant podia criar um super admin ou promover-se pelo perfil.
- **Local:** `UserController`, `ProfileController`.
- **Correcção:** só o super admin pode atribuir `super_admin`; o papel deixa de aparecer nas listas.

### 1.3 Pesquisa de funcionários e listas de utilizadores — IMPLEMENTED (neste ramo) · P0
- **Antes:** `/debts/search/employees` (qualquer utilizador autenticado) devolvia nome e email de utilizadores de todos os tenants. O mesmo nas listas de dívidas, pesquisa global e relatório de despesas.
- **Local:** `DebtController`, `SearchController`, `ReportController`.

### 1.4 Cotações sem permissões — IMPLEMENTED (neste ramo) · P1
- **Antes:** qualquer utilizador autenticado podia criar e converter cotações em vendas, com baixa de stock; dupla submissão convertia duas vezes.
- **Correcção:** `create_sales` para criar/converter, `view_sales` para ler; bloqueio de linha na conversão.
- **Aceitação:** `tests/Feature/Security/QuotationAuthorizationTest.php`.

### 1.5 Scope de tenant falha aberto — IMPLEMENTED (ramo `feature/security-data-integrity`) · P0
- **Antes:** sem tenant resolvido, modelos com `BelongsToTenant` devolviam dados de todos os tenants.
- **Correcção:** `TenantScope` falha fechado em pedidos HTTP (fora do super admin); middleware `tenant.required` devolve 403 a utilizador autenticado sem tenant; `RestaurantTable` e `CashShiftAudit` com trait; `Setting::get/set` limitados ao tenant; webhook M-Pesa obtém a subscrição por chave explícita.
- **Aceitação:** `tests/Feature/Security/TenantIsolationFailClosedTest.php`, `TenantModelArchitectureTest.php` (lista de excepções justificadas em `docs/05_MULTI_TENANCY.md`).
- **Restante:** consola e filas continuam sem falha fechada (filtro explícito por comando).

### 1.6 Modo suporte confia apenas na sessão — IMPLEMENTED (ramo `feature/security-data-integrity`) · P2
- **Correcção:** `IdentifyTenant` só aceita modo suporte para super admin com `support_owner_id` igual ao seu id; caso contrário limpa as chaves e regista. `current_tenant_id` da sessão só vale para super admin. Início e fim do modo suporte registados em log.
- **Route model binding:** tenant resolvido antes do binding e guarda genérico `EnforceTenantRouteBindings` (404 para modelo vinculado de outro tenant, web e API).
- **Consola do dono em modo suporte:** bloqueada excepto `owner.tenants.leave-impersonate`; super admin sem âmbito global em controladores de tenant durante o suporte.
- **Aceitação:** `tests/Feature/Security/SupportModeAuthorizationTest.php`, `TenantRouteBindingTest.php`, `OwnerConsoleSupportModeTest.php`.
- **Restante:** ver `docs/TENANT-ISOLATION-VALIDACAO-2026-12.md` (operações fora do HTTP, contas sem tenant, linhas filhas sem `tenant_id`).

### 1.7 Regras `exists` sem tenant — PARTIALLY IMPLEMENTED · P2
- Corrigido: finanças (conta, filial), consultas entre filiais, funcionário em dívidas.
- Restante (protegido indirectamente pelo scope global, mas sem defesa em profundidade): `ProductController` (`category_id`, `supplier_id`, `linked_product_id`), `StockMovementController`, `QuotationController`, `ExpenseController`, `StoreOrderRequest`, `OrderController` (`restaurant_table_id`), `SaleController` (`user_id`) e controllers `Api/V1`.

### 1.8 Rotas de restaurante sem permissão — NEEDS IMPROVEMENT · P2
- `restaurant/tables` e `restaurant/kitchen` só verificam tipo de negócio e tenant/filial. Um operador de caixa pode criar e apagar mesas.

### 1.9 Credenciais, sync, backups e tokens da API — PARTIALLY IMPLEMENTED (C9 Fase A) · P0 · **rotação requer aprovação**
- Auditoria e plano: [SECURITY-CREDENTIAL-ROTATION.md](SECURITY-CREDENTIAL-ROTATION.md). Correcções: [SECURITY-HARDENING-PHASE-A.md](SECURITY-HARDENING-PHASE-A.md).
- Corrigidos (C9): token mestre sem valor por omissão; segredos fora das definições e do JSON (permissão `manage_integrations`); destinos de sync e backup validados no servidor (HTTPS, hosts do operador, sem IPs internos, IP fixado, sem redireccionamentos); backups com propriedade (`backup_records`), dumps de plataforma só para o super admin, password fora da linha de comandos; registo público da API desactivado e rate limiting nos pontos de autenticação.
- Corrigidos depois do C9: **tokens Sanctum** com `expires_at` (TTL 30 dias, `SANCTUM_TOKEN_TTL_MINUTES`), expiração por inactividade e aceitação por política (`ApiTokenPolicy`, `Sanctum::authenticateAccessTokensUsing`); mudança/reposição de senha e desactivação revogam os tokens (`ApiTokenPolicy::revokeAll`, preservando o token do próprio pedido). **Ingest/verify-license** recusa licenças revogadas e expiradas e só aceita licença utilizável (`isExpired()`, `resolveIngestLicense`). **`forgot/reset-password` da API** (2026-12-21) deixaram de ser simulados: usam o broker Laravel (envio real do link, resposta neutra sem enumeração; redefinição real com regeneração de `remember_token` e revogação dos tokens de API). Aceitação: `tests/Feature/Api/V1/AuthPasswordResetTest.php`.
- Por corrigir (plano de rotação de licenças, `SECURITY-CREDENTIAL-ROTATION.md` — fase A de código + fases B/C de rotação, **requer aprovação**): `verify-license` com PII; serial como token em claro (guardar só `sha256` + sufixo); HMAC/assinatura de licença sem `kid`; resposta da nuvem sem verificação de assinatura na activação offline.
- Compatibilidade MySQL 5.7.44 da nova migração: analisada mas não executada (script preparado).
- Nenhuma credencial foi rodada.

---

## 2. Integridade de dados

### 2.1 Dupla baixa de stock na primeira venda de uma filial — IMPLEMENTED (ramo `feature/security-data-integrity`) · P0
- **Antes (verificado por execução):** stock 10, venda 2 → global 8, filial 6.
- **Local:** `app/Services/Inventory/StockManagerService.php` (`adjustStock`, criação de `ProductBranch` com o stock já decrementado).
- **Correcção (2026-12-21):** a nova linha `ProductBranch` passa a nascer com o stock global de ANTES do movimento e é ajustada uma só vez (corrige também o simétrico nas entradas). A filial espelha o global na primeira operação; a semântica actual ("sem linha = herda o global") mantém-se, sem migração nem risco para tenants existentes. Resultado: stock 10, venda 2 → global 8, filial 8.
- **Aceitação:** `tests/Feature/Core/MultiBranchStockTest.php` — dupla baixa na saída, simétrico na entrada, e filial com linha própria não afectada.
- **Fora de âmbito (decisão D, lote próprio):** o modelo "filial nova começa a zero / alocação explícita" é uma mudança de modelo maior (quebra tenants de uma filial, exige backfill e reconciliação com 2.2) e fica planeado à parte, não foi feito aqui.

### 2.2 Dois caminhos de baixa de stock — IMPLEMENTED (ramo `feature/security-data-integrity`, 2026-12-21) · P1
- Antes: `Product::updateStock()` (vendas, cotações, pedidos, API) mexia só no stock global e nunca em `product_branches`, pelo que o stock por filial divergia a cada movimento; só `StockManagerService::adjustStock` (2.1) era consciente da filial.
- Correcção: `updateStock()` passou a manter o global **e** a linha de filial numa transacção, com a semântica 2.1 (filial sem linha herda o global; a 1.ª operação cria a linha a partir do global de ANTES do movimento, sem dupla baixa). Mantêm-se intactas as garantias C12 do stock global: redução atómica condicional (segura entre pedidos concorrentes), `withoutGlobalScopes` e a mesma `InsufficientStockException`; o movimento de stock só é criado após o sucesso da baixa/entrada.
- Aceitação: `tests/Feature/Core/UpdateStockBranchConsistencyTest.php` (filial nova sem dupla baixa, filial existente, entrada); `tests/Feature/Security/C12SettingsAndStockTest.php` e `MultiBranchStockTest.php` continuam verdes.

### 2.3 Quantidades fraccionadas truncadas — IMPLEMENTED (ramo `feature/security-data-integrity`, 2026-12-21) · P1
- Antes: a validação aceitava 0,01 mas o stock e as colunas eram inteiros, logo vender 1,5 kg baixava 1 e 0,5 baixava 0. O esquema era inconsistente (cotações/insumos/auditorias já eram decimais).
- Correcção (opção **(b)** da auditoria): migração aditiva `2026_12_24_120000_make_quantity_columns_decimal` converte para `decimal(12,3)` as colunas de quantidade/stock de `products`, `product_branches`, `sale_items`, `debt_items`, `order_items`, `stock_movements`, `product_batches`, `stock_transfers`, `expenses`, `branch_product_inquiries` e `stock_reviews` (preserva os valores: 10 → 10.000). Os casts dos modelos passaram a `decimal:3`; a camada de stock (`StockManagerService`, `StockAvailability`, `Product::updateStock/getStockForBranch`, `PharmacyBatchService`, `SaleDeletionService`) e as assinaturas/`(int)` passaram a `float`; as validações `integer` de quantidade/stock passaram a `numeric` (min 0,01). `SaleDeletionService` repõe agora global + filial pelo caminho único (ver 2.2). `InsufficientStockException` mostra fraccionados.
- MySQL 5.7: `->change()` de inteiro para `decimal(12,3)` é DDL padrão e preserva os dados; **a migração não foi executada contra nenhuma base real** (segue a convenção do ramo).
- Aceitação: `tests/Feature/Core/FractionalQuantityStockTest.php` (venda 1,5 e 0,25, entrada 2,75, sem-negativo fraccionado). Suite completa verde.

### 2.4 Preço e desconto vindos do cliente — PARTIALLY IMPLEMENTED (ramo `feature/security-data-integrity`, C1/C2) · P0
- POS online, POS offline, API v1 e venda manual: o servidor calcula o preço autorizado (preço efectivo, promoção incluída). Preço diferente exige `override_price` e motivo obrigatório, e fica em `sale_adjustment_audits`.
- Descontos exigem `apply_discount`, nunca excedem a linha nem o subtotal, sem tecto percentual arbitrário, e ficam auditados. Descontos pós-venda (web e API) com as mesmas regras.
- Detalhe: `docs/POS-PRECOS-E-DESCONTOS.md`.
- **Cotações (2026-12-21):** `QuotationController::store` passou a ser autoridade de preço/desconto como o POS — linhas com produto usam o preço autorizado (promoção incluída), um preço diferente exige `override_price` + motivo, descontos exigem `apply_discount` e não excedem a linha; linhas de texto livre (sem produto) mantêm o preço introduzido. Aceitação: `tests/Feature/Sales/QuotationPricingAuthorizationTest.php`.
- **Encomendas e vendas a crédito (2026-12-21):** `OrderController` (`store`/`update`) e `DebtController` (`createProductDebt` via `store`, e `storeFromSale`) passaram a resolver o preço no servidor como o POS — linhas com produto usam o preço autorizado, um preço diferente exige `override_price` + motivo; produto de outra empresa é recusado. As encomendas não têm desconto por linha, por isso só se autoriza o preço. Aceitação: `tests/Feature/Sales/OrderPricingAuthorizationTest.php`, `tests/Feature/Sales/DebtPricingAuthorizationTest.php`.
- API v1: a venda (`Api\V1\SaleController`) já é autoridade de preço no servidor. Os endpoints v1 de encomenda e dívida **não** confiam em preços de produto do cliente — `Api\V1\OrderController::store` é um stub (não persiste itens nem preço) e `Api\V1\DebtController::store` só aceita um `total_amount` de dívida em dinheiro (sem base em produtos, como a dívida-dinheiro do web); resolver o tenant por `user->tenant_id` é o comportamento **seguro** (um utilizador normal não sobrepõe o tenant por header — ver `IdentifyTenant`).
- **Auditoria do override persistida (2026-12-21):** migração aditiva `2026_12_24_130000_add_source_to_sale_adjustment_audits` acrescenta um alvo genérico (`source_type`/`source_id`) a `sale_adjustment_audits`, mantendo `sale_id` para as vendas. `QuotationController::store`, `OrderController::store` e `DebtController` (`createProductDebt`, `storeFromSale`) gravam um registo `price_override` (valor autorizado, valor aplicado, quantidade, motivo) sempre que o preço aplicado difere do autorizado. Aceitação: `tests/Feature/Sales/OverrideAuditPersistenceTest.php`.
- Em falta: desconto pós-venda via API não sincroniza o razão financeiro (já não sincronizava); auditar o override também em `OrderController::update` (actualização de encomendas) fica para seguimento.

### 2.4.1 Pagamento insuficiente aceite em silêncio — IMPLEMENTED (ramo `feature/security-data-integrity`, C3) · P0
- POS, offline, venda manual e API v1 validam o valor pago contra o total do servidor (422 se insuficiente; entrada a crédito ≤ total). Passagem de/para crédito pela edição/API recusada. API v1 passa a lançar recebimentos e dívidas. Ver `docs/PAGAMENTOS-E-RAZAO-FINANCEIRO.md`.
- Em falta: repartição de pagamentos mistos.

### 2.4.3 Pagamentos de dívidas duplicados — IMPLEMENTED (ramo `feature/security-data-integrity`, C6.3) · P0
- Chave de idempotência com índice único, lock e saldo em decimal, um recebimento por operação, resposta consistente a repetições. A API passa a usar a mesma acção que a web (antes não lançava no razão e `mark-as-paid` não registava pagamento).

### 2.4.4 Eliminação de venda inconsistente — IMPLEMENTED (ramo `feature/security-data-integrity`, C6.4) · P0
- Serviço único web/API: lock, stock reposto como foi descontado (filial incluída), razão estornado, auditoria; recusa vendas com dívida, encomenda ou cotação. Cancelar e eliminar dívidas pela API seguem as regras da web.
- NEEDS IMPROVEMENT: a eliminação continua física e os lotes FEFO não são repostos. A anulação sem apagar depende de uma decisão fiscal.

### 2.4.5 Valores monetários do browser em cotações, encomendas e dívidas — IMPLEMENTED (ramo `feature/security-data-integrity`, 2026-12-21) · P0
- Cotações (`QuotationController`), encomendas (`OrderController`) e vendas a crédito (`DebtController`) passaram a ser autoridade de preço no servidor, como o POS: ver 2.4. Auditoria e proposta originais em `docs/FINANCIAL-DATA-RECONCILIATION.md` §5.
- Motivo/auditoria do override persistido nestes fluxos (migração `...add_source_to_sale_adjustment_audits` + `source_type`/`source_id`): ver 2.4.

### 2.4.6 Dados históricos do razão por reconciliar — PARTIALLY VALIDATED (C7) · P0
- Cópia de produção de 2026-12-19 auditada em leitura (`docs/PRODUCTION-FINANCIAL-RECONCILIATION-REPORT.md`): nenhuma anomalia de tenant, saldo ou duplicação. Em aberto: 3 contas sem tenant (vazias), divergência de datas em 2 vendas, outras instalações não auditadas.
- Consultas só de leitura em `docs/sql/financial-reconciliation-audit.sql`, validadas numa base descartável. O plano de migração (C6.2) não foi executado.

### 2.4.2 `finances:sync-missing-sales` lança vendas noutra empresa — IMPLEMENTED (ramo `feature/security-data-integrity`, C5) · P0
- Conta resolvida pelo tenant e filial da venda; sem conta → erro e nada lançado; idempotente e atómico por venda; guarda contra lançamentos entre tenants. Comando não executado fora de testes.
- **NEEDS VALIDATION** antes de executar em produção: auditoria SQL em `docs/sql/financial-reconciliation-audit.sql` (contas e lançamentos sem tenant, ver 2.4.6).

### 2.4.7 Empresas e filiais sem contas financeiras — PARTIALLY IMPLEMENTED (ramo `feature/security-data-integrity`, 2026-12-21) · P1
- Antes: a consola do dono e a criação de filiais não criavam contas; desde o C5 as vendas nessas empresas/filiais não geravam recebimento (erro no log). Proposta em `docs/PRODUCTION-FINANCIAL-RECONCILIATION-REPORT.md` §6.
- Correcção (código, sem mexer em dados de produção): `TenantFinancialAccountProvisioner::ensureDefaults(tenant, branch)` — `firstOrCreate` idempotente de `caixa-principal` e `carteira-movel` por `(tenant_id, branch_id, slug)`, saldo 0, sem tocar em contas existentes. Ligado à consola do dono (`TenantControlCenterController::store`) e à criação de filiais (`BranchController::store`). Comando `finances:ensure-accounts {--tenant=} {--force}` para instalações já existentes (só leitura por omissão; cria apenas com `--force`). Aceitação: `tests/Feature/Financial/EnsureFinancialAccountsTest.php`.
- **Em falta (alteração de dados em produção, requer autorização própria):** correr `finances:ensure-accounts --force` em produção; desactivar (nunca apagar) as contas sem tenant #1/#2/#3 que cumprem as 4 condições do §6.4; índice único `(tenant_id, branch_id, slug)` após consulta de duplicados; tornar inactivas as inserções sem tenant das migrações 04_15/04_28 para instalações novas. Validar em MySQL 5.7.

### 2.4.8 Migração de idempotência com data futura — NEEDS IMPROVEMENT · P3 · **requer aprovação**
- Recomenda-se renomear `2026_12_20_100000` para `2026_12_19_120000` antes do merge (§7 do relatório C7).

### 2.5 Duplicação de venda por re-submissão no POS — IMPLEMENTED (neste ramo) · P1
- Chave `offline_id` por checkout reutilizada em tentativas com resultado incerto; índice único `(tenant_id, offline_id)` já existia.

### 2.6 Pedido/mesa fora da transacção da venda — NEEDS IMPROVEMENT · P3
- `POSController::storeSale`.

---

## 3. Fluxos funcionais

### 3.1 Senhas temporárias — IMPLEMENTED (ramo `feature/security-data-integrity`) · P1 · **esquema de produção por validar**
- **Esquema no repositório:** `user_id, password, expires_at, is_used, created_by` + `used_at` (migração aditiva `2026_12_21_100000_add_used_at_to_temporary_passwords_table`).
- **Modelo/código:** `TemporaryPassword` alinhado com o esquema real (`password`, `is_used`, `used_at`), com `password_hash` como alias de leitura. `createForUser()`, `markAsUsed()` e consultas usam `is_used`/`used_at` com guarda `hasUsedAtColumn()` para instalações ainda não migradas.
- **Correcção 2026-12-21:** a limpeza agendada `passwords:cleanup` consultava a coluna inexistente `used` (devia ser `is_used`) e `used_at` sem guarda — falhava com erro SQL no esquema real. Passou a usar `is_used` e `TemporaryPassword::usedTimestampColumn()` (recorre a `updated_at` onde `used_at` falta). Aceitação: `tests/Feature/Auth/CleanupExpiredTemporaryPasswordsTest.php`.
- **Por validar:** o esquema da base de produção, que pode vir do ReproSys (a migração aditiva é `hasColumn`-segura).

### 3.2 Notificações de stock baixo — NOT IMPLEMENTED · P2
- `ProductObserver` não está registado em nenhum provider; a notificação nunca dispara. O destinatário foi corrigido para o tenant do produto, para quando for activado.

### 3.3 Editar utilizador com nova senha — IMPLEMENTED (neste ramo)
- Antes dava erro 500.

### 3.4 Atalhos do dashboard para módulos fora do plano — IMPLEMENTED (neste ramo) · P3

### 3.5 Turno "de hoje" em UTC — NEEDS IMPROVEMENT · P2
- `config/app.php` `timezone = UTC`; Moçambique UTC+2.

---

## 4. Experiência e identidade

### 4.1 Tokens de marca centralizados — IMPLEMENTED (neste ramo)
- Ver [08-TENANT-BRANDING-AND-THEMES.md](08-TENANT-BRANDING-AND-THEMES.md).

### 4.2 Verde fixo nas views — PARTIALLY IMPLEMENTED · P2
- Migrados: componentes `x-ui`, POS, topo, atalhos do dashboard. Restam cerca de 120 views.

### 4.3 Tema claro/escuro — NEEDS IMPROVEMENT · P2
- Por sobreposição `!important`; preferência só em `localStorage`.

### 4.4 Português/Inglês — PARTIALLY IMPLEMENTED (ramo `feature/security-data-integrity`, 2026-12-21) · P1
- Ver [09-I18N-AND-LOCALIZATION.md](09-I18N-AND-LOCALIZATION.md).
- **Passo 1 (2026-12-21):** português é o idioma por omissão (`config/app.php`: `locale`/`fallback_locale` → `pt`) e as mensagens de validação saem em PT — `lang/pt/validation.php` (traduzido) e `lang/en/validation.php` (base do framework, para `en`). Elimina a mistura de idiomas (ecrã PT com erros em inglês). Aceitação: `tests/Feature/I18n/DefaultLocaleTest.php`.
- **Passo 2 (2026-12-21):** troca de idioma em runtime. Middleware `SetLocale` (no grupo web, a seguir a `IdentifyTenant`) resolve o idioma por precedência: sessão `app_locale` (escolha explícita, vale para convidados) → `users.locale` → `tenants.settings['locale']` → `config('app.locale')`. Selector no perfil (`profile/edit`) + rota pública `POST /locale` (`LocaleController`), que guarda na sessão e persiste em `users.locale` (migração aditiva `2026_12_24_140000_add_locale_to_users_table`). Idiomas suportados em `config('app.supported_locales')`. Aceitação: `tests/Feature/I18n/LocaleSwitchTest.php`.
- **Passo 3 — em curso (2026-12-21):** migração dos textos das views por módulo. Lotes feitos — **layout/menus** (transversal): `partials/sidebar.blade.php` + `layouts/app.blade.php` → `lang/{pt,en}/nav.php` e `layout.php`; **barra superior**: `partials/topbar.blade.php` (pesquisa global e acesso rápido, troca de filial, notificações, badge de teste, menu/avatar do utilizador, toggle de tema) → `lang/{pt,en}/topbar.php`, reutilizando `nav.user.*` e `nav.items.pos` para os itens partilhados. Pluralização de "dia/dias" via `trans_choice('layout.license.day', …)`. Teste de cobertura `tests/Feature/I18n/TranslationCoverageTest.php` (paridade de chaves pt/en por ficheiro + resolução por locale). Nota: valores com `&` guardam-se em texto simples (o `{{ }}` escapa para `&amp;`, igual ao HTML original).
- **Dashboard (2026-12-21):** `resources/views/dashboard/index.blade.php` → `lang/{pt,en}/dashboard.php` (saudação por hora, cabeçalho, botões de acção, cartões KPI, tabela de vendas recentes, cartões de alertas de stock/validade, séries e dias do gráfico). Strings em JS do gráfico via `{{ __() }}`/`@json`. Reutiliza `nav.items.dashboard` no `@section('title')`. Nota: a data longa do cabeçalho mantém-se em PT (`->locale('pt')`) — a localização de data/fuso é o item seguinte.
- **Datas localizadas (2026-12-22):** novo helper `localized_date($date, $preset)` (`app/Helpers/dates.php`, autoload composer) formata via `isoFormat` no idioma activo (o `SetLocale` já define o locale do Carbon). Substituídos os formatos de data dependentes de idioma em `dashboard/index.blade.php` (data do cabeçalho), `reports/monthly_sales.blade.php` e `expenses/rent-receipt.blade.php` (este último mostrava o mês em inglês com o token `F`). `diffForHumans()` passou a seguir o idioma automaticamente. Aceitação: `tests/Feature/I18n/LocalizedDateTest.php`.
- **POS — ecrã principal (2026-12-22):** `pos/index.blade.php` (incl. `<html lang>` e `<title>`), `partials/header`, `partials/catalog`, `partials/cart` e `partials/mobile-nav` → `lang/{pt,en}/pos.php`. Inclui as muitas strings em JS/Alpine (`x-text`, estados online/offline, rótulos de promoção/stock) e os atributos `aria-label`/`title`/`placeholder`.
- **POS — modais (2026-12-22):** `partials/{checkout,customer,table,shift,offline-review}-modal.blade.php` → secções `checkout`/`customer`/`table`/`shift`/`offline` de `pos.php`. Cobre labels/placeholders/aria e os `x-text` ternários (métodos de pagamento, estados de mesa, títulos dinâmicos de modal, textos de botão em curso).
- **POS — scripts JS (2026-12-22):** `partials/scripts.blade.php` (~1025 linhas Alpine). Seguindo doc 09 §4, as strings de runtime (SweetAlert, `notify*`, `prompt`, mensagens de erro) foram movidas para a secção `js` de `pos.php` e expostas via `const POS_I18N = @json(__('pos.js'))` no topo do script; interpolações usam tokens `:name`/`:count`/`:max`/`:id`/`:code`/`:amount`/`:table` substituídos no JS com `.replace()`. **NÃO traduzidos (propositado):** comentários de código, o `customer_name: 'Cliente Avulso'` do payload (dado de negócio enviado ao servidor) e `formatCurrency('pt-MZ')` (formato numérico, independente do idioma).
- **POS — recibos impressos (2026-12-22):** `pos/receipt.blade.php` e `pos/shift-receipt.blade.php` → `lang/{pt,en}/pos_receipt.php` (secções `sale`/`shift`). **Decisão do dono:** os recibos saem sempre na **língua do tenant**, não na da UI do operador. Novo helper `tenant_document_locale($tenant)` (`app/Helpers/locale.php`, autoload composer) resolve `tenants.settings['locale']` → `config('app.locale')`, ignorando de propósito a sessão e o utilizador; cada recibo faz `@php(app()->setLocale(tenant_document_locale(...)))` no topo e `<html lang="{{ app()->getLocale() }}">`. Interpolações via tokens `:id`/`:rate`/`:method`/`:amount`/`:datetime`. Fallbacks de dados em falta (Loja Principal, Caixa, Artigo, etc.) traduzidos; `number_format(…, ',', '.')` e `formatted_payment_method`/`official_invoice_title` (accessors do modelo) mantidos. Testes `TenantDocumentLocaleTest` + paridade em `TranslationCoverageTest`.
- **Listagens — lote 1 (2026-12-22):** `products/index.blade.php` → `lang/{pt,en}/products.php` (secção `index`). Cabeçalho, comutador de vista, cartões KPI + barra compacta, filtros/abas de tipo, cartões e tabela (incl. variantes farmácia/geral via ternários), títulos de acção, estados vazios e o `confirm()` de eliminação. Dados (nomes, categorias, unidades do produto) não traduzidos; fallbacks de UI (Geral, un, Loja…) traduzidos.
- **Listagens — lote 2 (2026-12-22):** `customers/index.blade.php` → `lang/{pt,en}/customers.php` (secção `index`). Cabeçalho, comutador grelha/tabela, KPIs + barra compacta, filtros/estado, tabela e grelha, estados vazios. `x-ui.stat-card` aqui usa props `label`/`description` (não `title`/`subtitle`) → `:label`/`:description`; descrições com contagem via token `:count`. Dados (nome, telefone, NUIT, morada, email, tipo de doc) não traduzidos.
- **Listagens — lote 3 (2026-12-22):** `sales/index.blade.php` → `lang/{pt,en}/sales.php` (secção `index`). Cabeçalho, alternância de métricas, comutador cartões/tabela, barra de ações (Relatórios/Venda Manual/POS), cartões KPI + barra compacta, filtros (pesquisa/método/datas), cartões e tabela, estados vazios e etiquetas de revisão de stock. Rótulos dos métodos de pagamento (`$paymentMethodMeta`) e fallbacks (Consumidor Final, Operador, Matriz, Dinheiro) traduzidos; dados (nome/telefone do cliente, nº, datas, valores e `number_format`) não traduzidos. Interpolações com token `:count`.
- **Listagens — lote 4 (2026-12-22):** `debts/index.blade.php` → `lang/{pt,en}/debts.php` (secção `index`). Cabeçalho, comutador grelha/tabela, ações (Relatório de Devedores / Registar Dívida), métricas (barra compacta + 4 KPIs com `label`/`description`), filtros (pesquisa / estado / tipo), cartões e tabela, etiquetas de estado (Liquidado/Vencido/Pendente), progresso de amortização e estados vazios. Fallbacks (Cliente Avulso, Sem contacto) e rótulos de tipo traduzidos; dados (nome/telefone/funcionário, datas, valores) não traduzidos.
- **Listagens — lote 5 (2026-12-22):** `orders/index.blade.php` → `lang/{pt,en}/orders.php` (secção `index`). Cabeçalho, comutador grelha/tabela, ações (Cozinha KDS / Relatórios / Nova Encomenda), métricas (barra compacta + 4 KPIs), filtros (pesquisa / estado / prioridade), cartões e tabela, estados vazios. Fallbacks (Cliente Avulso, prefixo "Mesa: ", Imediato) e o badge fixo "Cancelado" traduzidos; **accessors do modelo** `status_text`/`priority_text` mantidos (tal como os dados: nome/telefone, nº, datas, valores).
- **Listagens — lote 6 (2026-12-22):** `quotations/index.blade.php` → `lang/{pt,en}/quotations.php` (secção `index`). Cabeçalho, comutador grelha/tabela, ações (Modelos & IVA / Nova Cotação), métricas (barra compacta + 5 KPIs), filtros (pesquisa / estado / datas), cartões e tabela, badges de estado (Convertida/Aprovada/Enviada/Rejeitada/Rascunho), regime de IVA (Isento), validade/expiração e estados vazios. Dados (nº, nome/NUIT, datas, valores, taxa de IVA) não traduzidos.
- **Listagens — lote 7 (2026-12-22):** `categories/index.blade.php` → `lang/{pt,en}/categories.php` (secção `index`, inclui o modal criar/editar). Cabeçalho, comutador grelha/tabela, Nova Categoria, métricas (barra compacta + 4 KPIs), pesquisa, cartões e tabela, badges Ativa/Inativa, `confirm()` de apagar, estados vazios, e todos os campos do modal. Também os **28 rótulos de ícones** (tooltips do seletor) numa subsecção `icons` indexada pela classe FA. Dados (nome/descrição) não traduzidos.
- **Listagens — lote 8 (2026-12-22):** `suppliers/index.blade.php` → `lang/{pt,en}/suppliers.php` (secção `index`). Cabeçalho, comutador grelha/tabela, Novo Fornecedor, métricas (barra compacta + 4 KPIs), filtros (pesquisa / estado), cartões e tabela, toggle ativo/inativo (títulos + badges Habilitado/Desabilitado), estados vazios. Fallbacks (N/D, Sem contacto) e rótulos (NUIT:, Termos:) traduzidos; dados (nome, NUIT, contacto, dados bancários) não traduzidos.
- **Listagens — lote 9 (2026-12-22):** `expenses/index.blade.php` (999 linhas) → `lang/{pt,en}/expenses.php` (secção `index`, 110 regras). Listagem (toolbar, KPIs, filtros, cartões e tabela) + **modal criar despesa**, **modal editar despesa** e **mini-modal de categoria rápida**, incluindo strings em JS (Alpine) e os rótulos dos métodos de pagamento/tipos de conta (match PHP). Dados (descrição, nomes de categoria/conta/produto, valores) não traduzidos.
- **Listagens — lote 10 (2026-12-22):** `users/index.blade.php` → `lang/{pt,en}/users.php` (secção `index`). View com dois modos (`$isEmployeesView`: utilizadores vs funcionários) — títulos/descrições/badges por modo via ternário. Toolbar, KPIs (compacto + 6 cartões), filtros (pesquisa / função / estado), cartões e tabela, modal de confirmação de eliminação. Accessors do modelo (`role_display`, `employee_label`, `status_display`, `last_login_formatted`, `formatted_monthly_salary`) e dados não traduzidos.
- **Listagens — lote 11 (2026-12-22):** `branches/index.blade.php` → `lang/{pt,en}/branches.php` (secção `index`). Toolbar, comutador grelha/tabela, cartões e tabela de filiais, alternância de filial ativa, badges (Matriz/Sede), estados vazios. Dois textos de `confirm()` distintos (grelha elimina/desativa vs tabela elimina). Dados (nome, código, endereço, telefone) não traduzidos.
- **Listagens — lote 12 (2026-12-22):** `cash-shifts/index.blade.php` → `lang/{pt,en}/cash_shifts.php`. Cabeçalho, toggle de métricas (Alpine `x-text` ternário), comutador grelha/tabela, filtros (datas, operador, estado do turno), 4 stat-cards + barra de métricas colapsada, cartões e tabela de turnos (abertura/fecho/fundo/saldo/contagem/diferença), badges Aberto/Fechado, "Certo (0,00 MT)"/"Em curso...", cabeçalhos de tabela, estados vazios (grelha vs tabela, descrições distintas). `trans_choice` para "venda(s)". Fallbacks Operador/Loja Principal traduzidos; `number_format`, datas e `$s->difference` mantidos como dados.
- **Listagens — lote 13 (2026-12-22):** `stock_movements/index.blade.php` → `lang/{pt,en}/stock_movements.php` (66 regras). Cabeçalho, toggle de métricas (`:title` + `x-text`), comutador grelha/tabela, botões Inventário/Stock Baixo/Novo Ajuste, 4 stat-cards + barra colapsada, filtros (pesquisa, tipo, datas), cartões e tabela de movimentos, badges de tipo (Entrada/Saída/Ajuste via ternário partilhado grelha+tabela), cabeçalhos, estados vazios (grelha vs tabela) e o **modal Novo Ajuste** (campos + opções). Opções de filtro (plural) vs opções do modal (singular) com chaves distintas. Fallbacks Artigo Desconhecido/Sistema/motivo traduzidos; `number_format`, datas Carbon, `un` e dados do produto mantidos.
- **Listagens — lote 14 (2026-12-22):** `stock_reviews/index.blade.php` → `lang/{pt,en}/stock_reviews.php` (23 regras). Cabeçalho, 2 stat-cards, separadores de estado (array `pending/resolved/all`), tabela de revisões (cabeçalhos, badges Pendente/Regularizada, prefixo "Venda #" + "(eliminada)", "vendido como", lotes em falta), formulário de regularização (placeholder + botão) e aviso de permissão. Resoluções (`$resolutions`), razões e nomes mantidos como dados.
- **Listagens — lote 15 (2026-12-22):** `notifications/index.blade.php` → `lang/{pt,en}/notifications.php` (33 regras). Cabeçalho + botões (marcar todas/limpar), banner de lotes a expirar, separadores (Notificações do Usuário / Alertas de Validade) + contador não lidas, lista de notificações (Ver Detalhes, estado vazio), tabela de validade (cabeçalhos, badges Expirado/Expira em + `dia(s)`, fallbacks N/A/N/D/Geral, estado vazio) e **4 strings JS** (toasts + confirm) via `{{ __() }}` em literais JS sem apóstrofos. `$n->title`/`$n->message`/datas/`number_format` mantidos.
- **Listagens — lote 16 (2026-12-22):** `branch-product-inquiries/index.blade.php` → `lang/{pt,en}/branch_product_inquiries.php` (55 regras). Cabeçalho, 3 stat-cards, **formulário Nova Consulta** (labels/opções/placeholders), filtros (Pendentes/Respondidas/Canceladas), tabela (cabeçalhos, badges, `N/D`, bloco de resposta "Resposta de …"), **aria-labels/title traduzidos** (acessibilidade), `confirm()` de cancelamento e estados vazios ramificados por filtro. `$inquiry->product_name`/nomes/datas mantidos como dados.
- **Listagens — lote 17 (2026-12-22):** `finances/index.blade.php` (691 linhas) → `lang/{pt,en}/finances.php` (113 regras). Cabeçalho + navegação, secção KPI colapsável (barra compacta + 5 cartões), **grelha de contas com CRUD** (tipos via `match()`, badges, `confirm()` de remoção com nome interpolado via prefixo+sufixo), **tabela do livro-razão** (filtros, cabeçalhos, badges fluxo/revertida, fallbacks) e **3 modais** (Nova/Editar Conta, Ajuste de Saldo, Novo Lançamento) incluindo ternários `x-text` do Alpine. `number_format`, datas e `$manualTransactionTypes['label']` mantidos como dados.
- **Listagens — lote 18 (2026-12-22):** `restaurant/tables/index.blade.php` → `lang/{pt,en}/restaurant_tables.php` (60 regras). Cabeçalho + botões (KDS/Nova Mesa), secção de métricas colapsável (barra + 4 KPI), toolbar de filtros por estado, grelha de mesas (badges de estado via array `$cardThemes['label']`, painel de pedido ativo, `confirm()` libertar/apagar, select de estado) e **modal Adicionar Mesa**. `status_text`/`status_badge`/nomes/datas mantidos como dados; tokens `:reserved`/`:cleaning` no KPI.
- **Listagens — lote 19 (2026-12-22):** `restaurant/kitchen/index.blade.php` → `lang/{pt,en}/restaurant_kitchen.php` (35 regras). Cabeçalho + badge AO VIVO + toggle auto-refresh (`x-text`), métricas colapsáveis (barra + 4 KPI), toolbar de filtros, grelha de comandas (fallbacks Consumo Local/Atendente, lista de itens, botões de transição de estado Iniciar/Pronto/Entregue) e estado vazio. `status_text`/`status_badge`/`elapsed_time`/nomes/itens mantidos como dados.
- **UI de modelos — lote 26 (2026-12-22):** `documents/templates/index.blade.php` (401 linhas, `@extends layouts.app`) → `lang/{pt,en}/document_templates.php` (72 regras). **Segue a locale da UI** (não é PDF). Barra de topo, 2 separadores (Modelos Dinâmicos / Identidade & Bancos), 6 cartões de modelo (cotação, fatura a prazo, fatura-recibo, folha salarial, contrato, guia de remessa) com badges de série/categoria, descrições e botões, e o formulário de definições (identidade, enquadramento IVA com 3 opções de regime, coordenadas bancárias + carteiras com placeholders, prazos/termos, botão gravar). Nomes de banco/carteira por omissão (`Millennium BIM`, `BCI`, `M-Pesa (Vodacom)`, `E-Mola (Movitel)`) mantidos como dados. **Conclui a pasta `documents/templates/`.**
- **Templates PDF — lote 25 (2026-12-22):** `documents/templates/physical-receipt-book.blade.php` (359 linhas) → `lang/{pt,en}/receipt_book.php` (25 regras). Livro de recibos físico (template estático de preenchimento manual; `$tenant`/`$contract` passados mas o template não os usa — conteúdo de amostra fixo). Língua do tenant via bloco setLocale. Traduzido o *chrome*: título, h1, subtítulo, 6 rótulos do cabeçalho, instruções (2 linhas), 7 cabeçalhos da tabela, rótulos `POR EXTENSO:` (×12) e `Renda mês` (×12), nº de página e rodapé (2 linhas). **Mantidos como dados de amostra fixos:** nomes/moradas de exemplo, montantes (`MT 5.000,00`, `5.000,00`, `CINCO MIL METICAIS`), nomes de meses e datas — são placeholders que o utilizador preenche à mão. **Conclui os 5 templates PDF de impressão.** Resta a UI de gestão `documents/templates/index.blade.php` (locale da UI, trata-se como listagem).
- **Templates PDF — lote 24 (2026-12-22):** `documents/templates/quotation_pdf.blade.php` (387 linhas) → `lang/{pt,en}/quotation_pdf.php` (45 regras). Cotação/Proposta A4 (DomPDF), `$tenant` no compact, bloco setLocale no topo. Estrutura análoga à fatura: emissor, meta (data/válida até/estado/elaborado por), caixa do destinatário, condições comerciais (regime isento/normal, validade em dias corridos, prazo de entrega, moeda), tabela de itens, coordenadas de liquidação, totais (subtotal/descontos/IVA/total proposta), menção legal, termos, assinaturas e rodapé. `$quotation->status`/`MT`/`number_format`/datas mantidos como dados.
- **Templates PDF — lote 23 (2026-12-22):** `documents/templates/invoice_pdf.blade.php` (394 linhas) → `lang/{pt,en}/invoice_pdf.php` (49 regras). Fatura/Factura-Recibo A4 (DomPDF). Língua do tenant via bloco `@php app()->setLocale(tenant_document_locale($tenant)); @endphp` no topo (tem blocos `@php…@endphp`). Bloco do emissor, meta do documento, caixa do cliente, enquadramento fiscal (regimes isento/simplificado/geral, estado liquidado/aguardando), cabeçalhos da tabela de itens, coordenadas bancárias/carteiras, totais (subtotal/descontos/IVA/total a pagar), menções legais, assinaturas e rodapé. Accessors `official_invoice_title`/`customer_display_name`, `MT`/`number_format`/datas e `ucfirst($sale->payment_method)` mantidos como dados.
- **Templates PDF — lote 22 (2026-12-22):** `documents/templates/cash_shift_a4.blade.php` → `lang/{pt,en}/cash_shift_pdf.php` (relatório A4 de fecho de caixa, auto-impressão). Recebe só `$shift` → língua via `tenant_document_locale($shift->tenant)`. Cabeçalho/badge, dados do turno, resumo por método de pagamento (incl. M-Pesa/e-Mola mantidos), auditoria de numerário, estados CAIXA CERTO/QUEBRA/SOBRA (ternário), observações, assinaturas e rodapé. `MT`/`number_format`/datas mantidos. **Gotcha Blade (importante p/ próximos templates):** o passe de blocos `@php…@endphp` empareja `@php` com o PRIMEIRO `@endphp`; um `@php(...)` inline no topo de um ficheiro que TEM um bloco `@php…@endphp` é engolido até esse `@endphp` (o HTML fica dentro de `<?php`). Usar a forma de BLOCO (`@php\n app()->setLocale(...);\n@endphp`) para o setLocale quando o template contém blocos `@php…@endphp` (como este). Os recibos POS e o rent-contract não têm `@endphp`, por isso o inline funciona lá.
- **Templates PDF — lote 21 (2026-12-22):** `documents/templates/rent-contract-pdf.blade.php` → `lang/{pt,en}/rent_contract.php` (contrato de arrendamento comercial + acordo de reabilitação). **Segue a língua do tenant** (`@php(app()->setLocale(tenant_document_locale($tenant)))` no topo + `<html lang="{{ app()->getLocale() }}">`), não a da UI. Prosa jurídica com `<strong>` à volta de dados `$contract[...]` dividida em prefixo/sufixo por cláusula (clause1–4, mecanismo de dedução) mantendo os dados no blade; rótulos das partes, colunas da tabela de reabilitação, blocos de assinatura e testemunhas traduzidos. `MT`, `number_format(…,',','.')` e a data `d/m/Y` mantidos como dados. `index.blade.php` desta pasta é a **UI de gestão** (`@extends('layouts.app')`) e segue a locale da UI — tratado com as listagens, não aqui.
- **Listagens — lote 20 (2026-12-22):** `settings/index.blade.php` (901 linhas, última listagem de UI) → `lang/{pt,en}/settings.php` (162 regras). Barra de ação topo, barra de KPI compacta + cartões expandidos, navegação de 7 separadores e os próprios separadores: **1. Empresa & Marca** (logótipo, cor, sector, moeda), **2. Faturação & Fiscal** (NUIT, telefone, email, IVA, endereço), **3. POS & Comercial** (rodapé do talão, prefixos, formato, política de stock, 4 toggles + ajuda), **4. Acessos & RBAC** (cabeçalhos de coluna por função; valores do array `$roles` não renderizados mantidos), **5. Segurança** (cartões de modelos de documentos e auditoria), **6. Backups SQL** (botões, tabela, `confirm()` de eliminação, estados vazios, boas práticas), **7. Sincronização Cloud** (4 cartões de estado com ternários, banner zero-config, formulário de ligação com token mascarado, teste de ligação `x-text`, agendador e idempotência com `<strong>`/`<code>` divididos em chaves, string JS `js_test_error`). URL técnico (endpoint placeholder) e o slug do tenant mantidos como dados. **Conclui o passo 3 das listagens de UI.**
- Em falta (próximos lotes, ver doc 09 §4): listagens de UI feitas (lotes 1–20); **5 templates PDF de impressão feitos** (lotes 21–25: rent-contract, cash_shift_a4, invoice_pdf, quotation_pdf, physical-receipt-book); UI de gestão `documents/templates/index.blade.php` feita (lote 26, locale da UI) — **pasta `documents/templates/` concluída**; depois **relatórios** (~19 ficheiros); owner/* adiado (área do dono da plataforma); **fuso horário do tenant** na apresentação (o helper só trata o idioma; `config/app.php` ainda usa `UTC` — Moçambique é UTC+2).

### 4.5 POS offline robusto — PARTIALLY IMPLEMENTED · P2
- Fila em `localStorage`; sem Service Worker para o POS; sem aviso ao terminar sessão com vendas pendentes.
- C4 (ramo `feature/security-data-integrity`): vendas rejeitadas (ex.: preço desactualizado) recebem 422, ficam na fila marcadas "por rever" e só são reenviadas com revisão de utilizador com `override_price` e motivo; tentativas em `offline_sync_attempts`. Ver `docs/POS-PRECOS-E-DESCONTOS.md`.

### 4.6 Acessibilidade do POS — NEEDS IMPROVEMENT · P3
- `user-scalable=no`; pesquisa estreita em tablet.

### 4.7 Teste em mobile — NEEDS VALIDATION
- Não executado nesta auditoria.
