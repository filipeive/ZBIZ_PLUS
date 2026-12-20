# C13 — Auditoria de arquitectura

Data: 2026-12-20. Base: HEAD `97ab995` (branch `feature/security-data-integrity`). Método: leitura do código, contagem de ficheiros e linhas, cruzamento das rotas (`route:list --json`, 417 rotas) com os métodos públicos dos controladores, e testes de mutação.

## Actualização de estado — remediação local pós-C13 (2026-12-20)

Esta secção foi acrescentada depois da auditoria. **O texto original abaixo mantém-se como registo da descoberta e da evidência.**

**Base local:** ramo `feature/security-data-integrity`, commits `fc61a91`…`c324384` (sem push, sem deploy).

**Detalhe técnico** (correcção, testes, mutações, riscos residuais): `docs/C13-P0-SECURITY-FIXES.md`.

**Reavaliação:** `agents/C13-SECURITY-REASSESSMENT.md`.

**Estados usados nesta actualização:**
- **OPEN:** por corrigir.
- **FIXED LOCALLY:** corrigido no código local; a validação está incompleta.
- **VERIFIED LOCALLY:** corrigido localmente, com testes que reproduzem o cenário original, que falham contra o código anterior e passam em SQLite e MariaDB.
- **VERIFIED IN PRODUCTION:** não usado; nada foi publicado.
- **ACCEPTED RISK:** risco aceite.
- **NOT VERIFIED:** não foi possível verificar.

O estado no servidor publicado (`c28ad5b` + alterações do dono) **não mudou**. Nenhuma correcção foi publicada, por isso todos os achados abaixo continuam abertos no servidor.

### Estado dos achados de arquitectura
- **ARC-04:** VERIFIED LOCALLY nas rotas identificadas (`086f13d`). A paridade de módulos e subscrição na API continua OPEN (SEC-19).
- **ARC-01 a ARC-03 e ARC-05 a ARC-08:** OPEN, sem alteração.

### Novos componentes
| Componente | Commit | Função |
|---|---|---|
| `app/Support/Phone/MozambiquePhone` | `e054b35` | Normalização dos números moçambicanos |
| `app/Http/Controllers/Api/V1/Concerns/BoundedPagination` | `086f13d` | Limite de `per_page` |
| `app/Support/PublicApi/PublicTenant` + `app/Http/Resources/PublicApi/*` | `c324384` | Primeiros API Resources do projecto, só para os endpoints públicos |

---

## 1. Visão geral

| Camada | Quantidade | Observação |
|---|---|---|
| Controladores | 75 | 5 com mais de 800 linhas |
| Serviços (`app/Services`) | 30 | lógica de domínio parcialmente extraída |
| Acções (`app/Actions`) | 6 | POS, pagamentos de dívida, transferências |
| Policies | 3 | autorização feita sobretudo por middleware nas rotas |
| Middleware | 18 | tenant, permissões, funcionalidades do plano, licença, cabeçalhos |
| Jobs | 2 | ambos vazios e nunca despachados |
| Repositórios | 0 | Eloquent usado directamente nos controladores |
| Modelos com `BelongsToTenant` | 28 | multi-tenancy em base de dados partilhada |
| Rotas | 417 | web, API v1, sincronização e consola do dono |

Arquitectura: monólito Laravel 12 com Blade, Alpine e Tailwind, multi-tenant numa base de dados partilhada (coluna `tenant_id` mais o global scope `TenantScope`), API v1 com Sanctum para os clientes desktop e mobile, e sincronização offline (`SyncIngestController`).

## 2. Achados

### ARC-01 — Controladores grandes com lógica de domínio e de apresentação misturadas
- **Severidade:** Medium.
- **Evidência:** `ReportController` 1522 linhas, `DebtController` 967, `SaleController` 943, `OrderController` 903, `SyncIngestController` 834. Os relatórios fazem consultas, agregação em PHP e montagem das vistas no mesmo método (por exemplo, `ReportController@salesReport` faz `->get()` com itens e agrega em memória).
- **Impacto:** alterações arriscadas, testes difíceis e o problema de memória medido em PERF-01.
- **Causa:** crescimento incremental sem uma camada de consultas ou relatórios.
- **Recomendação:** extrair os relatórios para classes de consulta com agregação em SQL, começando pelos relatórios de vendas. Sem refactor geral.
- **Teste necessário:** testes de caracterização dos totais dos relatórios antes da extracção.
- **Estado:** aberto.

### ARC-02 — Registo de pagamentos de dívida duplicado em 5 sítios
- **Severidade:** Medium.
- **Evidência:** `DebtPayment::create` aparece em:
  - `SaleController.php:784` (`createDebtFromCreditSale`)
  - `Api/V1/SaleController.php:267`
  - `DebtController.php:557` (`markAsPaid`, sem rota)
  - `Actions/CreateSaleFromPosAction.php:318`
  - `Actions/RegisterDebtPaymentAction.php:79`
  
  Só a `RegisterDebtPaymentAction` usa chave de idempotência e bloqueio de linha.
- **Impacto:** regras financeiras divergentes (movimento de conta, estado da dívida, idempotência) conforme o caminho.
- **Recomendação:** todos os caminhos passam a usar `RegisterDebtPaymentAction`; remover `markAsPaid` (ver ARC-03).
- **Teste necessário:** o mesmo pagamento pelos três caminhos activos produz os mesmos registos de dívida, pagamento e transacção financeira.
- **Estado:** aberto.

### ARC-03 — Código sem rota e vistas que referem rotas inexistentes
- **Severidade:** Low.
- **Evidência:**
  - 27 métodos públicos de controladores não têm rota, por exemplo `BranchProductInquiryController` inteiro (a vista usa rotas que não existem), `SaleController@report` e `DebtController@markAsPaid`.
  - A vista do modal de dívidas refere `route('debts.mark-as-paid')`, que não existe. Renderizada, dá erro de rota.
  - `app/Jobs`: dois jobs vazios.
  - Existem as pastas `Controllers/Api` e `Controllers/API` em simultâneo, o que é frágil em sistemas de ficheiros sensíveis a maiúsculas.
- **Impacto:** confusão na manutenção; funcionalidades aparentes que não existem (ver FUN).
- **Recomendação:** inventário e remoção ou ligação explícita; unificar `Api`/`API`.
- **Teste necessário:** um teste que renderiza cada vista principal (smoke) e um teste que falha se um `route('...')` numa vista não existir.
- **Estado:** aberto.

### ARC-04 — Autorização concentrada nas rotas web e ausente na API
- **Severidade:** High (é a causa de SEC-04).
- **Evidência:**
  - Na web, os grupos de rotas usam `permissions:` e `feature:`.
  - Na API v1, 24 rotas autenticadas não têm nenhum dos dois.
  - Há apenas 3 Policies.
- **Recomendação:** um ponto de autorização reutilizado pela web e pela API (Policies ou o mesmo middleware), com um teste de paridade gerado a partir da tabela de rotas.
- **Teste necessário:** ver SEC-04.
- **Estado:** aberto.
- **Actualização (2026-12-20):** VERIFIED LOCALLY para as 24 rotas (`086f13d`): o teste de paridade gerado pela tabela de rotas falha em qualquer rota `api/v1` autenticada sem `permission:` não justificada. Os módulos do plano no resto da API continuam OPEN (SEC-19). Servidor: **OPEN** (correcção não publicada).

### ARC-05 — `TenantScope` não filtra em consola nem em filas
- **Severidade:** Medium.
- **Evidência:** a ordem de decisão em `app/Scopes/TenantScope.php` é:
  1. bypass;
  2. tenant definido → filtra;
  3. super admin → não filtra;
  4. pedido HTTP sem tenant → `1=0` (fail-closed);
  5. **consola e filas → sem filtro.**
  
  Hoje não há jobs reais, e os comandos (`zbiz:sync-push`, backups) iteram tenants explicitamente.
- **Impacto:** o primeiro job ou comando novo que consulte modelos sem definir o tenant lê dados de todos os tenants.
- **Recomendação:** um contexto de tenant obrigatório em jobs (middleware de job que define e limpa o tenant) e um teste que falha se um job consultar sem contexto.
- **Teste necessário:** um job de teste sem contexto lança excepção ou não lê nada.
- **Estado:** aberto (risco latente).

### ARC-06 — Tabelas filhas sem `tenant_id`
- **Severidade:** Low.
- **Evidência:** `debt_payments` e `salary_payments` não têm `tenant_id`; o isolamento depende do registo pai. SEC-10 mostra o efeito: a consulta de salários carrega todos os tenants.
- **Recomendação:** acrescentar `tenant_id` com preenchimento retroactivo (em migração própria, com plano de deploy) ou consultar sempre pelo pai.
- **Estado:** aberto.

### ARC-07 — Lógica de domínio dentro dos modelos e acoplamento a sessão/pedido
- **Severidade:** Informational.
- **Evidência:**
  - `Sale::generateNextInvoiceNumber` bloqueia a linha do tenant (correcto) mas vive no modelo.
  - Vários serviços lêem `auth()` e `session()` directamente, o que dificulta a reutilização em jobs e comandos.
- **Recomendação:** passar o contexto (tenant, utilizador, filial) explicitamente aos serviços novos.

### ARC-08 — Sincronização offline: desenho sólido com um ponto fraco
- **Severidade:** Medium (o ponto fraco).
- **Evidência:**
  - **Positivo:** idempotência por `(tenant_id, offline_id)` com índice único; `pending_stock_review` (C12-B) com bloqueios; testes de concorrência opt-in passam 3/3.
  - **Fraco:** `SyncIngestController.php:454` aceita o `invoice_number` enviado pelo cliente, e não há índice único `(tenant_id, invoice_number)`.
- **Impacto:** séries de facturas com números duplicados (ver FUN-02 e DB-03).
- **Recomendação:** número atribuído pelo servidor, ou validado contra a série; índice único depois de limpar duplicados.
- **Estado:** aberto.

## 3. Avaliação por área

| Área | Avaliação | Notas |
|---|---|---|
| Multi-tenancy | **Bom**, com riscos latentes | fail-closed em HTTP; mutação M1 detectada; ARC-05 e ARC-06 em aberto |
| Autorização | **Fraco na API** | ARC-04 / SEC-04 |
| Domínio de vendas e POS | Razoável | Acções para o POS; duplicação em pagamentos (ARC-02) |
| Stock | Bom | bloqueios, `pending_stock_review`, FEFO; sem inventário físico |
| Finanças | Razoável | transacções por conta; vários caminhos de escrita |
| Relatórios | **Fraco** | agregação em memória (PERF-01) |
| Integrações | Parcial | M-Pesa C2B por webhook robusto, mas o início do pagamento não é chamado; e-Mola manual; SMS operacional |
| Sincronização | Bom | idempotente; ARC-08 |
| Licenciamento e planos | Bom | middleware `feature:` na web; ausente na API |
| Jobs e filas | Inexistente | tudo síncrono; nenhum trabalho pesado em fila |
| Configuração | Razoável | `.env.example` com `LOG_LEVEL=debug`; log sem rotação |
| Deploy | Bom | `release_guard.py` com staging, sonda e rollback |
| Front-end | Razoável | Blade + Alpine; 10 vistas com classes Bootstrap que não existem no CSS (UX-03) |
| Testes | Bom em segurança, fraco noutras áreas | ver C13-TEST-COVERAGE-AUDIT |

## 4. Conclusão
A arquitectura é adequada para o tamanho actual (monólito, base partilhada). Os riscos estruturais que bloqueiam a produção são:
- a autorização ausente na API (ARC-04);
- os relatórios em memória (ARC-01 / PERF-01);
- as escritas financeiras duplicadas (ARC-02).

Nenhum exige reescrita; todos se resolvem com alterações localizadas e testadas.
