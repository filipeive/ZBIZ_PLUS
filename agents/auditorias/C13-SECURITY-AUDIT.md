# C13 — Auditoria de segurança (independente)

Data: 2026-12-20. Método: leitura do código no HEAD (`97ab995`), listagem das rotas (`route:list`, 417 rotas), testes-sonda descartáveis em SQLite em memória (fora do repositório), testes de mutação e cabeçalhos públicos do servidor (só GET, sem autenticação).

**Não foi explorado nada no servidor.** Quando um achado se aplica ao servidor, isso foi deduzido de dois factos: o ficheiro é idêntico entre `c28ad5b` (publicado) e o HEAD, e o endpoint está activo.

Severidades: Critical / High / Medium / Low / Informational.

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

O estado no servidor publicado (`c28ad5b` + alterações do dono) **não mudou nesta data (2026-12-20)**. Nenhuma correcção tinha sido publicada; todos os achados abaixo continuavam abertos no servidor. **Isto deixou de ser verdade em 2026-12-21: ver a actualização seguinte.**

## Actualização — publicação em produção (2026-12-21)

O commit `63013b2` (código funcional de `732e0e8`) foi publicado em produção nesta data, com autorização explícita do dono, em duas etapas (backup validado primeiro, publicação depois). Detalhe completo: `agents/FINAL-PILOT-READINESS.md` §16 e `agents/ROADMAP-PRODUCTION.md` (P0-8).

**O que mudou no servidor:**
- Os 46 ficheiros da correcção SEC-01 a SEC-04, SEC-09, SEC-14 a SEC-18 (e FUN-06, FUN-08 a FUN-10) estão publicados.
- A migração `2026_12_23_100000_create_stock_reviews_table` foi aplicada (71 migrações, 0 pendentes).
- `welcome.blade.php` e `AdminController.php` (ficheiros do dono) não foram tocados; `composer.lock` igual, `vendor/` não tocado.
- Sem rollback: 34 de 34 verificações pós-publicação passaram.

**Distinção entre "código publicado" e "validado em produção":** publicar o ficheiro corrigido não é o mesmo que ter exercido esse cenário contra o servidor real. Por achado:

| ID | Validado em produção nesta publicação? | Como |
|---|---|---|
| SEC-01 | **Sim** | Pedido real (fora do mecanismo de validação interno) a `business/info` por slug devolveu só os 4 campos públicos; produto público sem custo/stock/`tenant_id`; cabeçalho `X-RateLimit-Limit: 30` presente. **Não** foi exercido até ao 429.º pedido, para não afectar utilizadores reais |
| SEC-18 | **Sim** | Pedido HTTP real e externo (sem sessão) com `X-Tenant-ID: 1` devolveu 404, idêntico ao de uma empresa inexistente |
| SEC-04 | **Sim, nas rotas exercidas** | Admin e caixa receberam 200/403 de acordo com a permissão em `dashboard/metrics`, `products`, `sales`, `reports/sales/daily`, `users`; `per_page` limitado a 100. Não foram exercidas as 24 rotas uma a uma |
| SEC-02, SEC-09 | Não, por desenho | Validar exigiria accionar a recuperação por SMS; evitado para não enviar SMS reais |
| SEC-03 | Não | Não foi feito nenhum pedido que gerasse um toast com HTML em produção |
| SEC-14 | Não (P0-11 continua pendente) | A validação em browser real (Chrome) só foi feita localmente; não houve validação visual em produção |
| SEC-15, SEC-16 | Não | Sem teste específico contra produção |

**Método da validação:** um processo PHP de uso único no servidor, dentro de uma transacção de base de dados desfeita no fim (`ROLLBACK`), com duas empresas e produtos temporários; confirmou-se que todas as tabelas são InnoDB antes de confiar no rollback. E-mail, notificações e pedidos HTTP externos foram substituídos por *fakes* (0 registados). A validação do CSRF foi feita à parte, pelo formulário de login real, não pelo processo interno. Depois do `ROLLBACK`, as contagens de todas as 59 tabelas ficaram iguais às de antes.

**Efeitos colaterais não destrutivos:** duas linhas `ERROR` de "stock insuficiente" no log de produção (respostas 422 normais, geradas pelos próprios testes); IDs de auto-incremento consumidos pela transacção desfeita (os dados foram desfeitos, os contadores não retrocedem).

**Backups:** dois, ambos com `gzip -t`, `Dump completed`, 59/59 tabelas e sha256 conferido no manifesto: um antes da autorização de publicação (com um ensaio completo de reposição, ver `agents/FINAL-PILOT-READINESS.md` §7) e outro automático imediatamente antes do envio dos ficheiros. Os dois permaneciam íntegros depois da publicação.

**O que continua sem alteração:** SEC-05 a SEC-08, SEC-10 a SEC-12, SEC-19 e SEC-20 não tiveram nenhum código alterado nesta publicação; continuam OPEN, local e no servidor.

### Estado dos achados de segurança
| ID | Estado local | Commit | Evidência | Servidor |
|---|---|---|---|---|
| SEC-01 | VERIFIED LOCALLY | `c324384` | `C13PublicApiExposureTest` (19) | **Publicado (`63013b2`, 2026-12-21); VERIFIED IN PRODUCTION** (campos públicos, limite por IP) |
| SEC-02 | VERIFIED LOCALLY | `e054b35` | `C13PasswordResetOtpTest` (22) | Publicado (`63013b2`); não validado em produção (evita SMS reais) |
| SEC-03 | VERIFIED LOCALLY (CSP OPEN) | `4ffdc39` | `C13ToastXssTest` (12) | Publicado (`63013b2`); não validado em produção |
| SEC-04 | VERIFIED LOCALLY (24 rotas) | `086f13d` | `C13ApiAuthorizationTest` (37) | **Publicado (`63013b2`); VERIFIED IN PRODUCTION nas rotas exercidas** (dashboard, products, sales, reports, users) |
| SEC-05 a SEC-08, SEC-10 a SEC-12 | OPEN | — | — | OPEN (sem alteração nesta publicação) |
| SEC-09 | VERIFIED LOCALLY | `e054b35` | `C13PasswordResetOtpTest` | Publicado (`63013b2`); não validado em produção (evita SMS reais) |

### Achados novos durante a remediação
| ID | Severidade | Descrição | Estado local | Servidor |
|---|---|---|---|---|
| SEC-14 | High | XSS armazenado: nomes de produtos lidos de `data-name`/`@json` e escritos em `innerHTML` nos carrinhos de venda, encomenda e dívida (`orders/create:258`, `orders/edit:192`, `debts/create:370`, `sales/partials/create-scripts:576,832`) | FIXED LOCALLY (`ecec98f`): `escapeHtml()` + guarda estática. **Actualização (fecho, 2026-12-20): VERIFIED LOCALLY em Chrome real** (4 páginas; controlo negativo detectado; `docs/C13-P0-SECURITY-FIXES.md` §8) | Publicado (`63013b2`, 2026-12-21); **validação em browser real no servidor (P0-11) ainda NOT VERIFIED** |
| SEC-15 | Medium | Pesquisa web: `SearchController::userCan()`/`userCanAny()` devolviam sempre `true`; qualquer utilizador via vendas, dívidas, utilizadores e categorias do tenant | VERIFIED LOCALLY (`38e3233`, `43f3d9c`) | Publicado (`63013b2`); não validado em produção |
| SEC-16 | Low | IDOR: `PATCH /api/v1/notifications/{id}/read` não verificava o dono (`Notification` não tem âmbito de tenant) | VERIFIED LOCALLY (`086f13d`) | Publicado (`63013b2`); não validado em produção |
| SEC-17 | Medium (operacional) | A suite herdava a chave real do httpSMS do `.env` local (o `phpunit.xml` não a anulava); testes podiam enviar SMS reais | FIXED LOCALLY (`fc61a91`); envios passados NOT VERIFIED; rotação da chave OPEN (decisão do dono) | n/a |
| SEC-18 | Low | API pública: `X-Tenant-ID` sequencial permite listar nome, slug, tipo e moeda das empresas activas | OPEN (decisão: só slug/subdomínio ou adesão a montra pública). **Actualização (fecho, 2026-12-20): VERIFIED LOCALLY (`732e0e8`)**: só slug, subdomínio ou utilizador | **Publicado (`63013b2`, 2026-12-21); VERIFIED IN PRODUCTION**: pedido externo com `X-Tenant-ID: 1` devolveu 404 |
| SEC-19 | Medium | API v1: os grupos de produtos, categorias, movimentos, vendas, relatórios e utilizadores não verificam o módulo do plano, e a API não tem `CheckSubscriptionStatus` | OPEN (decisão: muda regras de licença dos clientes API). **Actualização (fecho, 2026-12-20):** auditoria de compatibilidade feita; recomendada a opção B (paridade com a web), a aguardar aprovação (`agents/C13-SEC19-API-LICENSING-COMPATIBILITY.md`) | OPEN; sem alteração nesta publicação; decisão do dono por tomar |
| SEC-20 | Low | Recuperação por e-mail: o broker do Laravel revela se o e-mail existe (já com limite por IP) | OPEN | OPEN; sem alteração |

**Defeitos funcionais corrigidos pelo caminho** (ver C13-FUNCTIONAL-AUDIT, FUN-08 a FUN-10):
- `GET /api/v1/debts` e `/orders` davam 500 com dados;
- marcar uma notificação como lida não gravava nada;
- `/search` dava 500 em MySQL/MariaDB.

---

## Resumo

| ID | Severidade | Título | Estado original (C13) | Estado actual (2026-12-20, actualizado 2026-12-21) |
|---|---|---|---|---|
| SEC-01 | **High** | API pública devolve dados de qualquer tenant (contactos; preço de custo, stock e fornecedor de produtos) sem autenticação | Aberto, confirmado por teste; presente no servidor | VERIFIED LOCALLY (`c324384`); **publicado e VERIFIED IN PRODUCTION (`63013b2`, 2026-12-21)** |
| SEC-02 | **High** | OTP de reposição de palavra-passe sem limite de tentativas (tomada de conta) | Aberto, confirmado por teste | VERIFIED LOCALLY (`e054b35`); publicado (`63013b2`), não validado em produção |
| SEC-03 | **High** | XSS armazenado: mensagens flash mostradas com `x-html`, nomes controlados pelo tenant, sem CSP | Aberto, confirmado por teste | VERIFIED LOCALLY (`4ffdc39`); CSP OPEN; publicado (`63013b2`), não validado em produção |
| SEC-04 | **High** | API v1: 24 rotas autenticadas sem permissões nem módulo do plano; caixa lê todas as despesas | Aberto, confirmado por teste | VERIFIED LOCALLY nas 24 rotas (`086f13d`); módulos do plano no resto da API OPEN (SEC-19); **publicado e VERIFIED IN PRODUCTION nas rotas exercidas (`63013b2`, 2026-12-21)** |
| SEC-05 | **High** | Dependências desactualizadas: 157 avisos (3 críticos, 37 altos); Laravel 12.20.0 | Aberto | OPEN |
| SEC-06 | Medium | Webhooks sem autenticação nem limite gravam o corpo inteiro num log sem rotação | Aberto | OPEN |
| SEC-07 | Medium | `/demo-login` público sem guarda de ambiente; ignora `is_active` | Aberto (mitigado em parte pelo fail-closed) | OPEN |
| SEC-08 | Medium | Uploads: SVG em logótipos; recibos de despesas e de salários no disco público | Aberto | OPEN |
| SEC-09 | Medium | Enumeração de utilizadores e abuso de SMS na recuperação por telemóvel | Aberto | VERIFIED LOCALLY (`e054b35`); publicado (`63013b2`), não validado em produção |
| SEC-10 | Low | Pagamentos de salário de todos os tenants carregados em memória | Aberto | OPEN |
| SEC-11 | Low | `orderBy` com coluna vinda do pedido: erro 500 com coluna inválida | Aberto | OPEN |
| SEC-12 | Low | Números de telefone completos nos logs de SMS | Aberto | OPEN |
| SEC-13 | Informational | Controlos verificados como correctos | — | — |

Nenhum achado Critical foi confirmado. Os três avisos "critical" das dependências foram analisados em SEC-05 e não parecem exploráveis neste código; não há prova de exploração.

---

### SEC-01 — API pública devolve dados de qualquer tenant

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`c324384`). Tenant resolvido pelo `IdentifyTenant`, só empresas `active`/`trial` são públicas, API Resources com lista fechada de campos, limite de 30/min por IP. 19 testes; 15 falham contra o código anterior. Enumeração por ID de dados públicos mínimos: OPEN, decisão (SEC-18). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** High.
- **Descrição:** três rotas `api/v1/public/*`, sem autenticação nem `throttle`, aceitam `X-Tenant-ID` ou `X-Tenant-Slug` de qualquer visitante:
  - `business/info` devolve nome, telefone, e-mail e morada do tenant;
  - `products/featured` serializa o modelo `Product` completo, incluindo `purchase_price` (custo), `stock_quantity`, `supplier_id`, `barcode` e `tenant_id`.
  
  Os IDs de tenant são sequenciais, por isso enumeráveis.
- **Evidência:**
  - Teste-sonda C13PublicApiProbeTest (anónimo, cabeçalho `X-Tenant-ID` de outro tenant):
    - `INFO 200 {"name":"Empresa A",…,"phone":"+258840000001","email":"dono@empresa-a.test","address":"Rua A"}`;
    - `FEATURED 200 … purchase_price="10.00" stock=50`.
  - No servidor, `GET /api/v1/public/business/info` sem cabeçalho devolve 404 com a mensagem do controlador: o endpoint está activo. Não foram pedidos dados reais.
- **Ficheiros e linhas:**
  - `app/Http/Controllers/Api/V1/BusinessController.php:15-40`
  - `app/Http/Controllers/Api/V1/ProductController.php:186-197`
  - `app/Http/Controllers/Api/V1/CategoryController.php:74-79`
  - `app/Http/Middleware/IdentifyTenant.php:77-82` (o tenant é resolvido a partir do cabeçalho para visitantes)
  - grupo público em `routes/api.php`
- **Impacto:** fuga entre tenants de dados comerciais confidenciais (custos e margens) e dos contactos de todos os clientes da plataforma.
- **Causa:** endpoints pensados para uma montra pública, sem lista explícita de campos nem um consentimento por tenant.
- **Recomendação:**
  1. **Contenção imediata:** remover ou desactivar as três rotas, que nenhuma vista usa, ou responder só para tenants com a montra activada.
  2. Devolver campos explícitos (nome, preço de venda, imagem), nunca o modelo inteiro.
  3. Aplicar `throttle`.
- **Teste necessário:** visitante anónimo com `X-Tenant-ID` de outro tenant recebe 404 ou nenhum campo de custo/stock/fornecedor; limite de pedidos aplicado.

### SEC-02 — OTP de reposição de palavra-passe sem limite de tentativas

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`e054b35`). Limites: 5 tentativas por código, 10 falhas/h por utilizador, 3 envios/15 min por número; `hash_equals`; limitadores por IP. 22 testes, incluindo o cenário de 40 tentativas; a mutação M6 passa a ser detectada. Servidor: **OPEN** (correcção não publicada).
- **Severidade:** High.
- **Descrição:** o fluxo por SMS gera um OTP de 6 dígitos válido 15 minutos. As rotas `POST /forgot-password` e `POST /forgot-password/verify-otp` não têm `throttle` e o controlador não conta tentativas falhadas. A comparação não é feita em tempo constante.
- **Evidência:** teste-sonda C13OtpProbeTest. Depois de **40 OTP errados** seguidos, o OTP correcto continua válido e a palavra-passe é reposta (`302 → /login`). Mutação M6 (remover a comparação do OTP): **os 698 testes continuam a passar**, ou seja, não há testes deste fluxo.
- **Ficheiros e linhas:**
  - `app/Http/Controllers/Auth/PasswordResetLinkController.php:83-104` (geração)
  - `PasswordResetLinkController.php:136-160` (verificação; comparação na linha 142)
  - `routes/auth.php` (grupo `guest`, sem `throttle` nestas rotas)
- **Impacto:** tomada de conta de qualquer utilizador cujo telemóvel seja conhecido, incluindo administradores de tenant. Com várias rondas de OTP a probabilidade acumulada cresce.
- **Causa:** fluxo próprio, fora do broker de passwords do Laravel, sem limitador.
- **Recomendação:**
  - limite por utilizador e por IP (por exemplo, 5 tentativas por OTP, depois invalidar);
  - `throttle` nas duas rotas;
  - `hash_equals`;
  - registo de auditoria;
  - invalidar o OTP depois de N falhas.
- **Teste necessário:** a 6.ª tentativa falhada invalida o OTP; o OTP correcto, depois do bloqueio, é recusado; uma mutação na comparação faz falhar um teste.
- **Nota positiva:** a reposição revoga os tokens da API (`API_TOKEN_AFTER_RESET 401`).

### SEC-03 — XSS armazenado através das mensagens flash

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`4ffdc39`). `x-text` e `@js` em todos os valores da sessão; guarda estática contra `x-html`. 12 testes; 9 falham contra a vista anterior. CSP: OPEN (P2-8). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** High.
- **Descrição:** `partials/toasts.blade.php` mostra `toast.message` com `x-html`, que interpreta HTML. Várias mensagens flash interpolam nomes que o utilizador controla. Não há `Content-Security-Policy`.
- **Evidência:** teste-sonda C13ToastXssProbeTest. Um administrador cria a filial `Loja <img src=x onerror=alert(document.domain)>`; ao alternar de filial, a página seguinte contém `addToast({… message: "Sessão alternada para a filial: 'Loja <img src=x onerror=alert(document.domain)>'"})`, inserido com `x-html`.
- **Ficheiros e linhas:**
  - `resources/views/partials/toasts.blade.php:39` (`x-html`) e `:59-81`
  - `app/Http/Controllers/BranchController.php:170`; outros exemplos em `SupplierController.php:80,113,124,162,167`, `FinanceController.php:221,261,283,358,368`, `CustomerController.php:93`, `RestaurantTableController.php:78`
  - `app/Http/Middleware/SecurityHeaders.php` (sem CSP)
- **Impacto:**
  - Na maioria dos casos é self-XSS.
  - No caso da filial (e nos semelhantes), um administrador de tenant planta o código e outro utilizador executa-o.
  - Isso inclui o **super admin em modo suporte**: um caminho de escalada de tenant para a consola da plataforma.
- **Causa:** `x-html` usado para mensagens que são texto simples.
- **Recomendação:** `x-text` no toast; escapar nomes nas mensagens; CSP com `script-src` sem `unsafe-inline` (a médio prazo, porque há muitos scripts inline).
- **Teste necessário:** uma mensagem com `<img onerror>` é mostrada como texto; resposta com cabeçalho CSP.

### SEC-04 — API v1 sem verificação de permissões nem de módulos do plano

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`086f13d`). As 24 rotas com permissão igual à web; `feature:debts` no grupo de dívidas; `per_page` ≤ 100; guarda de paridade pela tabela de rotas. 37 testes; 17 falham com as rotas anteriores. A mutação M7 sobrevivia por redundância (o `TenantScope` filtra na mesma), não por falta de isolamento; removendo as duas camadas, o teste falha. Os módulos do plano no resto da API e o `CheckSubscriptionStatus` continuam OPEN (SEC-19). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** High.
- **Descrição:** 24 das 85 rotas `api/v1` autenticadas não têm o middleware `permissions:`:
  - despesas, dívidas, encomendas (`index`/`show`);
  - métricas e gráficos do painel;
  - pesquisas globais e de clientes/funcionários;
  - notificações.
  
  As rotas web equivalentes exigem `view_expenses`, `view_debts`, `view_orders`, `view_dashboard` e o módulo do plano (`feature:debts`). Além disso, `per_page` não tem limite em 7 controladores.
- **Evidência:** teste-sonda C13ApiPermProbeTest com o papel `cashier` (sem `view_expenses`): web `GET /expenses` → 302 (recusado); API `GET /api/v1/expenses?per_page=100000` → **200**. Mutação M7 (remover o filtro de tenant em `Api/V1/ExpenseController@index`): **nenhum teste falha**.
- **Ficheiros e linhas:**
  - `routes/api.php` (grupos `debts`, `expenses`, `orders`, `dashboard`, `search`)
  - `app/Http/Controllers/Api/V1/ExpenseController.php:17-32`
  - `per_page`: `Api/V1/{Expense:29,Sale:44,Debt:29,Order:23,StockMovement:22,Product:46}Controller.php`
- **Impacto:** quebra de autorização dentro do tenant (por exemplo, um operador de caixa obtém despesas e salários registados como despesa); uso de módulos não pagos; extracção massiva numa só resposta.
- **Causa:** a autorização está nas rotas web e não foi replicada na API; há poucas Policies (3).
- **Recomendação:** o mesmo `permissions:` e `feature:` da web em cada rota da API; limitar `per_page` (por exemplo, `min(100, …)`); teste de paridade web/API que percorra a tabela de rotas.
- **Teste necessário:** para cada rota API de leitura, um papel sem a permissão recebe 403; isolamento entre tenants nos índices da API (que mataria a mutação M7).

### SEC-05 — Dependências com vulnerabilidades conhecidas
- **Severidade:** High (operacional).
- **Evidência:**
  - `composer audit --locked`: 157 avisos em 23 pacotes (3 critical, 37 high, 93 medium, 24 low).
  - `laravel/framework` v12.20.0; os avisos exigem ≥ 12.68.0.
  - `npm audit --omit=dev`: **0**. As 19 do npm são só de ferramentas de build.
- **Análise dos críticos:**
  - `laravel/framework` CVE-2026-114509 é do guard `token`. O projecto usa `session` e Sanctum (`config/auth.php`), por isso provavelmente não se aplica.
  - `phpoffice/phpspreadsheet` CVE-2026-34084 / 45034 exige `IOFactory::load` com ficheiro do utilizador, e não há importação de folhas de cálculo no código (`grep IOFactory|Excel::import` vazio).
  
  **Relevantes:** DoS por JSON ou validação numérica, CRLF na regra `email`, bypass de URLs assinados, avisos de cabeçalhos de proxy, `maatwebsite/excel` a escrever fora do disco, `dompdf` com leitura de ficheiros locais por SVG.
- **Impacto:** exposição crescente; sem actualizações não há correcções de segurança.
- **Recomendação:** actualização controlada (`composer update` dentro de 12.x, com a suite e o smoke de rotas), publicada com `--deploy-assets --assets vendor` (já implementado). **Exige autorização para descarregar pacotes.**
- **Teste necessário:** suite completa nos dois motores, smoke de rotas e `composer audit` sem avisos high/critical aplicáveis.

### SEC-06 — Webhooks sem autenticação gravam o corpo inteiro nos logs
- **Severidade:** Medium.
- **Evidência:**
  - `POST /api/webhooks/payment-gateway` e `/api/webhooks/stock-sync` não têm autenticação nem `throttle` e não fazem nada além de `Log::info('…', $request->all())`.
  - O grupo `api` não tem limite global (`bootstrap/app.php:32-35`).
  - O log por omissão é `single`, um único ficheiro sem rotação (`config/logging.php:21,57`).
- **Ficheiros:** `app/Http/Controllers/Api/V1/WebhookController.php:15-45`; `routes/api.php:324-327`.
- **Impacto:** qualquer pessoa enche o disco do alojamento partilhado e polui os logs (injecção de linhas).
- **Recomendação:** remover as duas rotas, que não têm efeito, ou protegê-las com segredo e `throttle`; mudar os logs para `daily` com retenção.
- **Teste necessário:** as rotas não existem ou devolvem 401 sem segredo; limite aplicado.

### SEC-07 — `/demo-login` público
- **Severidade:** Medium.
- **Evidência:** `app/Http/Controllers/Auth/AuthController.php:27-40` faz `Auth::login` do utilizador `demo@reprosys.com` sem guarda de ambiente, sem verificar `is_active` nem palavra-passe temporária; `routes/web.php:59`. O teste `TenantIsolationFailClosedTest::test_demo_login_user_without_tenant_cannot_read_any_tenant_data` mostra que, sem tenant, o acesso a dados fica bloqueado (mitigação existente).
- **Impacto:** se alguém atribuir esse e-mail a um utilizador de um tenant real, qualquer visitante entra como ele.
- **Recomendação:** activar só com `APP_ENV` de demonstração e um tenant de demonstração dedicado; respeitar `is_active`.
- **Teste necessário:** em produção, `POST /demo-login` → 404.

### SEC-08 — Ficheiros carregados pelos utilizadores
- **Severidade:** Medium.
- **Evidência:**
  - **SVG aceite em logótipos:** `AdminController.php:94` e `:119`, `DocumentTemplateController.php:56` e `:72`. Guardado no disco `public`, servido pela mesma origem. Um SVG com script executa-se quando aberto directamente.
  - **Recibos de despesas e recibos de salário assinados no disco público:** `ExpenseController.php:216,402,623`, `UserController.php:332`. Ligados com `Storage::url` em `expenses/show.blade.php:94`, `expenses/index.blade.php:283` e `users/show.blade.php:129`, sem autenticação nem verificação de tenant. Os nomes são aleatórios, o que reduz mas não elimina o risco (URLs em histórico, partilhas e logs).
- **Recomendação:** retirar `svg` (ou sanitizá-lo); guardar recibos no disco privado e servi-los por uma rota autorizada (o disco `local` já tem `serve => true`, `config/filesystems.php:19-23`).
- **Teste necessário:** upload de SVG recusado; um URL de recibo sem sessão devolve 403/404; um utilizador de outro tenant devolve 404.

### SEC-09 — Enumeração e abuso de SMS na recuperação por telemóvel

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`e054b35`). Resposta neutra, número mascarado, limite de envios por número. A enumeração no fluxo por e-mail continua OPEN (SEC-20). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** Medium.
- **Evidência:**
  - `PasswordResetLinkController.php:79-81`: "Não encontramos nenhum utilizador registado com este número", o que permite enumerar.
  - `:103`: mostra o número de destino.
  - `POST /forgot-password` sem `throttle`, e cada pedido envia um SMS real (custo e incómodo para o titular).
- **Recomendação:** resposta neutra, `throttle` por IP e por número, e registo.
- **Teste necessário:** resposta idêntica para número existente e inexistente; limite aplicado.

### SEC-10 — Pagamentos de salário de todos os tenants carregados
- **Severidade:** Low. `app/Http/Controllers/UserController.php:371-374`: `SalaryPayment` não tem `tenant_id` nem âmbito. A consulta carrega os pagamentos do mês de todas as empresas e só depois os cruza com os funcionários do tenant. Não há fuga para o ecrã, mas há risco latente e custo de memória.
- **Recomendação:** `whereIn('user_id', $employees->pluck('id'))`.

### SEC-11 — Ordenação com coluna vinda do pedido
- **Severidade:** Low. Ocorre em `ProductController.php:502`, `OrderController.php:843` e `app/Exports/ProductsExport.php:99`. O Laravel coloca o identificador entre aspas e valida a direcção, por isso **não é injecção SQL**; uma coluna inexistente dá 500.
- **Recomendação:** lista de colunas permitidas, como em `UserController.php:113`.

### SEC-12 — Dados pessoais nos logs
- **Severidade:** Low. `app/Services/SmsService.php:83` regista o número completo. Os webhooks de SEC-06 registam corpos arbitrários.
- **Recomendação:** mascarar, como já faz o `MpesaDriver::maskPhone`.

### SEC-13 — Controlos verificados como correctos (Informational)
- **Webhook M-Pesa** (`VerifyMpesaWebhook.php`): é fail-closed sem segredo, usa `hash_equals` e lista de IPs. O processamento (`MpesaDriver.php:147-230`) bloqueia a linha e valida a referência e o montante. A mutação M5 é detectada.
- **Cookies em produção:** `secure`, `httponly` e `samesite=lax`; HSTS `max-age=31536000; includeSubDomains`; `X-Frame-Options`, `nosniff`, `Referrer-Policy` e `Permissions-Policy` presentes (cabeçalhos públicos de `/login`).
- **Login web:** limite de 5 tentativas (`LoginRequest`), regeneração da sessão e recusa de conta inactiva ou de tenant pendente.
- **Registo público pela API:** recusado com 403 e registado (`Api/V1/AuthController.php:68-81`).
- **Sem `$request->all()`** em `create`/`fill`; nenhum modelo com `$guarded = []`.
- **Chaves de cache** sempre com tenant ou utilizador.
- **Endpoints de saúde** (`/api/health`, `/api/ping`) sem dados sensíveis.
- **Isolamento de tenants:**
  - a mutação M1 (remover o filtro do `TenantScope`) é detectada por 9 testes;
  - a mutação M3 (permissões sempre verdadeiras) é detectada por 21 testes.
- **Nenhum `{!! !!}` com dados do utilizador nas vistas.** Os 8 que existem usam `json_encode`, e os das toasts escapam `/`.

### Âmbito não coberto nesta fase
- **Sem pedidos autenticados ao servidor:** a configuração real de `APP_DEBUG`, `LOG_CHANNEL`, `SESSION_DRIVER`, cron e permissões de ficheiros não foi verificada.
- **Sem testes dinâmicos** (DAST/fuzzing).
- **e-Mola:** não tem integração (só registo manual), por isso não há superfície própria.
- **Consola do dono e licenciamento:** revistos no C11 e cobertos por testes que passam; não foram reauditados linha a linha.

Ausência de achado nestas áreas não prova segurança.
