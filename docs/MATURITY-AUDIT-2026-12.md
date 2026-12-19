# ZBIZ+ — Auditoria de Maturidade de Produto (Dezembro 2026)

**Data:** 2026-12-19 · **Ramo:** `feature/product-maturity-audit` · **Base:** `main@bdb88a0`

Este documento é a entrega da Etapa A (auditoria) e da Etapa B (propostas) da directiva de maturidade.
Cada afirmação está classificada:

- **[FACTO]** verificado por execução (teste, browser) ou leitura directa de código citado.
- **[OBSERVAÇÃO]** leitura técnica sem execução.
- **[RISCO]** consequência provável se nada mudar.
- **[RECOMENDAÇÃO]** proposta, ainda não implementada.
- **[IMPLEMENTADO]** alteração feita neste ramo, com teste.

Documentos complementares: [16-IMPLEMENTATION-GAPS.md](16-IMPLEMENTATION-GAPS.md), [08-TENANT-BRANDING-AND-THEMES.md](08-TENANT-BRANDING-AND-THEMES.md), [09-I18N-AND-LOCALIZATION.md](09-I18N-AND-LOCALIZATION.md), [17-COMPETITIVE-BENCHMARK.md](17-COMPETITIVE-BENCHMARK.md).

---

## A. Relatório de maturidade

**Onde está o ZBIZ+ hoje:** um produto funcional e com amplitude real (POS, stock multi-filial, dívidas, caixa com fecho cego, IVA Modelo A, licenciamento offline, consola do dono), com uma suíte de 232 testes que passava a 100% no início da auditoria. A amplitude funcional está à frente da robustez: a auditoria encontrou falhas críticas de autorização entre tenants, inconsistências de stock e uma camada visual e de idioma que não suporta ainda a promessa de "cada empresa com a sua identidade".

| Dimensão | Nível | Resumo |
| :-- | :-- | :-- |
| Amplitude funcional | Alto | Módulos verticais reais (farmácia FEFO, restaurante, reprografia). |
| Segurança multi-tenant | **Baixo → Médio** | Escalada para super admin e edição cruzada de utilizadores existiam; corrigidas neste ramo. Restam riscos estruturais (ver C). |
| Integridade de dados | Médio-baixo | Dois caminhos de baixa de stock divergentes; quantidades fraccionadas truncadas; dupla baixa na 1.ª venda de filial. |
| Identidade por tenant | Baixo → Médio | Cor do tenant existia mas o verde estava fixo nos componentes e o POS ignorava-a. Tokens centralizados implementados. |
| Tema claro/escuro | Médio-baixo | Funciona por sobreposição de 196 regras `!important` sobre classes escuras. |
| Internacionalização | **Muito baixo** | 5 de 198 views usam tradução; sem `lang/pt` de validação; `locale=en` com UI em português. |
| Documentação | Médio | Extensa, mas várias afirmações não correspondem ao código (ver secção "Correcções à documentação"). |
| Testes | Médio-alto | 250 testes verdes após este trabalho; sem testes de browser automatizados no repositório. |

---

## B. Matriz de lacunas

Resumo; a matriz completa com localização, risco e critérios de aceitação está em [16-IMPLEMENTATION-GAPS.md](16-IMPLEMENTATION-GAPS.md).

| Área | Estado |
| :-- | :-- |
| Isolamento de utilizadores entre tenants | NEEDS IMPROVEMENT → corrigido para rotas web `/users/*` |
| Atribuição de papel `super_admin` | Era explorável → corrigido |
| Senhas temporárias (reset por admin) | PARTIALLY IMPLEMENTED — esquema da BD não corresponde ao modelo |
| Notificações de stock baixo | NOT IMPLEMENTED — observer existe mas não está registado |
| Baixa de stock por filial | NEEDS IMPROVEMENT — dupla baixa e truncagem |
| Preço/desconto no POS | NEEDS IMPROVEMENT — preço vem do cliente sem permissão |
| Branding por tenant | PARTIALLY IMPLEMENTED → tokens + POS implementados; ~120 views ainda com verde fixo |
| Tema claro/escuro | NEEDS IMPROVEMENT |
| Português/Inglês | NOT IMPLEMENTED |
| POS offline | PARTIALLY IMPLEMENTED — fila em `localStorage`, não IndexedDB/Service Worker |
| Idempotência do checkout POS | NEEDS IMPROVEMENT → corrigido |

---

## C. Recomendações arquitecturais

### C.1 Isolamento de tenant falha "aberto"  [FACTO] [RISCO]
`app/Scopes/TenantScope.php` só filtra quando há tenant resolvido. Sem tenant (pedido anónimo, job em fila, super admin fora de modo suporte), os modelos com `BelongsToTenant` devolvem **dados de todos os tenants**. Além disso, 19 modelos não têm o trait, incluindo `User`, `Branch`, `RestaurantTable`, `SaleItem`, `DebtPayment`, `OrderItem`, `Notification`, `SalaryPayment`. Cada consulta a estes modelos depende de um `where('tenant_id')` manual — foi exactamente essa omissão que causou as falhas críticas desta auditoria.

**[RECOMENDAÇÃO — requer aprovação]**
1. Fazer o scope falhar "fechado" em contexto HTTP autenticado sem tenant (excepto super admin explícito).
2. Adicionar `tenant_id` como coluna obrigatória e scope a `User` *apenas para leitura em controllers de tenant* (o login precisa de consulta sem scope).
3. Teste de arquitectura que falhe se um modelo com coluna `tenant_id` não usar o trait ou não estiver numa lista de excepções justificadas.

Alternativa: manter o modelo actual e cobrir cada controller com testes de IDOR. Mais barato a curto prazo, mas é o modelo que falhou.

### C.2 Resolução de tenant em modo suporte  [OBSERVAÇÃO]
`IdentifyTenant` aceita `session('is_support_mode')` sem confirmar que o utilizador actual é super admin, e o passo 2 aceita `current_tenant_id` da sessão para qualquer utilizador. Hoje só o controlador do dono escreve essas chaves, por isso o risco é baixo. **[RECOMENDAÇÃO — requer aprovação, altera resolução de tenant]:** exigir `isSuperAdmin()` para o modo suporte e ignorar `current_tenant_id` de sessão para utilizadores ligados a um tenant. A alteração foi preparada mas não aplicada.

### C.3 Stock: um único caminho de escrita  [FACTO] [RISCO]
Existem dois caminhos:
- `StockManagerService::adjustStock()` (POS) actualiza stock global **e** da filial.
- `Product::updateStock()` (cotações, pedidos, vendas manuais, API) actualiza **só** o global.

Resultado: o stock da filial diverge do global consoante o ecrã usado. Verificado por execução:
```
stock inicial 10, venda de 2 numa filial sem linha product_branch
→ global = 8, filial = 6   (dupla baixa)
```
Além disso `adjustStock(int $quantity)` e as colunas `integer` truncam quantidades fraccionadas: vender 1,5 kg baixa 1; vender 0,5 baixa 0. A validação aceita `min:0.01`.

**[RECOMENDAÇÃO — requer aprovação, altera cálculo de stock]:** encaminhar todos os chamadores para `StockManagerService`, corrigir a criação da linha de filial (usar o stock antes da baixa ou 0), e decidir entre (a) rejeitar quantidades fraccionadas para produtos de unidade, ou (b) migrar colunas para `decimal(12,3)`. A opção (a) não precisa de migração.

### C.4 Preço e desconto controlados pelo browser  [FACTO] [RISCO]
`StorePosSaleRequest` aceita `items.*.unit_price` e `items.*.discount` do cliente e `CreateSaleFromPosAction` grava-os tal como chegam. Um operador pode vender a qualquer preço ou com desconto superior à linha (total negativo). Todos os concorrentes analisados tratam "alterar preço" e "aplicar desconto" como permissões explícitas (ver benchmark).
Também: em dinheiro/M-Pesa/cartão, `amount_paid` inferior ao total é silenciosamente elevado ao total; `split` é aceite mas não tem tratamento próprio.

**[RECOMENDAÇÃO — requer aprovação, altera cálculo financeiro]:** o servidor usa `effective_price` do produto; um preço diferente exige a permissão nova `override_price`; desconto limitado por papel; `amount_paid < total` em dinheiro é rejeitado; `split` é removido da validação até ser implementado.

### C.5 Outras observações
- **Fuso horário [FACTO]:** `config/app.php` fixa `timezone = UTC`. Moçambique é UTC+2. A regra "turno aberto hoje" usa `today()` em UTC, por isso entre 00:00 e 02:00 locais o sistema considera a data de ontem. Recomendação: `APP_TIMEZONE=Africa/Maputo` (alteração de configuração; avaliar efeito em datas já gravadas).
- **Restaurante [OBSERVAÇÃO]:** fecho do pedido e libertação da mesa ocorrem fora da transacção da venda (`POSController::storeSale`).
- **Conversão de cotação [OBSERVAÇÃO]:** uma pró-forma convertida baixa stock e cria venda; confirmar se é o comportamento fiscal desejado.
- **Ledger [FACTO]:** a documentação diz que o saldo "nunca é alterado por UPDATE". `FinancialService::createTransaction` faz `increment/decrement` em `current_balance` e grava `balance_after`. É um saldo em cache auditável, não derivado. A documentação foi corrigida, o comportamento não.

---

## D. UI/UX e design system

**[FACTO] medições em `resources/views` (198 ficheiros Blade):**

| Indicador | Valor |
| :-- | --: |
| Classes `emerald-*` fixas | 1 967 em 124 ficheiros |
| `bg-slate-9xx` fixos | 1 162 |
| Atributos `style="…"` inline | 295 |
| Cores hex nas views | 527 |
| Usos de componentes `x-ui.*` | 288 |
| Classes estilo Bootstrap remanescentes | 164 |
| `!important` em `legacy-app.css` | 196 |

Inconsistências principais:
1. A shell da aplicação é escura por construção (`body bg-slate-950`, `color-scheme: dark`); o modo claro é obtido remapeando classes escuras com `!important`. Botões escuros como "Novo Produto" aparecem brancos sem borda no modo claro, com baixa afordância.
2. O POS é um documento HTML independente que não usava a layout nem as variáveis do tenant (corrigido).
3. `viewport user-scalable=no` no POS impede zoom: problema de acessibilidade.
4. Componentes `x-ui` existem e são bons, mas convivem com marcação ad-hoc em cada página.
5. No tablet (1024 px) o campo de pesquisa do POS fica reduzido a poucos caracteres porque os filtros partilham a mesma linha [FACTO, captura de ecrã].
6. O gráfico "Evolução de Vendas" mostra eixo negativo quando não há dados [FACTO].
7. Atalhos para módulos fora do plano apareciam no dashboard e levavam a um erro (corrigido).

**[RECOMENDAÇÃO]** Ordem de migração: (1) shell e layout para tokens de superfície (`surface`, `content`, `border`) em vez de `slate-9xx`; (2) remover gradualmente regras `html.light … !important` à medida que cada página migra; (3) substituir `emerald` de marca por `tenant-*` página a página, usando o mesmo critério marca/estado aplicado ao POS.

---

## E. Branding por tenant e temas

Detalhe em [08-TENANT-BRANDING-AND-THEMES.md](08-TENANT-BRANDING-AND-THEMES.md).

**[FACTO] antes:** a cor do tenant era guardada em `tenants.settings.primary_color` e aplicada através de `.tenant-*` em 1 sítio; o componente `x-ui.button` primário e os focos de formulário eram verde fixo; o POS não recebia a cor.

**[IMPLEMENTADO]**
- `brand_color_tokens()` deriva a cor de preenchimento, hover, a cor de texto sobre a marca (preto ou branco pelo contraste WCAG) e uma "ink" legível como texto em fundo claro e escuro.
- `partials/brand-tokens` emite os tokens na layout e no POS.
- `resources/css/tokens.css` define estados semânticos fixos (`status-success|warning|danger|info`) que nunca derivam da marca.
- Tailwind `tenant-*` e `status-*`; componentes `x-ui` e POS migrados; atalhos do dashboard e topo migrados.
- Verificado no browser: tenant bordeaux `#7f1d1d` e tenant azul `#1d4ed8`, claro e escuro, desktop e tablet, sem erros de consola nem overflow.

**Preferência de tema [FACTO]:** a escolha claro/escuro vive só em `localStorage` (`zb_theme`) por dispositivo. Não há padrão por tenant nem preferência por utilizador no servidor. **[RECOMENDAÇÃO]** precedência: preferência do utilizador → padrão do tenant → `prefers-color-scheme` do sistema.

---

## F. Internacionalização

Detalhe em [09-I18N-AND-LOCALIZATION.md](09-I18N-AND-LOCALIZATION.md). **Estado: NOT IMPLEMENTED.** Texto em português está escrito directamente nas views; `APP_LOCALE=en` faz com que mensagens de validação do framework apareçam em inglês num ecrã português; não existe selector de idioma, nem fuso, nem formato numérico por tenant (515 chamadas `number_format(…, ',', '.')` com "MT" fixo).

---

## G. Plano do POS

Implementado neste ramo:
- Chave de idempotência única por checkout, reutilizada em tentativas com resultado desconhecido; impede vendas duplicadas por re-submissão [IMPLEMENTADO].
- Protecção contra re-entrada no `submitSale()` [IMPLEMENTADO].
- Identidade do tenant no POS; totais em texto neutro de alto contraste [IMPLEMENTADO].

Propostas (por ordem):
1. Preço/desconto autoritativos no servidor com permissões (C.4) — **requer aprovação**.
2. Stock por um único caminho e quantidades fraccionadas (C.3) — **requer aprovação**.
3. Fila offline em IndexedDB em vez de `localStorage`, aviso para não terminar sessão com vendas pendentes (padrão Shopify).
4. Pesquisa em linha própria no tablet; filtros por baixo.
5. Retirar `user-scalable=no`.
6. Recibo: substituir `window.open` (bloqueado por bloqueadores de pop-up) por impressão em iframe.
7. Atalhos documentados no ecrã (F2/F4/F7/F9/Esc existem; a especificação antiga cita F8, que não existe).

---

## H. Roteiro priorizado

| # | Item | Tipo | Aprovação |
| :-: | :-- | :-- | :-- |
| 1 | Correcções críticas de autorização (feito) | Segurança | — |
| 2 | Scope fail-closed + teste de arquitectura (C.1) | Segurança | **Sim** |
| 3 | Modo suporte só para super admin (C.2) | Segurança | **Sim** |
| 4 | Preço/desconto autoritativos (C.4) | Integridade financeira | **Sim** |
| 5 | Caminho único de stock, dupla baixa, fraccionados (C.3) | Integridade de stock | **Sim** |
| 6 | Esquema de senhas temporárias (migração aditiva) | Fluxo quebrado | **Sim** (migração) |
| 7 | `APP_TIMEZONE=Africa/Maputo` | Configuração | Sim (dados existentes) |
| 8 | Migrar shell/layout para tokens de superfície | UI | Não |
| 9 | Migrar views restantes de `emerald` para `tenant-*` | UI | Não |
| 10 | Fundação i18n (`lang/pt`, `lang/en`, selector, locale por utilizador) | i18n | Não (sem migração se em `settings`) |
| 11 | Melhorias de POS 3–7 | UX | Não |

---

## Correcções à documentação existente

| Documento | Afirmação | Realidade |
| :-- | :-- | :-- |
| `08_POS_SPECIFICATION.md` | Offline em IndexedDB com Service Worker | Fila em `localStorage`; sincronização por polling em JS |
| `08_POS_SPECIFICATION.md` | F8 finaliza com M-Pesa | F8 não existe; F9 abre o checkout |
| `00_SYSTEM_STATUS…` | Saldo nunca alterado por UPDATE | `current_balance` é incrementado; `balance_after` regista o histórico |
| `00_SYSTEM_STATUS…` | Isolamento "inviolável" | Ver C.1; falhas críticas encontradas e corrigidas |
| `05_MULTI_TENANCY.md` | Identificação por subdomínio, sessão ou chave de API | Correcto, mas utilizador autenticado tem precedência e cabeçalhos só valem para anónimos/super admin |

---

## Implementação neste ramo

| Commit | Conteúdo |
| :-- | :-- |
| `e135d37` | Autorização de utilizadores por tenant, bloqueio de `super_admin`, lista branca de campos, correcção do crash de senha, listas de funcionários por tenant, cotações com permissões e bloqueio de dupla conversão |
| `f6e7480` | Idempotência do checkout POS; regras `exists` com tenant em finanças e consultas entre filiais |
| `3d1fd4a` | Tokens de marca centralizados; componentes, POS, topo e dashboard |

**Testes:** 232 → 250, todos verdes. Novos: `tests/Feature/Security/*` (14), `tests/Feature/Branding/*` (5).

**Teste de browser:** Chrome headless sobre base SQLite descartável; 2 tenants × 2 temas × 2 viewports × 2 páginas = 16 páginas, todas HTTP 200, sem erros de consola, sem overflow horizontal. Mobile (< 768 px) **não** foi testado.

**Não verificado:** comportamento em MySQL de produção (testes correm em SQLite); esquema real da tabela `temporary_passwords` em produção.
