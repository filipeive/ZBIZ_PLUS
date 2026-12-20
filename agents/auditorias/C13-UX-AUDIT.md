# C13 — Auditoria de UX

Data: 2026-12-20. Base: HEAD `97ab995`. Âmbito: melhorias concretas sem redesenho.

**Método:** análise estática das 201 vistas Blade (contagens com `grep`), comparação das classes usadas com o CSS publicado no servidor e leitura dos fluxos principais.

**Não foi feito teste com utilizadores nem em dispositivos reais.**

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

### Estado dos achados de UX
- **UX-01:** VERIFIED LOCALLY (`4ffdc39`).
- **Carrinhos:** escape dos nomes de produtos (SEC-14, `ecec98f`). Visualmente igual para nomes sem HTML; validação em browser NOT VERIFIED.
- **Pesquisa global:** passa a mostrar só as secções permitidas ao papel (`38e3233`); os produtos e as categorias inactivos deixam de aparecer (`43f3d9c`).
- **API pública:** deixa de devolver os contactos da empresa (alteração do contrato, sem consumidores conhecidos).
- **UX-02 a UX-09:** OPEN, sem alteração.

---

## 1. Indicadores

| Indicador | Valor |
|---|---|
| Vistas Blade | 201 |
| Vistas com estado vazio (`@forelse`/`@empty`) | 54 |
| `<img>` sem `alt` | 18 |
| Botões só com ícone, sem `aria-label`/`title` | 20 |
| `confirm()` nativo | 27 |
| `alert()` nativo | 5 (`orders/create`, `debts/create`) |
| Vistas com classes Bootstrap (não existentes no CSS) | 10 |

## 2. Achados

### UX-01 — Mensagens de notificação interpretam HTML

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`4ffdc39`): mensagens com `x-text`; o texto visível não muda (nenhuma mensagem usava HTML de propósito). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** High. É a vertente de interface de SEC-03.
- **Recomendação:** `x-text` em `partials/toasts.blade.php:39`. Visualmente não muda nada.

### UX-02 — Relatórios falham com volume (erro 500 sem explicação)
- **Severidade:** High. Ver PERF-01.
- **Recomendação:**
  - período por omissão curto (mês corrente);
  - aviso quando o período é longo;
  - mensagem clara em vez do 500.

### UX-03 — Ecrãs com classes Bootstrap sem estilo
- **Severidade:** Medium.
- **Evidência:**
  - `reports/customer_profitability`, `reports/comparison_specialized`, `reports/period_comparison`, `reports/sales_by_product`
  - `debts/statement-a4`, `debts/partials/create_modal`, `debts/partials/edit_modal`, `debts/payment-receipt-a4`
  - `stock_movements/edit`, `sales/edit`
  
  Usam `btn`, `badge-success`, `row`/`col-*`, que não existem no CSS Tailwind publicado (`badge-success` ausente em `app-laOT2FBO.css`).
- **Impacto:** botões e grelhas sem estilo; aspecto quebrado em ecrãs financeiros.
- **Recomendação:** substituir pelas classes já usadas no resto da aplicação (como no C12-B).
- **Teste necessário:** comparar as classes das vistas com o CSS gerado (script simples na CI).

### UX-04 — Confirmações e avisos nativos do browser
- **Severidade:** Low.
- **Evidência:** 27 `confirm()` e 5 `alert()`.
- **Impacto:** inconsistência visual; no mobile o texto é truncado; acções destrutivas (eliminar venda) confirmadas com uma caixa genérica.
- **Recomendação:** um componente de modal de confirmação Alpine reutilizável, começando pelas acções destrutivas (eliminar venda, dívida, produto).

### UX-05 — Acessibilidade básica
- **Severidade:** Low.
- **Recomendação:** `alt` nas 18 imagens (logótipos: nome da empresa); `aria-label` nos 20 botões só com ícone (POS: remover item, quantidade +/−).

### UX-06 — Estados vazios em falta
- **Severidade:** Low.
- **Evidência:** 54 de 201 vistas tratam listas vazias; as restantes listas mostram uma tabela vazia sem orientação.
- **Recomendação:** mensagem e acção ("Ainda não há produtos — Criar produto") nas listas principais: produtos, clientes, dívidas, despesas.

### UX-07 — Ligações para rotas inexistentes
- **Severidade:** Medium.
- **Evidência:** o modal de dívidas refere `debts.mark-as-paid`; a vista de consulta de stock entre filiais refere rotas que não existem (ARC-03).
- **Impacto:** erro ao abrir o ecrã ou a acção.
- **Recomendação:** remover ou ligar; um teste de smoke de vistas.

### UX-08 — Funcionalidades visíveis no plano mas sem ecrã
- **Severidade:** Medium (confiança).
- **Evidência:** transferências de stock (FUN-03).
- **Recomendação:** esconder da página de planos até existir, ou implementar.

### UX-09 — Revisão de stock offline (C12-B)
- **Severidade:** Informational.
- **Evidência:** existe o ecrã de revisão, com motivo obrigatório, indicador na lista de vendas e secção separada nos relatórios.
- **Recomendação:** validar com utilizadores reais no piloto; contador na navegação.
- **Estado:** não publicado.

## 3. Prioridade
1. UX-01 e UX-02: segurança e falha visível.
2. UX-03 e UX-07: ecrãs partidos.
3. UX-08.
4. UX-04, UX-05, UX-06: polimento.
