# Identidade do Tenant, Design Tokens e Temas

**Actualizado:** 2026-12-19

## 1. Hierarquia de configuração

| Nível | O que define | Onde vive | Estado |
| :-- | :-- | :-- | :-- |
| Plataforma ZBIZ+ | Marca ZBIZ+ (verde `brand-*`), páginas públicas, login | `tailwind.config.js` → `brand`, vistas `public`/`auth` | Implementado |
| Sector (`business_type`) | Cor por omissão quando o tenant não escolhe | `tenant_theme()` em `app/Helpers/tenancy.php` | Implementado |
| Tenant | Cor primária, logótipo | `tenants.settings.primary_color`, `tenants.settings.logo_path` | Implementado |
| Filial | Sem identidade própria; herda o tenant | — | Decisão: não implementar |
| Utilizador | Tema claro/escuro | `localStorage['zb_theme']` por dispositivo | Parcial |

Cores por omissão do sector: farmácia `#10b981`, restaurante `#f97316`, reprografia `#8b5cf6`, serviços `#14b8a6`, retalho `#0ea5e9`. O verde **não** é imposto a todos os tenants.

Não foi adicionada identidade por filial: aumentaria a complexidade sem pedido de negócio, e documentos fiscais pertencem à empresa.

## 2. Fluxo

1. O administrador grava a cor em **Definições** (`AdminController::updateSettings`, validação `^#[0-9a-fA-F]{6}$`).
2. Em cada pedido, `IdentifyTenant` resolve o tenant; `tenant_theme()` lê `settings`.
3. `resources/views/partials/brand-tokens.blade.php` chama `brand_color_tokens()` e emite variáveis CSS no `<head>`.
4. Classes Tailwind `tenant-*` e as classes legadas `.tenant-*` lêem essas variáveis.

Não há cache: a cor é lida da linha do tenant em cada pedido, por isso a mudança é imediata e não há invalidação a gerir. O isolamento vem do tenant resolvido; o teste `TenantBrandTokensTest` confirma que dois tenants nunca recebem a cor um do outro.

## 3. Tokens

### Marca (derivados do tenant)

| Variável CSS | Tailwind | Uso |
| :-- | :-- | :-- |
| `--brand-primary-rgb` | `bg-tenant`, `ring-tenant`, `border-tenant`, `bg-tenant/10` | Acção primária, estado seleccionado, foco |
| `--brand-primary-hover-rgb` | `hover:bg-tenant-hover` | Hover da acção primária |
| `--brand-on-primary-rgb` | `text-tenant-contrast` | Texto/ícone **sobre** `bg-tenant` |
| `--brand-ink-rgb` | `text-tenant-ink` | Marca usada **como texto** (ícones, links) |

`brand_color_tokens()` calcula:
- `on_primary`: preto ou branco, o que tiver maior contraste WCAG com a cor.
- `ink`: a cor ajustada até atingir 4,5:1 sobre branco (tema claro) e sobre `slate-900` (tema escuro).

Exemplos verificados:

| Cor do tenant | Texto no botão | Ink no tema escuro |
| :-- | :-- | :-- |
| Azul `#1d4ed8` | branco | `97 131 228` |
| Bordeaux `#7f1d1d` | branco | `178 119 119` |
| Amarelo `#facc15` | escuro | inalterado |
| Esmeralda `#10b981` | escuro (branco teria 2,5:1) | inalterado |

### Estado (fixos, independentes da marca)

| Variável | Tailwind | Significado |
| :-- | :-- | :-- |
| `--status-success-rgb` | `status-success` | sucesso, em stock, caixa com sobra |
| `--status-warning-rgb` | `status-warning` | aviso |
| `--status-danger-rgb` | `status-danger` | erro, falta, stock baixo |
| `--status-info-rgb` | `status-info` | informação |

Regra: **uma cor de estado nunca deriva da marca.** Um tenant com marca vermelha continua a ver avisos de erro distinguíveis.

## 4. Regras para quem escreve views

- Acção principal: `<x-ui.button>` ou `bg-tenant hover:bg-tenant-hover text-tenant-contrast`. Nunca `text-white` sobre `bg-tenant`.
- Ícone ou link de marca: `text-tenant-ink`.
- Foco de campo: `focus:ring-tenant focus:border-tenant`.
- Valores monetários e totais: texto neutro (`text-slate-900 dark:text-white`).
- Estado (online, livre, stock, falta/sobra): manter as cores semânticas.
- Não usar `emerald-*` para significar "marca".

## 5. Temas claro e escuro

**Estado actual:** a shell é escura por construção; o modo claro remapeia classes escuras com cerca de 196 regras `!important` em `resources/css/legacy-app.css`. A preferência é guardada só no browser.

**Precedência recomendada (não implementada):**
1. Preferência do utilizador (servidor, segue o utilizador entre dispositivos).
2. Tema por omissão do tenant.
3. `prefers-color-scheme` do sistema.

O script de pré-carregamento no `<head>` já evita o "flash" de tema errado; deve passar a ler o valor do servidor emitido na página.

## 6. Cobertura actual

| Superfície | Tokens de marca |
| :-- | :-- |
| Componentes `x-ui` | Sim |
| POS (todas as partes) | Sim |
| Barra superior | Sim |
| Atalhos do dashboard | Sim |
| Menu lateral (estado activo) | Sim (via `$theme`) |
| Gráfico do dashboard | Sim (via `$theme`) |
| Outras ~120 views | Não, ainda com `emerald-*` fixo |
