# C13 — Correcções P0 de segurança (código local)

Ramo: `feature/security-data-integrity`. Estado: **corrigido localmente, não publicado.**

Origem: `agents/auditorias/C13-SECURITY-AUDIT.md` e `agents/ROADMAP-PRODUCTION.md`.

Cada correcção tem um commit próprio, testes que reproduzem o cenário da auditoria e prova de que esses testes falham contra o código anterior e contra mutações da correcção.

## 0. Salvaguarda da suite: SMS reais

- **Achado durante esta fase:**
  - O `.env` local tem uma chave httpSMS real.
  - `phpunit.xml` não a substituía, por isso os testes que chegam ao `SmsService` herdavam a chave e podiam enviar SMS reais pela rede. Esses testes cobrem a recuperação por telefone, o pré-registo e os SMS de aprovação e de licença da consola do dono.
  - Os testes registam no canal `null`, por isso não há forma de saber se isso aconteceu em execuções anteriores.
- **Correcção:** `phpunit.xml` passa a forçar `HTTPSMS_KEY` e `HTTPSMS_API_KEY` vazias.
- **Teste:** `tests/Feature/Security/TestSuiteSmsSafetyTest.php`, que falha se as credenciais voltarem a ficar visíveis na suite.

## 1. Recuperação de palavra-passe por SMS (SEC-02, SEC-09, FUN-06)

### Situação anterior
- `PasswordResetLinkController@resetWithOtp`:
  - não contava as tentativas falhadas;
  - comparava o código com `!==`.
- As rotas `POST /forgot-password` e `POST /forgot-password/verify-otp` não tinham limite.
- **Efeito:** 40 códigos errados seguidos e o código certo ainda repunha a palavra-passe.
- Um número não registado recebia "Não encontramos nenhum utilizador…", o que permitia enumerar contas.
- A página e a mensagem mostravam o número de destino completo.
- `'258' . ltrim($digits, '258')` retira os caracteres 2, 5 e 8 do início, e não o prefixo. Assim, `841112233` era procurado como `25841112233`: um utilizador gravado como `258841112233` não era encontrado quando escrevia `841112233`.

### Alterações
| Ficheiro | Alteração |
|---|---|
| `app/Support/Phone/MozambiquePhone.php` (novo) | Reduz ao número nacional (`8[2-7]` + 7 dígitos) a partir de `84…`, `258…`, `+258…`, `00258…`, com espaços ou traços; gera os formatos de pesquisa; mascara (`+258 84 *** **33`) |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | Limites, `hash_equals`, resposta neutra, número mascarado, invalidação do código, registo dos bloqueios sem dados pessoais |
| `app/Providers/AppServiceProvider.php` | Limitadores com nome `password-reset-request` (5/min por IP) e `password-reset-verify` (10/min por IP). Têm nome porque o `throttle:N,M` simples partilha a mesma chave (domínio\|IP) entre todas as rotas |
| `routes/auth.php` | `throttle:` nas duas rotas POST |

### Limites
| Limite | Valor | Chave |
|---|---|---|
| Pedidos de código por IP | 5/min | IP (também se aplica ao fluxo por e-mail) |
| Submissões de código por IP | 10/min | IP |
| Códigos enviados por número | 3 em 15 min | sha1 do número nacional |
| Tentativas erradas por código | 5, e depois o código é anulado | entrada do código na cache |
| Falhas por utilizador | 10 por hora, somando todos os códigos | id do utilizador |

Os números não registados seguem o mesmo percurso: a mesma mensagem, o ecrã do código e o contador de tentativas na sessão. A resposta não revela se a conta existe.

### Testes (`tests/Feature/Security/C13PasswordResetOtpTest.php`, 22 casos)
- **Cenário da auditoria:** 40 erros e depois o código certo; a palavra-passe não muda.
- **Limites:**
  - 5 erros anulam o código;
  - 4 erros e depois o código certo funciona (positivo);
  - pedir códigos novos não dá tentativas ilimitadas (10 falhas por hora);
  - no máximo 3 envios por número;
  - 429 por IP nas duas rotas.
- **Enumeração:** a mesma resposta para números registados e não registados; um número não registado não repõe nada; o número completo não aparece na página.
- **Normalização:** 8 combinações de formato gravado e escrito (prefixos 82, 84, 85, 86, 87); o prefixo é retirado e não os caracteres; um número parecido não coincide.
- **Isolamento:**
  - o código de um utilizador (tenant A) não repõe outro utilizador (tenant B), mesmo com a sessão apontada para ele;
  - a sessão expirada é recusada.

### Prova de eficácia
| Execução | Resultado |
|---|---|
| Testes novos contra o controlador anterior | 13 falham |
| Mutação M6 (comparação sempre verdadeira) | 4 falham (na C13 sobrevivia: 0 falhas) |
| Mutação: anulação depois de 5 erros desligada | 2 falham |
| Suite completa (SQLite) | 722 passam, 4 ignorados |

### Riscos residuais
- **Fluxo por e-mail:** continua a usar o broker do Laravel, que responde "não encontramos utilizador" e por isso enumera e-mails. Agora tem o limite por IP; a resposta neutra fica para uma alteração separada, porque muda o comportamento visível.
- **Código guardado em claro na cache do servidor**, como antes. Só é legível com acesso ao servidor.
- **Bloqueio por terceiros:** alguém pode esgotar os 3 envios em 15 minutos para o número de outra pessoa (negação temporária). É aceite; o administrador do tenant pode repor a palavra-passe.
- **Falha do envio de SMS:** com a resposta neutra, o utilizador não é avisado quando o fornecedor falha; o erro fica no log.
- **Login:** o login por telefone (`LoginRequest`) tem uma lógica de formatos própria, que não usa `+258…`. Não foi alterado, para não mudar o login.
- **Limites por IP:** são contornáveis com muitos IPs. Os limites por código e por utilizador continuam a aplicar-se.

## 2. XSS nas notificações (SEC-03)

### Situação anterior
- `resources/views/partials/toasts.blade.php` mostrava a mensagem com `x-html`, que o Alpine interpreta como HTML.
- Várias mensagens flash interpolam nomes escritos pelos utilizadores, por exemplo "Sessão alternada para a filial: '{nome}'" (`BranchController.php:170`), além das mensagens de fornecedores, clientes, finanças e mesas.
- **Na auditoria:** uma filial chamada `Loja <img src=x onerror=…>` executava código em quem alternasse para ela, incluindo o super admin em modo suporte.
- Os valores eram escritos no `<script>` com `json_encode` sem `JSON_HEX_TAG`, e `toast_type` com `{{ }}` dentro de uma string JS.

### Alterações
| Ficheiro | Alteração |
|---|---|
| `resources/views/partials/toasts.blade.php` | A mensagem passa a `x-text`. Todos os valores da sessão (`success`, `error`, `warning`, `info`/`status`, `toast_message`, `toast_type`) e os erros de validação passam por `@js`, que aplica `JSON_HEX_TAG`, `JSON_HEX_APOS`, `JSON_HEX_AMP` e `JSON_HEX_QUOT` |

Nenhuma mensagem do código usa HTML de propósito (verificado com `grep` em `app/` e nas chamadas JS a `toast`), por isso o texto visível não muda. As chamadas de JS (`window.toast(...)`) ficam também protegidas pelo `x-text`.

### Testes (`tests/Feature/Security/C13ToastXssTest.php`, 12 casos)
- **Cenário da auditoria:** filial com `<img onerror>` + alternância; o payload não aparece em bruto e a mensagem continua a ser entregue codificada.
- **Positivo:** a mensagem normal de alternância aparece com o nome da filial.
- Cada chave flash (6) com `<img onerror>` e `</script><script>`, no layout autenticado.
- `toast_type` não consegue sair da string JS.
- Os erros de validação são codificados.
- O layout de visitante (`/login`) também está protegido.
- Guarda estática: nenhuma vista usa `x-html`.

### Prova de eficácia
| Execução | Resultado |
|---|---|
| Testes novos contra a vista anterior | 9 falham |
| Mutação: voltar a `x-html` (com `@js`) | 9 falham |
| Mutação: `json_encode` sem as flags HEX numa chave | 2 falham |
| Suite completa (SQLite) | 734 passam, 4 ignorados |

### Riscos residuais
- **Não há Content-Security-Policy.** A aplicação tem muitos scripts inline; a CSP é o item P2-8 do roadmap.
- **XSS fora das notificações:** os nomes de produtos entram em `innerHTML` em ecrãs do POS, das encomendas e das dívidas. Achado novo, tratado na secção 3.
- **`schema-org.blade.php:79`:** usa `JSON_UNESCAPED_SLASHES` com conteúdo da landing page editado pelo dono (confiança alta). Não foi alterado.

## 3. XSS nos templates JS de carrinho (SEC-14, achado nesta fase)

### Situação anterior
- O nome do produto é lido de `data-name` (o browser descodifica as entidades que o Blade escreveu) ou vem de `@json`, e é depois inserido com `innerHTML` em cinco sítios:
  - `orders/create.blade.php:258`
  - `orders/edit.blade.php:192`
  - `debts/create.blade.php:370`
  - `sales/partials/create-scripts.blade.php:576` (carrinho) e `:832` (tabela de descontos)
- **Efeito:** um produto chamado `<img src=x onerror=…>`, criado por quem tem permissão para gerir produtos, executa código em quem o adicionar ao carrinho, dentro do mesmo tenant. Isso inclui o super admin em modo suporte.
- **Severidade estimada:** High (o mesmo vector de escalada de SEC-03).

### Alterações
Cada bloco de script tem agora uma função local `escapeHtml()` (`& < > " '`), aplicada nos cinco pontos. As mensagens `showToast(...)` com nomes não precisaram de alteração, porque passaram a usar `x-text` (secção 2).

### Testes (`tests/Feature/Security/C13ClientTemplateXssTest.php`, 5 casos)
- **Guarda estática:** nenhuma vista escreve `>${…name…}` (ou descrição, cliente, notas, motivo, título) sem `escapeHtml(`; a própria guarda é testada com o padrão auditado.
- Todas as vistas que chamam `escapeHtml` definem a função.
- `/sales/create` e `/orders/create` com um produto cujo nome contém `<img onerror>`: a página inclui o escape e o nome aparece codificado.

### Prova de eficácia e limites
| Execução | Resultado |
|---|---|
| Testes novos contra as vistas anteriores | 3 falham |
| `escapeHtml` executada em Node | `<img …> & "x" 'y'` → `&lt;img …&gt; &amp; &quot;x&quot; &#39;y&#39;`; `null` → vazio |
| Suite completa (SQLite) | ver o fim deste documento |

**Limite:** o projecto não tem testes de browser. Os testes provam que o escape está presente e aplicado, mas não executam o JavaScript dos ecrãs.

### Riscos residuais
- **A guarda estática cobre o padrão `>${…}`.** Interpolações em atributos (`title="${…}"`) ou HTML montado por concatenação (`'<td>' + nome`) não são detectadas; uma revisão manual não encontrou casos com texto do utilizador.
- **Sem CSP** (P2-8).

## 4. Autorização na API v1 (SEC-04)

### Situação anterior
- 24 das 85 rotas autenticadas de `api/v1` não tinham `permission:`. Nenhuma rota da API verificava o módulo do plano.
- **Na auditoria:** um operador de caixa sem `view_expenses` era recusado em `/expenses` (web), mas obtinha todas as despesas com `GET /api/v1/expenses?per_page=100000`.
- `per_page` não tinha limite em 6 controladores.

### As 24 rotas e o que passa a ser exigido
| Rotas | Antes | Depois |
|---|---|---|
| `dashboard/metrics`, `counters`, `charts` | só sessão | `view_dashboard` (como a web) |
| `debts` (index, `{debt}`, `overdue/list`) | só sessão | `feature:debts` + `view_debts`; o grupo de dívidas inteiro exige `feature:debts` (como os 23 endpoints web de dívidas) |
| `expenses` (index, `{expense}`) | só sessão | `view_expenses` |
| `orders` (index, `{order}`) | só sessão | `view_orders` |
| `search/products/{term}` | só sessão | `feature:stock_basic` + `view_products` (como a web) |
| `search/customers/{term}`, `search/employees/{term}` | só sessão | `feature:debts` (como a web) + `view_debts\|create_debts` |
| `search/global/{term}` | só sessão | cada secção exige a sua permissão: produtos `view_products`, clientes `view_customers`, vendas `view_sales` |
| `auth/*` (6) | só sessão | inalterado: operam só sobre a própria conta (perfil limitado a nome, e-mail e telefone; tokens da própria conta, C11.6) |
| `notifications/*` (4) | só sessão | sem permissão (são do próprio utilizador); `{notification}/read` passa a verificar o dono |

### Outras alterações
| Ficheiro | Alteração |
|---|---|
| `app/Http/Controllers/Api/V1/Concerns/BoundedPagination.php` (novo) | `per_page` entre 1 e 100, aplicado a Expense, Sale, Debt, StockMovement, Product e Order (o mesmo limite que o `UserController` já usava) |
| `Api/V1/NotificationController@markAsRead` | **Verificação do dono:** `Notification` não tem âmbito de tenant e qualquer utilizador autenticado marcava notificações de outros, de qualquer tenant (IDOR). **Defeito anterior:** `read_at` não está em `$fillable`, por isso `update()` não gravava nada; passa a `forceFill`, que grava `read_at` e `read` |
| `Api/V1/DebtController@index`, `OrderController@index/show` | **Defeito anterior:** carregavam as relações inexistentes `debtItems` e `orderItems`, o que dava 500 sempre que havia dados. Passam a `items` |
| `CheckPermissions`, `EnsurePlanFeature` | Em `api/*`, a recusa é sempre 403 JSON (antes, sem `Accept: application/json`, redirecionavam) |

### Testes (`tests/Feature/Security/C13ApiAuthorizationTest.php`, 37 casos)
- **Cenário da auditoria:** caixa sem `view_expenses`, recusado na web e na API (lista com `per_page=100000` e detalhe).
- **Matriz de 13 rotas:**
  - um papel sem permissões recebe 403 com a permissão em falta indicada;
  - o gestor com permissão recebe 200.
- **Módulo do plano:**
  - num tenant com plano Starter, as rotas de dívidas e as duas pesquisas recebem 403 `feature_not_in_plan`;
  - as encomendas continuam a funcionar;
  - com o plano Pro, as dívidas funcionam.
- **Isolamento:**
  - os registos do tenant B dão 404 no detalhe e não aparecem nas listas;
  - não é possível marcar a notificação de outro utilizador; a própria fica marcada.
- **Pesquisa global:** um papel sem permissões não recebe nenhuma secção; o gestor recebe produtos.
- **`per_page=100000`:** devolve 100 em 6 endpoints.
- **Recusa em JSON** sem cabeçalho `Accept`.
- **Guarda de paridade:** qualquer rota `api/v1` autenticada sem `permission:` falha o teste, salvo se constar da lista justificada `SELF_SERVICE_ROUTES`.

### Prova de eficácia
| Execução | Resultado |
|---|---|
| `routes/api.php` anterior | 17 falham |
| Sem a verificação do dono da notificação | 1 falha |
| `per_page` sem limite | 1 falha |
| M7 da C13 (só o filtro manual de tenant removido em `Api/V1/ExpenseController@index`) | 0 falham, o que é **esperado**: o `TenantScope` continua a filtrar. A sobrevivência da M7 na C13 vinha desta redundância, não de falta de isolamento |
| M7 + `TenantScope` sem filtro | 1 falha |
| Suite completa (SQLite) | 776 passam, 4 ignorados |

### Riscos residuais
- **Módulos do plano no resto da API:** os grupos de produtos, categorias e movimentos (`stock_basic`), vendas (`sales`), relatórios (`reports_advanced`) e utilizadores (`salaries`) continuam sem `feature:`. A API também não tem o `CheckSubscriptionStatus` da web. Aplicá-los muda as regras de licenciamento para os clientes da API (desktop/mobile), por isso fica para decisão do dono.
- **Pesquisas de clientes e funcionários na web:** `debts/search/customers` e `debts/search/employees` exigem só o módulo, sem permissão. Na API exigem agora `view_debts|create_debts`.
- **A API pública** (`api/v1/public/*`, SEC-01) não faz parte desta correcção.

## 5. Pesquisa web sem verificação de permissões (SEC-15, achado nesta fase)

### Situação anterior
- `app/Http/Controllers/SearchController.php` tinha `userCan()` e `userCanAny()` como stubs que devolviam `auth()->check()`, com o comentário "implementar conforme o seu sistema de permissões".
- A pesquisa global (`/search`) e a pesquisa rápida do topo (`/api/search`) mostravam a qualquer utilizador autenticado as vendas, encomendas, dívidas, utilizadores (só `manage_users`) e categorias do seu tenant.
- A secção de produtos não verificava nenhuma permissão.
- **Severidade estimada:** Medium (intra-tenant). O isolamento entre tenants estava correcto: `TenantScope` nos modelos e filtro explícito em `User`.

### Alterações
- Os dois helpers passam a usar `PermissionHelper::userCan` e `userCanAny`.
- A secção de produtos exige `view_products` nas duas pesquisas.

### Testes (`tests/Feature/Security/C13WebSearchPermissionTest.php`, 6 casos)
| Caso | Esperado |
|---|---|
| Papel sem permissões | nenhuma secção na pesquisa global e na rápida |
| Caixa | sem utilizadores nem categorias; continua a encontrar produtos |
| Administrador | as 6 secções |
| Gestor na pesquisa rápida | produtos e encomendas |
| Produto do tenant B | nunca aparece |

**Contra o controlador anterior:** 3 falham.

### Defeito anterior revelado em MariaDB: `/search` dava 500
- A secção de categorias filtrava por `categories.status`, e essa coluna não existe (a tabela tem `is_active`).
- O SQLite trata `"status"` desconhecido como texto literal e não falha, por isso a suite em SQLite não o via.
- Em MySQL/MariaDB a consulta dá erro. Como, com o stub, a secção corria para todos, a pesquisa global com `type=all` dava **500 para qualquer utilizador**.
- **Correcção:** filtrar por `is_active` e agrupar o `OR` (nome/descrição), para que o filtro de activo se aplique às duas condições. A secção de produtos tinha o mesmo problema de precedência e mostrava produtos inactivos encontrados pelo nome.
- **Teste:** produtos e categorias inactivos não aparecem.
- **Prova:** com a versão anterior, em MariaDB, 3 dos 7 testes falham.

**Nota:** a suite em SQLite não detecta colunas inexistentes escritas como identificadores entre aspas. Isto reforça correr a suite também em MariaDB (P1-1, CI).

## Resultado final

| Motor | Resultado |
|---|---|
| SQLite | 783 passam, 4 ignorados (dependem de MariaDB) |
| MariaDB 10.11 (modo Percona, base descartável) | 787 passam |

## 6. API pública `api/v1/public/*` (SEC-01)

### Inventário antes da correcção
| Método e URI | Controlador | Devolvia | Dados sensíveis | Autenticação | Limite |
|---|---|---|---|---|---|
| `GET api/v1/public/business/info` | `Api\V1\BusinessController@businessInfo` | Campos de `Tenant` | Telefone, e-mail e morada de qualquer empresa, incluindo pendentes, suspensas, canceladas e expiradas | nenhuma | nenhum |
| `GET api/v1/public/products/featured` | `Api\V1\ProductController@featured` | Modelo `Product` completo + `category` completa (`with('category')`) | `purchase_price`, `stock_quantity`, `min_stock_level`, `supplier_id`, `sku`, `barcode`, `tenant_id`, `linked_product_id`, `original_name`, impostos; `tenant_id`/`branch_id` da categoria | nenhuma | nenhum |
| `GET api/v1/public/categories/active` | `Api\V1\CategoryController@active` | Modelo `Category` completo | `tenant_id`, `branch_id`, datas | nenhuma | nenhum |

**Comum às três rotas:**
- **Identificação do tenant:** `X-Tenant-ID` (sequencial, enumerável) ou `X-Tenant-Slug`, lidos directamente pelos controladores.
  - O `businessInfo` ignorava o utilizador autenticado, por isso o utilizador do tenant B obtinha os contactos do tenant A.
  - No `active`, o cabeçalho tinha prioridade sobre o utilizador.
- **Sem paginação, filtros por parâmetro nem cache de respostas.** O 404 tinha uma mensagem fixa e não expunha dados.
- **IP do cliente:** `TRUSTED_PROXIES` está vazio por omissão (`bootstrap/app.php:15-20`), por isso `X-Forwarded-For` não é considerado e `$request->ip()` é o endereço da ligação.
- **Consumidores:** não se encontrou nenhum no repositório (vistas, `desktop/`, `mobile/`).

### Alterações
| Ficheiro | Alteração |
|---|---|
| `app/Support/PublicApi/PublicTenant.php` (novo) | O tenant é o que o `IdentifyTenant` resolveu (utilizador autenticado ou, para visitantes, `X-Tenant-ID`/`X-Tenant-Slug`/subdomínio). Só é público com estado `active` ou `trial` e licença não suspensa |
| `app/Http/Resources/PublicApi/*` (novos) | `PublicBusinessResource` (`name`, `slug`, `business_type`, `currency`); `PublicProductResource` (lista fechada de 12 campos, com a categoria aninhada pela mesma regra); `PublicCategoryResource` (`id`, `name`, `description`, `color`, `icon`) |
| `Api\V1\BusinessController`, `ProductController@featured`, `CategoryController@active` | Passam a usar `PublicTenant` e os Resources. A estrutura mantém-se: objecto sem invólucro em `business/info`, `{data: [...]}` nos outros dois, 404 com a mesma mensagem e lista vazia quando o tenant não é público |
| `routes/api.php`, `AppServiceProvider` | Limitador `public-api`: 30 pedidos/min por IP, partilhado pelas três rotas (qualquer uma serve para enumerar tenants) |

**Campos retirados por segurança** (alteração do contrato):
- de `business/info`: `phone`, `email`, `address`;
- de `featured` e `active`: todos os campos internos listados acima.

### Testes (`tests/Feature/Security/C13PublicApiExposureTest.php`, 19 casos)
- **Exposição:**
  - o produto tem exactamente os 12 campos públicos e nenhum dos 13 privados;
  - os valores secretos (custo 37.77, stock 4321, nome do fornecedor, SKU, código de barras) não aparecem na resposta em bruto;
  - a categoria aninhada só tem campos públicos;
  - a empresa não expõe telefone, e-mail, morada nem NUIT;
  - os campos públicos continuam presentes (nome, preço promocional, slug).
- **Isolamento:**
  - um utilizador do tenant B com `X-Tenant-ID` do A recebe sempre o B, nos três endpoints;
  - o visitante só recebe produtos do tenant pedido;
  - os parâmetros `?tenant_id=`/`?tenant=` não escolhem o tenant;
  - os estados pendente, suspensa, cancelada e expirada, e a licença suspensa, não são públicos;
  - um tenant inexistente e um não público recebem respostas idênticas.
- **Limites:**
  - 30 pedidos passam e o 31.º recebe 429;
  - o limite é partilhado pelas três rotas;
  - é por IP: outro IP passa, e mudar `X-Forwarded-For` não o reinicia;
  - uma guarda estática falha se alguma rota `api/v1/public/*` ficar sem `throttle:public-api`.

### Prova de eficácia
| Execução | Resultado |
|---|---|
| Testes contra a versão vulnerável | 15 de 19 falham |
| Mutação: sem limite | 4 falham |
| Mutação: estado do tenant não verificado | 5 falham |
| Mutação: produto devolvido completo | 2 falham |
| Testes de segurança e multi-tenancy (SQLite) | 460 passam, 1 ignorado |
| Suite completa SQLite | 802 passam, 4 ignorados (dependem de MariaDB) |
| Suite completa MariaDB 10.11 (descartável, modo Percona) | 806 passam |

### Riscos residuais e decisões pendentes
- **Enumeração por ID:**
  - `X-Tenant-ID` continua a aceitar IDs sequenciais, por isso um visitante pode listar o nome, o slug, o tipo e a moeda de todas as empresas activas, a 30 por minuto por IP;
  - fechar isto exige uma decisão de produto: só slug/subdomínio ou adesão explícita a uma montra pública por empresa (flag nova);
  - não foi feito, para preservar a compatibilidade.
- **Existência de empresas:** uma empresa activa responde 200 e uma inexistente 404; é inerente a uma montra pública.
- **Proxy no servidor:** se o servidor estiver atrás de um proxy ou CDN com `TRUSTED_PROXIES` vazio, todos os visitantes partilham o IP do proxy e o limite torna-se global. O valor no servidor não foi consultado; verificar antes da publicação.
- **Limite de categorias:** `categories/active` devolve todas as categorias activas do tenant, sem limite (volume pequeno e limitado pelo throttle).
- **Servidor:** a correcção existe só localmente; o servidor continua com a versão vulnerável.

## 7. Enumeração de empresas na API pública (SEC-18)

### Situação anterior (depois do SEC-01)
- O `IdentifyTenant` resolve o tenant de um visitante pelo cabeçalho `X-Tenant-ID`, que é o ID numérico sequencial.
- Um visitante podia percorrer `X-Tenant-ID = 1, 2, 3, …` nas três rotas `api/v1/public/*` e obter:
  - o nome, o slug, o tipo e a moeda de todas as empresas activas;
  - os seus produtos em promoção;
  - as suas categorias activas.
- O ritmo era de 30 pedidos/min por IP, sem limite total.
- Não há rota de listagem de empresas: o vector é só a enumeração pelo ID.

### Consumidores e compatibilidade
- Nenhuma chamada às rotas públicas nem uso de `X-Tenant-ID` em `resources/`, `desktop/` ou `mobile/`. O desktop e o mobile carregam a interface web.
- Os únicos usos de `X-Tenant-ID` estão nos testes.
- **O slug já é público:** é também o subdomínio (`RegisterController`, `CreateClientTenant`). Em caso de colisão recebe um sufixo aleatório (`TenantControlCenterController`), por isso não é sequencial.
- **Incompatibilidade:** um cliente externo desconhecido que identificasse a empresa por `X-Tenant-ID` passa a receber 404 em `business/info` e listas vazias em `featured`/`active`. Tem de passar a usar `X-Tenant-Slug` ou o subdomínio.
- **Inalterado:** o `IdentifyTenant` continua a aceitar `X-Tenant-ID` no resto da aplicação (super admin, integrações).

### Alterações
| Ficheiro | Alteração |
|---|---|
| `app/Services/TenantContext.php` | Regista como o tenant foi resolvido: `user`, `support`, `session`, `header_id`, `header_slug`, `subdomain` |
| `app/Http/Middleware/IdentifyTenant.php` | Marca a origem em cada caminho de resolução; repõe-na a `null` no início de cada pedido |
| `app/Support/PublicApi/PublicTenant.php` | Só aceita o utilizador autenticado, o slug, o subdomínio, o suporte ou a sessão do super admin. O `header_id` recebe a mesma resposta que uma empresa inexistente |
| `tests/Feature/Security/C13PublicApiExposureTest.php` | Os testes do SEC-01 identificam a empresa pelo slug |

### Testes (`tests/Feature/Security/C13PublicTenantEnumerationTest.php`, 11 casos)
- **Negativos:**
  - percorrer o intervalo de IDs não devolve nenhuma empresa;
  - o ID de uma empresa activa recebe a resposta exacta de uma inexistente;
  - o ID não expõe produtos nem categorias;
  - o ID com um slug ao lado continua recusado;
  - um número no cabeçalho do slug não é tratado como ID;
  - o super admin também não usa o ID na API pública.
- **Positivos:**
  - slug;
  - subdomínio;
  - utilizador autenticado;
  - o `X-Tenant-ID` continua a resolver o tenant no resto da aplicação;
  - a origem é reposta entre pedidos.

### Prova de eficácia
| Execução | Resultado |
|---|---|
| Testes contra o `PublicTenant` anterior (SQLite e MariaDB) | 5 de 11 falham (os 5 negativos que dependem da regra) |
| Mutação: sem reposição da origem por pedido | 1 falha |
| Suite completa SQLite | 813 passam, 4 ignorados |
| Suite completa MariaDB 10.11 (descartável) | 817 passam |

A primeira execução em MariaDB falhou por causa do próprio teste. O ciclo começava em 1 e, como o auto-incremento não volta a 1 entre testes, passava os 30 pedidos e recebia 429. O ciclo passou a cobrir o intervalo real de IDs.

### Riscos residuais
- **Slug por dicionário:** um visitante pode adivinhar slugs a partir de nomes de empresas conhecidas. É inerente a uma montra pública por slug ou subdomínio, e fica limitado a 30 pedidos/min por IP.
- **Existência:** uma empresa activa responde 200 e uma inexistente 404.

## 8. Validação em browser real (SEC-14, SEC-03)

**Ambiente:**
- Google Chrome 153 sem cabeça, conduzido pelo DevTools Protocol com o WebSocket nativo do Node 22. Nada foi instalado.
- Servidor PHP próprio em `127.0.0.1:8099`, sobre uma base SQLite descartável na pasta temporária da sessão, com sessão em cookie e SMS e e-mail desligados.
- A base de desenvolvimento e o servidor `:8000` do utilizador não foram usados.

**Dados:**
- três produtos com os nomes `<img src=x onerror="…;alert(1)">`, `<svg onload="…">` e `Arroz</td><script>…</script>`;
- uma encomenda guardada com o primeiro nome como item, para testar a renderização inicial de `orders/edit`;
- cada payload incrementa `window.__xss`.

**Procedimento:**
1. Login real pelo formulário.
2. Em cada página, adicionar os 3 produtos pela própria função da página: clique no botão em vendas; `addItemToCart()`/`addProduct()` nas outras.
3. Verificar a execução (`window.__xss`, diálogos `alert`), os elementos injectados no DOM e o texto literal no carrinho.
4. Guardar uma captura de ecrã de cada página.

| Página | Vistas corrigidas | Vistas anteriores ao `ecec98f` (controlo) |
|---|---|---|
| `sales/create` (inclui o toast "… adicionado!", SEC-03) | 0 execuções, 0 elementos injectados, 3/3 nomes como texto | 3 execuções, `<img>`/`<svg>`/`<script>` injectados |
| `orders/create` | 0 / 0 / 3 de 3 | 1 execução, injectados |
| `orders/1/edit` (renderização inicial + adições) | 0 / 0 / 3 de 3 | 3 execuções, injectados |
| `debts/create` | 0 / 0 / 3 de 3 | 6 execuções, injectados |

- Depois do controlo, as vistas foram repostas e conferidas por sha256 (4/4 iguais).
- **Estado:** SEC-14 passa a VERIFIED LOCALLY (browser real). A validação no servidor (P0-11) continua pendente até à publicação.
