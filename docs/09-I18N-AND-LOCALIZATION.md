# Internacionalização e Localização

**Actualizado:** 2026-12-22 · **Estado geral: PARTIALLY IMPLEMENTED** (passos 1–2 feitos; passo 3 em curso)

## 1. Estado verificado

| Item | Situação |
| :-- | :-- |
| Ficheiros de tradução | `lang/pt` e `lang/en` com `auth.php`, `passwords.php` e `validation.php` (passo 1) |
| Views com `__()` / `@lang` | 5 de 198 (migração das views pendente) |
| Locale por omissão | `pt` (`config/app.php`), corrigido no passo 1 |
| Mensagens de validação | Em PT por omissão (`lang/pt/validation.php`); `en` tem a base do framework |
| Selector de idioma | No perfil (`profile/edit`), via `POST /locale`; middleware `SetLocale` aplica (passo 2) |
| Fuso horário | `UTC` fixo em `config/app.php`; Moçambique é UTC+2 |
| Moeda | `tenants.currency` existe; as views escrevem "MT" à mão |
| Formato numérico | 515 chamadas `number_format(…, ',', '.')`; componente `x-ui.money` existe mas é pouco usado |

Consequência: um ecrã português pode mostrar erros de validação em inglês.

## 2. Princípios

- Português (`pt`) é o idioma por omissão.
- Dados de negócio (nomes de produtos, clientes, fornecedores, descrições, referências) **nunca** são traduzidos.
- Idioma, moeda, fuso, formato de data e separadores são definições **independentes**. Mudar o idioma não altera a moeda nem o formato fiscal.

## 3. Arquitectura proposta

### Precedência do idioma
1. Preferência do utilizador.
2. Idioma por omissão do tenant.
3. `config('app.locale')` = `pt`.

### Armazenamento
Sem migração: `users` pode ganhar a chave numa coluna JSON existente, ou usar `tenants.settings.locale` para o tenant. Se for preciso uma coluna `users.locale`, é aditiva e nula.

### Aplicação
Um middleware `SetLocale` após `IdentifyTenant` chama `app()->setLocale()` e `Carbon::setLocale()`. O fuso do tenant (`settings.timezone`, por omissão `Africa/Maputo`) é aplicado à apresentação.

### Chaves de tradução
- Ficheiros por domínio: `lang/pt/pos.php`, `lang/pt/sales.php`, `lang/pt/common.php`, e os equivalentes em `lang/en`.
- Chaves descritivas: `__('pos.checkout.total_due')`.
- JavaScript (POS, Alpine): exportar as chaves necessárias para um objecto `window.i18n` na view, em vez de texto fixo no script. **Nota (2026-12-22):** no ecrã principal do POS as strings em Alpine (`x-text`, estados online/offline, rótulos) foram migradas com `{{ __('pos....') }}` embebido no markup/atributos; `partials/scripts.blade.php` (toasts/alertas em JS puro) ainda usa texto fixo e será tratado via `window.i18n`.
- Validação: copiar `validation.php` do framework para `lang/pt` e traduzir.

### Formatação
- Moeda e números pelo componente `x-ui.money`, que lê moeda e separadores do tenant.
- Datas por um helper que aplica fuso e formato do tenant. **Feito (idioma) 2026-12-22:** `localized_date($date, $preset)` em `app/Helpers/dates.php` (`isoFormat` no locale activo). Fuso do tenant ainda por aplicar.

## 4. Ordem de execução recomendada

1. ~~`lang/pt/validation.php` e `APP_LOCALE=pt` — elimina mistura de idiomas imediatamente.~~ **Feito (2026-12-21).**
2. ~~Middleware `SetLocale` e selector no perfil.~~ **Feito (2026-12-21):** `SetLocale` no grupo web (após `IdentifyTenant`), precedência sessão → `users.locale` → `tenants.settings['locale']` → `config`; selector em `profile/edit` + rota pública `POST /locale`; idiomas em `config('app.supported_locales')`.
3. Migração por módulo. **Em curso (2026-12-22):** feitos layout/menus (`partials/sidebar.blade.php` + `layouts/app.blade.php` → `nav.php`/`layout.php`), a barra superior (`partials/topbar.blade.php` → `topbar.php`), o dashboard (`dashboard/index.blade.php` → `dashboard.php`) e o **ecrã principal do POS** (`pos/index.blade.php` + `partials/{header,catalog,cart,mobile-nav}` → `pos.php`) os **modais do POS** (`partials/{checkout,customer,table,shift,offline-review}-modal` → secções checkout/customer/table/shift/offline de `pos.php`) e os **scripts JS do POS** (`partials/scripts.blade.php` → secção `js` de `pos.php`, exposta via `const POS_I18N = @json(__('pos.js'))`; interpolações por tokens `:name`/`:count`/… substituídos no JS) e os **recibos impressos** (`pos/receipt`, `pos/shift-receipt` → `lang/{pt,en}/pos_receipt.php`). **Recibos seguem a língua do tenant** (decisão do dono), não a da UI: helper `tenant_document_locale($tenant)` (`tenants.settings['locale']` → `config('app.locale')`, ignora sessão/utilizador) + `app()->setLocale(...)` no topo de cada recibo. **Listagens:** lote 1 `products/index.blade.php` → `products.php`; lote 2 `customers/index.blade.php` → `customers.php`; lote 3 `sales/index.blade.php` → `sales.php` (métodos de pagamento + fallbacks traduzidos; dados e `number_format` mantidos); lote 4 `debts/index.blade.php` → `debts.php` (estado/tipo/fallbacks traduzidos; dados mantidos); lote 5 `orders/index.blade.php` → `orders.php` (estado/prioridade/fallbacks traduzidos; `status_text`/`priority_text` do modelo mantidos); lote 6 `quotations/index.blade.php` → `quotations.php` (estados/IVA/validade traduzidos; dados mantidos); lote 7 `categories/index.blade.php` → `categories.php` (inclui modal + 28 rótulos de ícones na subsecção `icons`); lote 8 `suppliers/index.blade.php` → `suppliers.php` (toggle/badges/fallbacks traduzidos; dados mantidos); lote 9 `expenses/index.blade.php` → `expenses.php` (999 linhas: listagem + 2 modais + mini-modal + strings JS e métodos de pagamento); lote 10 `users/index.blade.php` → `users.php` (modos utilizadores/funcionários por ternário; modal de eliminação); lote 11 `branches/index.blade.php` → `branches.php`; lote 12 `cash-shifts/index.blade.php` → `cash_shifts.php` (turnos/fecho Z: filtros, stat-cards, cartões e tabela, badges, `trans_choice` para venda(s); `number_format`/datas/`$s->difference` mantidos); lote 13 `stock_movements/index.blade.php` → `stock_movements.php` (lista + modal Novo Ajuste; badges de tipo via ternário partilhado; opções de filtro plural vs modal singular com chaves distintas; `number_format`/Carbon/`un` mantidos); lote 14 `stock_reviews/index.blade.php` → `stock_reviews.php` (revisões de vendas offline: stat-cards, separadores de estado, tabela, formulário de regularização; `$resolutions`/razões/nomes mantidos); lote 15 `notifications/index.blade.php` → `notifications.php` (central de notificações: cabeçalho, banner, separadores, lista, tabela de validade e 4 strings JS de toast/confirm via `{{ __() }}`); lote 16 `branch-product-inquiries/index.blade.php` → `branch_product_inquiries.php` (consultas entre filiais: formulário, filtros, tabela, badges, **aria-labels/title traduzidos**, `confirm()` e estados vazios ramificados; dados da consulta mantidos); lote 17 `finances/index.blade.php` (691 linhas) → `finances.php` (livro-razão: cabeçalho, KPIs colapsáveis, grelha de contas CRUD com `match()` e `confirm()`, tabela do livro-razão e 3 modais com ternários `x-text`; `number_format`/datas/`$manualTransactionTypes` mantidos); lote 18 `restaurant/tables/index.blade.php` → `restaurant_tables.php` (mapa de mesas: métricas, filtros, grelha com badges de estado por array, painel de pedido ativo, modal); lote 19 `restaurant/kitchen/index.blade.php` → `restaurant_kitchen.php` (KDS: badge AO VIVO, auto-refresh, métricas, filtros, grelha de comandas, botões de transição de estado; accessors do pedido mantidos); lote 20 `settings/index.blade.php` (901 linhas) → `settings.php` (162 regras; **última listagem de UI**: 7 separadores — Empresa/Marca, Faturação/Fiscal, POS/Comercial, RBAC, Segurança, Backups SQL, Sincronização Cloud — incl. ternários `x-text`, `confirm()`, string JS `js_test_error`, splits à volta de `<strong>`/`<code>`; URL de endpoint e slug mantidos como dados). **Decisões (user "o mais lógico"):** PDFs de `documents/templates/*` seguem a língua do tenant (`tenant_document_locale`); `owner/*` fica fora desta ronda. **Passo 3 (listagens de UI) concluído** — a seguir: templates PDF (`documents/templates/*`, língua do tenant), depois relatórios. **Templates PDF (língua do tenant via `tenant_document_locale($tenant)` no topo):** lote 21 `rent-contract-pdf.blade.php` → `rent_contract.php` (contrato de arrendamento; prosa jurídica dividida à volta de `<strong>{{ $contract[...] }}</strong>` por cláusula; `MT`/`number_format`/data `d/m/Y` mantidos). `documents/templates/index.blade.php` é a UI de gestão (`@extends layouts.app`) → locale da UI, não aqui. Lote 22 `cash_shift_a4.blade.php` → `cash_shift_pdf.php` (relatório A4 de fecho; recebe `$shift` → `$shift->tenant`). **Gotcha Blade:** usar bloco `@php\n app()->setLocale(...);\n@endphp` (não o `@php(...)` inline) quando o ficheiro já tem um bloco `@php…@endphp` — o passe de blocos empareja o 1.º `@php` com o 1.º `@endphp` e engole o HTML. Lote 23 `invoice_pdf.blade.php` (394 linhas) → `invoice_pdf.php` (49 regras; fatura A4 DomPDF, `$tenant` no compact, bloco setLocale no topo; accessors/`MT`/`number_format`/`ucfirst(payment_method)` mantidos). Lote 24 `quotation_pdf.blade.php` (387 linhas) → `quotation_pdf.php` (45 regras; cotação A4, estrutura análoga à fatura; `$quotation->status`/`MT`/`number_format` mantidos). Lote 25 `physical-receipt-book.blade.php` (359 linhas) → `receipt_book.php` (25 regras; livro de recibos estático de preenchimento manual; só o chrome traduzido — nomes/moradas/montantes/meses de amostra fixos mantidos como dados). **Os 5 templates PDF de impressão estão feitos.** Lote 26 `documents/templates/index.blade.php` (401 linhas, `@extends layouts.app` → locale da UI) → `document_templates.php` (72 regras; galeria de 6 cartões + formulário de definições de identidade/IVA/bancos/termos; nomes de banco/carteira por omissão mantidos como dados). **Pasta `documents/templates/` concluída.** **Relatórios em curso** (`resources/views/reports/*`, ~19 ficheiros, seguem a locale da UI; os de estilo-documento — tax-iva-pdf/pdf/excel — a verificar caso-a-caso quanto à língua do tenant): lote 27 `reports/customer_profitability.blade.php` (66 linhas) → **novo ficheiro partilhado** `lang/{pt,en}/reports.php` (secção `common` para vocabulário repetido entre tabelas + secção por relatório; estendido a cada lote). Lote 28 exportações `reports/pdf.blade.php` + `reports/excel.blade.php` (secção `export`): **decisão de locale** — exportações internas de gestão seguem a locale da UI (renderizadas no pedido web, sem `setLocale`), ao contrário dos documentos de cliente em `documents/templates/*`; a exportação Excel real é a classe PHP `ReportExport.php` (cabeçalhos PT fixos, seguimento à parte). Lote 29 `reports/inventory.blade.php` (secção `inventory` + barra de ação de topo partilhada movida para `common`: `reports_center`/`print_pdf`/`print_title`). Lote 30 `reports/monthly_sales.blade.php` (secção `monthly_sales`; toggle Ver/Ocultar Métricas + "Métricas Consolidadas" → `common`; label do dataset do gráfico Chart.js traduzido no JS via `{{ __() }}`). Lote 31 `reports/daily_sales.blade.php` (secção `daily_sales`; filtros de data `date_from`/`date_to`/`filter_period` + `metrics_period` → `common`; label do gráfico de linha no JS; nome do dia da semana fica em `->locale('pt_BR')` — localização de datas Carbon pendente à parte). Lote 32 `reports/sales_by_product.blade.php` (layout Bootstrap; secção `sales_by_product`; `back`/`filter`/`export`/`total`/`total_revenue`/`filters_period` → `common`; label e prefixo do tooltip do gráfico traduzidos no JS; "Detalhes por Produto" ancorado ao ícone `fa-table` para não casar o comentário HTML). **Regra:** guardar `&` como texto simples nos ficheiros de idioma (o `{{ }}` escapa-o); usar `&amp;` só com saída não escapada. A localização de datas (Carbon) ainda está pendente — ver §4.4.
4. Teste de cobertura. **Feito (2026-12-21), base:** `tests/Feature/I18n/TranslationCoverageTest.php` garante paridade de chaves pt/en por ficheiro e resolução por locale; estender a cada módulo migrado.

## 5. Como adicionar um idioma

1. Copiar `lang/pt` para `lang/<código>`.
2. Traduzir os valores, sem alterar as chaves.
3. Adicionar o código à lista de idiomas suportados na configuração.
4. Correr o teste de cobertura de traduções.
