# ZBIZ+ — Roadmap para produção

Origem: auditoria C13 (2026-12-20), documentos em `agents/auditorias/`.

**Classificação actual:** **READY FOR INTERNAL TESTING** (reavaliada em 2026-12-20, depois da remediação local; ver `agents/C13-SECURITY-REASSESSMENT.md`).

**Actualização 2026-12-20:**
- **Corrigido localmente:** P0-2 a P0-5 (commits `e054b35`, `4ffdc39`, `086f13d`, `c324384`), mais os achados novos SEC-14 a SEC-17 e FUN-08 a FUN-10.
- **Sem push, sem deploy:** o servidor continua com as vulnerabilidades originais.
- **Fecho técnico (2026-12-20, `agents/FINAL-PILOT-READINESS.md`):**
  - SEC-18 corrigida (`732e0e8`, P1-15);
  - SEC-14 validada em browser real localmente (P0-11 parcial);
  - política de SEC-19 recomendada, a aguardar aprovação (P1-14; ver `agents/C13-SEC19-API-LICENSING-COMPATIBILITY.md`);
  - plano operacional executável em `agents/PILOT-OPERATIONS-PLAN.md`, não executado (P0-6, P0-7, P0-10).
- Os estados seguem a legenda dos documentos C13: OPEN, FIXED LOCALLY, VERIFIED LOCALLY, VERIFIED IN PRODUCTION, ACCEPTED RISK, NOT VERIFIED.

**Actualização 2026-12-21 — publicação em produção:**
- **P0-8 concluído:** commit `63013b2` publicado (46 ficheiros, migração `2026_12_23_100000_create_stock_reviews_table` executada, sem rollback, 34/34 verificações pós-publicação aprovadas).
- **P0-1 (contenção) ficou sem objecto** para os achados publicados e validados (SEC-01, SEC-18, SEC-04 nas rotas exercidas); os restantes publicados sem validação específica (SEC-02, SEC-03, SEC-09, SEC-14 a SEC-16) já não são a versão vulnerável, por isso a contenção por `.htaccess` deixou de fazer sentido.
- **P0-6 parcialmente avançado:** dois backups manuais do `release_guard` validados (`20261220-190131-63013b`, `20261220-194311-63013b`) e uma reposição de ensaio pontual (59/59 tabelas, 180/180 linhas) — mas a rotina diária com cron continua OPEN.
- **P0-10 parcialmente avançado:** PHP 8.3.38 e Percona 5.7.44-48 confirmados só de leitura; `TRUSTED_PROXIES`/IP real continua NOT VERIFIED (falta a confirmação no cPanel → Raw Access/Visitors).
- **P0-11 parcialmente avançado:** 34/34 verificações funcionais/segurança em produção (dentro de transacção revertida); falta a validação em browser real de SEC-14 no servidor.
- **P0-7 e P0-9 continuam OPEN**, sem alteração.
- **Classificação:** mantém-se READY FOR INTERNAL TESTING — ver `agents/C13-SECURITY-REASSESSMENT.md` e `agents/FINAL-PILOT-READINESS.md` §11.

**Esforço:** dias de um programador com conhecimento do projecto, incluindo testes. São estimativas, não compromissos.

**Regras:**
- Cada item tem um commit próprio e começa com um teste que falha.
- Os achados de segurança são confirmados por mutação.
- Não há deploy sem autorização e sem backup imediato.

## Fase P0 — Contenção e base mínima (antes de um piloto com dados reais)

| ID | Item | Achados | Depende de | Risco se adiado | Esforço | Estado (actualizado 2026-12-21) |
|---|---|---|---|---|---|---|
| P0-1 | Contenção temporária no servidor (bloquear `/api/v1/public/*` e a recuperação por SMS) | SEC-01, SEC-02 | autorização do dono | **Crítico** até 2026-12-20 | 0,1 d | **Sem objecto desde 2026-12-21** — SEC-01 publicado e VERIFIED IN PRODUCTION; SEC-02 publicado (não é a versão vulnerável, mesmo sem validação específica) |
| P0-2 | API pública: remover ou restringir campos + `throttle` | SEC-01 | — | Alto | 0,5 d | VERIFIED LOCALLY (`c324384`); **servidor: VERIFIED IN PRODUCTION (`63013b2`)** |
| P0-3 | OTP: tentativas máximas, invalidação, `hash_equals`, `throttle`, resposta neutra, normalização do telefone | SEC-02, SEC-09, FUN-06 | — | Alto | 1–1,5 d | VERIFIED LOCALLY (`e054b35`); **servidor: publicado (`63013b2`), não validado especificamente (exigiria SMS real)** |
| P0-4 | Toasts `x-text`; escape das mensagens | SEC-03, UX-01 | — | Alto | 0,5 d | VERIFIED LOCALLY (`4ffdc39`); **servidor: publicado (`63013b2`), não validado com payload real** |
| P0-5 | API v1: `permissions:` e `feature:`; `per_page` ≤ 100; teste de paridade web/API; teste de isolamento dos índices (M7) | SEC-04, ARC-04 | — | Alto | 1,5–2 d | VERIFIED LOCALLY nas 24 rotas (`086f13d`); **servidor: VERIFIED IN PRODUCTION nas 24 rotas exercidas (`63013b2`)**; módulos do resto da API → P1-14, ainda OPEN |
| P0-6 | Backups diários agendados, cópia fora do alojamento, verificação + ensaio de reposição | OPS-01, OPS-02 | resposta do fornecedor; cron confirmado | Alto | 1 d | **Parcialmente avançado:** dois backups manuais do `release_guard` validados (`20261220-190131-63013b`, `20261220-194311-63013b`) e uma reposição de ensaio pontual (59/59 tabelas, 180/180 linhas); **a rotina diária (cron, cópia externa, ensaio mensal) continua OPEN** — plano em `agents/PILOT-OPERATIONS-PLAN.md` §1–4 |
| P0-7 | Monitor de disponibilidade, rastreio de erros, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning` | OPS-03, OPS-04, SEC-12 | — | Alto | 0,5–1 d | OPEN; plano em `agents/PILOT-OPERATIONS-PLAN.md` §5–7 (não executado) |
| P0-8 | Publicar o C12-B + P0-2…P0-5 com o `release_guard` (keep/overlay do dono); verificar no servidor | continuidade | P0-2…P0-6, P0-9, P0-10 | Médio | 0,5 d | **CONCLUÍDO em 2026-12-21** (`63013b2`, 46 ficheiros, migração executada, sem rollback) |
| P0-9 | Chave httpSMS: o dono consulta o histórico do fornecedor e do telemóvel emissor; roda a chave por precaução; chave separada para desenvolvimento | SEC-17, OPS-07 | decisão e acesso do dono | Médio (possíveis SMS reais em testes; chave em claro em máquina de desenvolvimento) | 0,2 d (dono) | OPEN; a suite já não herda a chave (`fc61a91`); histórico do painel httpSMS continua NOT VERIFIED (não consultado nesta sessão) |
| P0-10 | Confirmar `TRUSTED_PROXIES` no servidor (sem expor valores) antes de publicar os limites por IP | SEC-01, SEC-02 | acesso de leitura autorizado | Médio (limites globais atrás de proxy) | 0,1 d | **Parcialmente avançado em 2026-12-21:** PHP 8.3.38, Percona 5.7.44-48, uma chamada de teste directa (REMOTE_ADDR real, sem cabeçalhos de encaminhamento) e leitura do log de acesso (origens públicas variadas, sem IP interno) confirmados só de leitura. **Não fechado:** um IPv6 do bloco publicado pela Cloudflare apareceu no log; falta confirmação da HostGator sobre uma eventual camada de proxy/CDN antes de marcar VERIFIED (`PILOT-OPERATIONS-PLAN.md` §9) |
| P0-11 | Validação em browser, depois da publicação: carrinhos de venda/encomenda/dívida com nome de produto com HTML; notificações | SEC-14, SEC-03 | P0-8 | Médio | 0,3 d | Local: VERIFIED LOCALLY em Chrome 153 real (4 páginas, controlo negativo detectado; `docs/C13-P0-SECURITY-FIXES.md` §8). **Servidor: parcialmente avançado** — 34/34 verificações funcionais/segurança em produção (transacção revertida) cobriram isolamento, API, POS/stock e permissões; a validação em browser real específica de SEC-14 no servidor publicado **continua NOT VERIFIED** |

**Total P0:** cerca de 6–7,5 dias (estimativa original).

**Restante em 2026-12-20:** cerca de 2,5–3,5 dias: P0-1 ou P0-8, P0-6, P0-7, P0-9 a P0-11. Inclui tempo do dono e do fornecedor.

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
| P1-14 | Paridade de módulos do plano (`feature:`) e de `CheckSubscriptionStatus` no resto da API v1 (produtos, categorias, movimentos, vendas, relatórios, utilizadores) | SEC-19, ARC-04 | decisão do dono (muda licenças dos clientes API); P1-1 | Médio | 1–1,5 d. **Recomendado: opção B** (paridade com a web; sem clientes conhecidos afectados); sincronização offline depois da expiração em decisão separada |
| P1-15 | API pública: deixar de aceitar `X-Tenant-ID` numérico (só slug/subdomínio) ou adesão explícita a montra pública | SEC-18 | decisão do dono | Baixo | 0,5–1 d. **VERIFIED LOCALLY** (`732e0e8`): a API pública só aceita slug, subdomínio ou utilizador |
| P1-16 | Recuperação por e-mail com resposta neutra | SEC-20 | — | Baixo | 0,5 d |
| P1-17 | Testes de browser mínimos (carrinhos, notificações, POS) | SEC-14, TST | autorização para instalar ferramenta | Médio | 1–2 d |

**Total P1:** cerca de 15–20 dias (original) + 3–5 dias (P1-14 a P1-17, acrescentados em 2026-12-20).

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
| P2-8 | CSP (continua OPEN depois de SEC-03/SEC-14) | SEC-03, SEC-14 | P0-4 | 2–3 d |
| P2-9 | Teste de carga em staging; plano de capacidade (VPS) | PERF | ambiente de staging | 2–3 d |
| P2-10 | RPO ≤ 1 h, RTO ≤ 2 h ensaiados | OPS | P1-3 | 1–2 d |
| P2-11 | Polimento de UX (modais de confirmação, acessibilidade, estados vazios) | UX-04/05/06 | — | 2–3 d |
| P2-12 | Cobertura medida (pcov) e testes das verticais | TST | autorização para instalar | 2–3 d |

**Total P2:** cerca de 26–38 dias.

**Saída:** GENERAL COMMERCIAL PRODUCTION.

## Dependências principais

**Actualizado em 2026-12-21: P0-8 (publicação) está concluído.** O diagrama original (até 2026-12-20) mantém-se como registo; a leitura actual é a seguinte:

```
P0-2..P0-5 (correcções) ── VERIFIED LOCALLY ──┐
P0-6 (backups + reposição verificada) ─────────┤
P0-7 (monitorização, logs) ────────────────────┤
P0-10 (TRUSTED_PROXIES confirmado) ────────────┼──► P0-8 (publicação autorizada) ──► P0-11 (browser) ──► PILOTO
P0-9 (chave SMS: histórico + rotação) ─────────┘
P0-1 (contenção) ── era necessária só enquanto P0-8 não acontecia; SEM OBJECTO desde 2026-12-21
P1-1 (CI SQLite + MariaDB) ──► P1-2 (dependências) ──► deploy de vendor/
P1-1 ──► P1-14 (paridade de módulos na API)
P0-6 ──► P1-3 (motor) ──► P2-4 (FK/NOT NULL) ──► P2-10
P1-4 (anulação) ──► P2-1 (devoluções)
```

**Estado real em 2026-12-21:** P0-8 ✅ concluído. P0-2, P0-5 ✅ VERIFIED IN PRODUCTION (nas rotas exercidas). P0-3, P0-4 publicados, não validados especificamente. P0-6, P0-10, P0-11 parcialmente avançados (ver tabela acima). P0-7, P0-9 continuam OPEN. **A entrada em CONTROLLED PILOT continua a exigir P0-6 (rotina), P0-7, P0-9, P0-10 (confirmação de IP) e P0-11 (browser no servidor) completos**, mais a decisão de SEC-19.

## Decisões que pertencem ao dono
1. Autorizar a contenção temporária no servidor (P0-1).
2. Política fiscal de anulação de vendas (P1-4).
3. Transferências de stock: implementar ou retirar do plano (P1-7).
4. Unicidade de e-mail global ou por empresa (DB-04).
5. Migração do motor com o fornecedor (P1-3) e orçamento para monitorização ou VPS.
6. Autorização para descarregar dependências (P1-2, P2-12) e para fazer deploy.
7. Chave httpSMS: verificar o histórico no fornecedor e decidir a rotação (P0-9).
8. Paridade de módulos e de subscrição na API (P1-14, opção B recomendada) e sincronização de vendas offline registadas antes da expiração (`C13-SEC19-API-LICENSING-COMPATIBILITY.md` §5). A forma de identificar empresas na API pública (P1-15) foi resolvida por slug ou subdomínio (`732e0e8`).
9. Execução do plano operacional (`PILOT-OPERATIONS-PLAN.md`): acesso SSH, `SYNC_MODE=manual`, serviços externos de monitorização, `.env` dos logs.
