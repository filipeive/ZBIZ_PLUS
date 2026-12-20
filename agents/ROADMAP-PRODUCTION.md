# ZBIZ+ — Roadmap para produção

Origem: auditoria C13 (2026-12-20), documentos em `agents/auditorias/`.

**Classificação actual:** **READY FOR INTERNAL TESTING**.

**Esforço:** dias de um programador com conhecimento do projecto, incluindo testes. São estimativas, não compromissos.

**Regras:**
- Cada item tem um commit próprio e começa com um teste que falha.
- Os achados de segurança são confirmados por mutação.
- Não há deploy sem autorização e sem backup imediato.

## Fase P0 — Contenção e base mínima (antes de um piloto com dados reais)

| ID | Item | Achados | Depende de | Risco se adiado | Esforço |
|---|---|---|---|---|---|
| P0-1 | Contenção temporária no servidor (bloquear `/api/v1/public/*` e a recuperação por SMS) | SEC-01, SEC-02 | autorização do dono | **Crítico:** fuga e tomada de conta activas | 0,1 d |
| P0-2 | API pública: remover ou restringir campos + `throttle` | SEC-01 | — | Alto | 0,5 d |
| P0-3 | OTP: tentativas máximas, invalidação, `hash_equals`, `throttle`, resposta neutra, normalização do telefone | SEC-02, SEC-09, FUN-06 | — | Alto | 1–1,5 d |
| P0-4 | Toasts `x-text`; escape das mensagens | SEC-03, UX-01 | — | Alto | 0,5 d |
| P0-5 | API v1: `permissions:` e `feature:`; `per_page` ≤ 100; teste de paridade web/API; teste de isolamento dos índices (M7) | SEC-04, ARC-04 | — | Alto | 1,5–2 d |
| P0-6 | Backups diários agendados, cópia fora do alojamento, verificação + ensaio de reposição | OPS-01, OPS-02 | resposta do fornecedor; cron confirmado | Alto | 1 d |
| P0-7 | Monitor de disponibilidade, rastreio de erros, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning` | OPS-03, OPS-04, SEC-12 | — | Alto | 0,5–1 d |
| P0-8 | Publicar o C12-B + P0-2…P0-5 com o `release_guard` (keep/overlay do dono); verificar no servidor | continuidade | P0-2…P0-6 | Médio | 0,5 d |

**Total P0:** cerca de 6–7,5 dias.

**Saída:** CONTROLLED PILOT.

## Fase P1 — Antes do lançamento comercial limitado

| ID | Item | Achados | Depende de | Risco se adiado | Esforço |
|---|---|---|---|---|---|
| P1-1 | CI (SQLite + MariaDB) a cada push | TST | — | Médio | 0,5–1 d |
| P1-2 | Actualização das dependências (Laravel ≥ 12.68, phpspreadsheet, dompdf, excel), com o primeiro deploy de `vendor/` | SEC-05, OPS-05 | P1-1; autorização para descarregar pacotes | Alto | 1,5–2 d |
| P1-3 | Migração do motor para MariaDB 10.11 (fornecedor), com o plano C12-B | DB | P0-6 | Alto | 1 d + fornecedor |
| P1-4 | Anulação de vendas em vez de eliminação (decisão fiscal do dono) | FUN-01, DB-06 | decisão do dono | Alto (fiscal) | 2–3 d |
| P1-5 | Número de factura: atribuído pelo servidor na sincronização + índice único | FUN-02, DB-03 | leitura de duplicados no servidor | Médio | 1–1,5 d |
| P1-6 | Relatórios de vendas com agregação SQL + teste de volume | PERF-01, ARC-01, DB-09 | — | Alto | 2–3 d |
| P1-7 | Transferências de stock: interface e rotas, ou retirar do plano | FUN-03, UX-08 | decisão do dono | Alto (comercial) | 0,5 d (retirar) / 3 d (implementar) |
| P1-8 | Webhooks inúteis removidos; `demo-login` restrito ao ambiente | SEC-06, SEC-07 | — | Médio | 0,5 d |
| P1-9 | Uploads: sem SVG; recibos no disco privado com rota autorizada | SEC-08 | — | Médio | 1–1,5 d |
| P1-10 | Pagamento de dívida por um único caminho; remover `markAsPaid` | ARC-02, ARC-03 | — | Médio | 1,5 d |
| P1-11 | Vencimento automático de dívidas (comando agendado) | FUN-04 | P0-6 (cron) | Médio | 0,5 d |
| P1-12 | Ecrãs com classes Bootstrap; rotas inexistentes nas vistas; smoke de vistas | UX-03, UX-07, ARC-03 | — | Médio | 1,5–2 d |
| P1-13 | Procedimento de incidentes escrito e ensaiado | OPS-06 | P0-7 | Médio | 0,5 d |

**Total P1:** cerca de 15–20 dias.

**Saída:** LIMITED COMMERCIAL LAUNCH (com 30 dias de piloto sem incidentes S1).

## Fase P2 — Antes da produção comercial geral

| ID | Item | Achados | Depende de | Esforço |
|---|---|---|---|---|
| P2-1 | Devoluções / notas de crédito | FUN-07 | P1-4 | 4–6 d |
| P2-2 | Inventário físico (contagem e ajuste com motivo) | FUN-07 | — | 3–4 d |
| P2-3 | Pagamento da subscrição por M-Pesa de ponta a ponta (sandbox → produção) | FUN-05 | credenciais de sandbox | 3–4 d |
| P2-4 | `tenant_id NOT NULL` + FKs (dados verificados e corrigidos antes) | DB-01, DB-02, ARC-06 | P1-3, P0-6 | 3–5 d |
| P2-5 | Índices compostos `(tenant_id, data)` com `EXPLAIN` antes e depois | DB-05 | — | 1 d |
| P2-6 | Filas (SMS, exportações) com o cron; exportações `FromQuery` | PERF-02, PERF-05 | — | 2–3 d |
| P2-7 | Contexto de tenant obrigatório em jobs e comandos | ARC-05 | P2-6 | 1 d |
| P2-8 | CSP | SEC-03 | P0-4 | 2–3 d |
| P2-9 | Teste de carga em staging; plano de capacidade (VPS) | PERF | ambiente de staging | 2–3 d |
| P2-10 | RPO ≤ 1 h, RTO ≤ 2 h ensaiados | OPS | P1-3 | 1–2 d |
| P2-11 | Polimento de UX (modais de confirmação, acessibilidade, estados vazios) | UX-04/05/06 | — | 2–3 d |
| P2-12 | Cobertura medida (pcov) e testes das verticais | TST | autorização para instalar | 2–3 d |

**Total P2:** cerca de 26–38 dias.

**Saída:** GENERAL COMMERCIAL PRODUCTION.

## Dependências principais
```
P0-1 (contenção) ──► P0-2..P0-5 (correcções) ──┐
P0-6 (backups) ─────────────────────────────────┼──► P0-8 (deploy) ──► PILOTO
P0-7 (monitorização) ───────────────────────────┘
P1-1 (CI) ──► P1-2 (dependências) ──► deploy de vendor/
P0-6 ──► P1-3 (motor) ──► P2-4 (FK/NOT NULL) ──► P2-10
P1-4 (anulação) ──► P2-1 (devoluções)
```

## Decisões que pertencem ao dono
1. Autorizar a contenção temporária no servidor (P0-1).
2. Política fiscal de anulação de vendas (P1-4).
3. Transferências de stock: implementar ou retirar do plano (P1-7).
4. Unicidade de e-mail global ou por empresa (DB-04).
5. Migração do motor com o fornecedor (P1-3) e orçamento para monitorização ou VPS.
6. Autorização para descarregar dependências (P1-2, P2-12) e para fazer deploy.
