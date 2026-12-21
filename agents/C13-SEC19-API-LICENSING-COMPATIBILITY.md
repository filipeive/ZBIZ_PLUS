# C13 — SEC-19: compatibilidade de licenças e módulos na API

**Data:** 2026-12-20 · **Ramo:** `feature/security-data-integrity` · **Base:** `732e0e8`

**Âmbito:** auditoria específica, sem alterações de código. Nenhuma regra de licença foi mudada.

**Nota de 2026-12-21:** a publicação em produção do commit `63013b2` não alterou nem decidiu nada sobre SEC-19 — esta análise e a recomendação (opção B, §6) mantêm-se sem alteração, à espera de decisão do dono.

**Objectivo:** decidir se a API v1 deve exigir os mesmos módulos do plano e o mesmo estado de subscrição que a web, sem bloquear clientes legítimos nem a sincronização de dados já registados offline.

## 1. Conclusão
- **A API v1 não aplica a política de licenças.** Nenhuma rota autenticada passa por `CheckSubscriptionStatus`. Fora dívidas e pesquisa, nenhuma verifica o módulo do plano.
- **O que isso permite:** uma empresa suspensa, cancelada, pendente, com teste terminado ou com subscrição expirada continua a ler e a **escrever** pela API (vendas, produtos, stock, utilizadores), enquanto o token for válido (até 30 dias).
- **O login da API** (`POST api/v1/auth/login`) também não verifica o estado da empresa. A web recusa empresas pendentes.
- **Não há consumidores da API v1 no repositório:**
  - o desktop (Electron) e o mobile (WebView Android) carregam a interface web e usam sessão;
  - a sincronização offline usa `pos/sync-offline` (web) e `api/sync/ingest` (chave de licença), não a API v1.
- **Recomendação:** aplicar à API v1 a mesma política da web (opção B, §6). Não afecta nenhum cliente conhecido.
  - A sincronização offline é um assunto separado, que **não deve** ser bloqueado pela política da API (§5).

## 2. Clientes e autenticação

| Cliente | Como fala com o servidor | Autenticação | Usa a API v1? |
|---|---|---|---|
| Browser (web) | Rotas web | Sessão + CSRF | Não (usa `api/search`, `api/notifications`, `api/dashboard/*` do grupo **web**, que já têm `CheckSubscriptionStatus`) |
| Desktop (`desktop/main.js`, Electron) | `loadURL` da instância web (`ZBIZ_URL` ou `https://zbizplus.online`) | Sessão (igual ao browser) | Não |
| Mobile (`mobile/android`, WebView) | `webView.loadUrl(server_url)` | Sessão (igual ao browser) | Não |
| POS offline (browser/desktop/mobile) | Fila em `localStorage` → `POST pos/sync-offline` | Sessão + CSRF | Não |
| Instalação local offline (`zbiz:offline-setup`, `zbiz:sync-push`) | `POST api/sync/ingest`, `api/sync/verify-license`, `api/sync/backup-upload` | Chave de licença (`sync_token`) | Não |
| Integrações de terceiros | `api/v1/*` | Token Sanctum (`ApiTokenPolicy`: validade 30 dias, inactividade 30 dias) | **Sim; nenhuma conhecida** |

**Nota:** não se encontrou documentação de clientes externos da API v1 nem chamadas a `api/v1` em `resources/`, `desktop/` ou `mobile/`.

## 3. Matriz

**Legenda:**
- **Módulo exigido:** o que a rota web equivalente exige hoje (`feature:`).
- **Estado actual:** o que a API v1 aplica hoje. As permissões (`permission:`) já existem em todas as rotas desde `086f13d`.
- **Subscrição:** `CheckSubscriptionStatus`. Na web, empresas pendentes, suspensas e canceladas ficam bloqueadas; com teste, licença ou subscrição expirados fica só leitura (GET).

| Endpoint (api/v1) | Módulo exigido (web) | Cliente consumidor | Estado actual | Risco de bloqueio ao alinhar |
|---|---|---|---|---|
| `GET/POST/PUT/DELETE products*`, `products/{p}/adjust-stock`, `duplicate`, `bulk-toggle`, `low-stock/list`, `search/{term}` | `stock_basic` | nenhum conhecido | permissão; **sem módulo; sem subscrição** | Baixo |
| `categories*` (CRUD, toggle) | `stock_basic` | nenhum conhecido | permissão; **sem módulo; sem subscrição** | Baixo |
| `stock-movements*` | `stock_basic` | nenhum conhecido | permissão; **sem módulo; sem subscrição** | Baixo |
| `sales*` (CRUD, items, discount, payment-status, create-debt) | `sales` | nenhum conhecido | permissão; **sem módulo; sem subscrição** | Baixo. **Escrita** de vendas por uma empresa expirada ou suspensa é o caso mais grave |
| `orders*` | — (web sem módulo) | nenhum conhecido | permissão; **sem subscrição** | Baixo |
| `expenses*` | — (web sem módulo) | nenhum conhecido | permissão; **sem subscrição** | Baixo |
| `debts*`, `search/customers`, `search/employees` | `debts` | nenhum conhecido | permissão + módulo (`086f13d`); **sem subscrição** | Baixo |
| `search/products/{term}` | `stock_basic` | nenhum conhecido | permissão + módulo; **sem subscrição** | Baixo |
| `search/global/{term}` | por secção | nenhum conhecido | permissão por secção; **sem módulo; sem subscrição** | Baixo |
| `reports/sales/daily`, `monthly`, `by-product`, `inventory/current`, `inventory/low-stock` | — (web sem módulo) | nenhum conhecido | permissão; **sem subscrição** | Baixo |
| `reports/financial/profit-loss`, `cash-flow` | `reports_advanced` | nenhum conhecido | permissão; **sem módulo; sem subscrição** | Baixo (plano básico deixa de ver P&L pela API, como na web) |
| `dashboard/*` | — | nenhum conhecido | permissão; **sem subscrição** | Baixo |
| `users*` (CRUD, reset-password, revoke-tokens, toggle) | — (web sem módulo para o CRUD) | nenhum conhecido | permissão; **sem subscrição** | Baixo |
| `notifications*` | — | nenhum conhecido | dono (`086f13d`); **sem subscrição** | Nenhum (deve continuar disponível) |
| `auth/user`, `auth/logout`, `auth/tokens*`, `auth/change-password`, `auth/update-profile` | — | nenhum conhecido | autenticado; **sem subscrição** | Nenhum (devem continuar disponíveis, como `logout` na web) |
| `auth/login` | — | nenhum conhecido | só `is_active` do utilizador; **não verifica a empresa** | Baixo |
| `public/*` | — | nenhum conhecido | SEC-01/SEC-18 | Não se aplica |
| `api/sync/ingest`, `verify-license`, `backup-upload` | licença (`LicenseKey::isUsable`) | instalação local offline | licença revogada ou expirada → 403 `license_not_usable`; os registos ficam pendentes localmente | **Alto se mudado**. Não incluir na política da API v1 |
| `pos/sync-offline` (web) | `pos` + `CheckSubscriptionStatus` | POS offline em browser/desktop/mobile | com subscrição expirada: 403. A fila **é mantida** no dispositivo (`scripts.blade.php:932-983`), mas o utilizador **não é avisado** (só `console.warn`) | **Já bloqueia hoje.** Ver §5 |

## 4. Expiração e tolerância (comportamento actual)

| Situação | Web | API v1 | Sincronização offline |
|---|---|---|---|
| Empresa pendente | bloqueada (login recusado) | **aceite** | `pos/sync-offline` bloqueado; `ingest` depende da licença |
| Suspensa / cancelada / licença suspensa | bloqueada | **aceite** | bloqueada |
| Licença ou teste expirados | só leitura | **aceite (leitura e escrita)** | `pos/sync-offline` 403 (fila mantida); `ingest` 403 se a chave expirou |
| Subscrição expirada | só leitura | **aceite (leitura e escrita)** | `pos/sync-offline` 403 (fila mantida) |
| Período de tolerância | **não existe** no código (`grep grace` sem resultados) | — | — |
| Token Sanctum | — | 30 dias de validade, 30 de inactividade; revogável por `users/{u}/revoke-tokens` | — |

## 5. Dados registados offline
Vendas feitas offline antes da expiração devem poder entrar, mesmo depois de a subscrição expirar. São factos fiscais e de stock já ocorridos. Hoje:
- **Web (`pos/sync-offline`):** bloqueia, mas não perde. A venda fica no `localStorage` do dispositivo até à renovação.
  - **Risco:** se o browser for limpo, a venda perde-se;
  - o operador não sabe que tem vendas por enviar;
  - o stock e o caixa no servidor ficam desactualizados.
- **Instalação local (`api/sync/ingest`):** bloqueia e mantém os registos pendentes localmente (mensagem explícita).

**Recomendação, para decisão separada (não implementada):**
1. Aceitar em `pos/sync-offline` as vendas cujo `created_at` offline seja anterior à expiração.
   - Limitar a 7 dias depois dela, para impedir datas forjadas.
   - Só para empresas expiradas, nunca suspensas ou canceladas.
   - Registar a aceitação em auditoria.
2. No POS, tratar o 403 com um aviso visível ("Há N vendas por sincronizar; renove a subscrição") em vez de `console.warn`.
3. Para `ingest`, aplicar a mesma janela à data da venda, não à data do envio.

Estas mudanças tocam regras de licenciamento e fiscais. **Exigem autorização do dono.**

## 6. Opções

| Opção | O que muda | Prós | Contras |
|---|---|---|---|
| A — Manter | nada | sem risco de bloqueio | a API continua a contornar o licenciamento: escrita sem subscrição, módulos não contratados, empresas suspensas activas |
| **B — Paridade com a web (recomendada)** | Nas rotas autenticadas da API v1: (1) `CheckSubscriptionStatus`, com `auth/*` e `notifications*` excluídas; (2) `feature:stock_basic` em produtos, categorias e movimentos; `feature:sales` em vendas; `feature:reports_advanced` em `profit-loss`/`cash-flow`; (3) o login da API recusa empresas pendentes (a web já as recusa no login) e suspensas ou canceladas (a web bloqueia-as logo a seguir, no middleware); (4) a API passa a responder sempre em JSON nesses bloqueios: hoje o `blocked()` só devolve JSON com `Accept: application/json` e, sem esse cabeçalho, redirecciona para uma página web | a API deixa de ser um atalho; sem impacto em clientes conhecidos; reutiliza middleware testado | um eventual cliente externo desconhecido passa a receber 403 nos casos em que a web já bloqueia |
| C — Paridade + tolerância | B + período de tolerância (ex.: 7 dias só leitura antes do bloqueio total) | mais suave para clientes | regra comercial nova, que não existe na web; decisão de produto |

**Decisão técnica recomendada:** **B**, implementada como P1-14, antes do lançamento comercial limitado e não necessariamente antes do piloto.
- **Implementação:**
  - um commit;
  - testes de paridade que comparem cada rota v1 com a rota web equivalente (como `SELF_SERVICE_ROUTES` em `C13ApiAuthorizationTest`);
  - testes de estado (pendente, suspensa, expirada só leitura).
- **Sem efeito na sincronização offline**, que segue o §5 por decisão separada.
- **Para o piloto controlado:**
  - os clientes do piloto não usam a API v1 (só web, desktop e mobile, que são web);
  - as empresas do piloto estão activas;
  - o risco residual é aceitável **se** os tokens de empresas que forem suspensas forem revogados à mão (`POST api/v1/users/{u}/revoke-tokens` ou pelo painel).

**Aguarda aprovação:** opção B (P1-14) e as regras do §5 (sincronização depois da expiração).
