# C13 — Auditoria de desempenho

Data: 2026-12-20. Base: HEAD `97ab995`.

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

### Estado dos achados de desempenho
- **PERF-04:** VERIFIED LOCALLY (`086f13d`).
- **PERF-01 a PERF-03 e PERF-05:** OPEN, sem alteração. Não foram feitas novas medições.

---

## Método
- **Ambiente:** MariaDB 10.11 descartável (`zbiz_conc`), PHP 8.4 CLI, `memory_limit` de 512M (o mesmo de `phpunit.xml`), portátil de desenvolvimento.
- **Sonda:** `C13PerfProbeTest`, fora do repositório. Um tenant com vendas com 2 itens espalhadas por 2 meses; pedidos HTTP internos do Laravel (kernel), sem servidor web.
- **Não foi feito nenhum teste de carga no servidor.**
- Os números servem para comparar volumes, não são previsões de produção.

## 1. Medições

### Relatório `/reports/sales-specialized` (período de 2 meses)
| Vendas no período | Tempo | Pico de memória | Consultas |
|---|---|---|---|
| 2 000 | 931 ms | 97 MB | ~38 |
| 5 000 | 2 280 ms | 168 MB | ~39 |
| 8 000 | 4 279 ms | 273 MB | ~39 |
| 20 000 | **erro fatal** | > 512 MB (esgotado durante a renderização da vista) | — |

Crescimento linear: cerca de **34 MB e 0,5 s por cada 1 000 vendas** no período. O número de consultas é estável (não é N+1), mas tudo é carregado e agregado em memória.

### Outras páginas (mesmo volume)
| Página | Tempo |
|---|---|
| `/sales` (paginada) | 32–37 ms |
| `/dashboard` | 48–96 ms (picos influenciados pelo mesmo processo) |

A memória máxima do PHP no alojamento é **desconhecida**: não foi consultada para não alterar nem sondar o ambiente. O valor por omissão do CLI local é 128M; com 128M, o relatório falharia por volta das 3 000 vendas no período.

## 2. Achados

### PERF-01 — Relatórios de vendas carregam todas as vendas em memória
- **Severidade:** High.
- **Evidência:**
  - `ReportController@salesReport` faz `->get()` das vendas com itens e agrega em PHP.
  - As vistas iteram tudo.
  - As medições acima.
- **Impacto:** um tenant com cerca de 300 vendas por dia esgota 512 MB num relatório de 2 meses. O pedido falha (erro 500) e prende um worker PHP durante segundos.
- **Recomendação:** agregação em SQL (`SUM`, `COUNT`, `GROUP BY` por dia, produto ou método); listagem paginada; limite máximo do período.
- **Teste necessário:** teste de volume (20 000 vendas) com limite de memória (por exemplo, < 128 MB) e totais iguais aos actuais.
- **Estado:** aberto.

### PERF-02 — Exportações síncronas em memória
- **Severidade:** Medium.
- **Evidência:** as classes em `app/Exports` usam `FromCollection`; não há filas (jobs vazios).
- **Recomendação:** `FromQuery` com `chunk`; com volume, exportação em fila e notificação.
- **Estado:** aberto.

### PERF-03 — Sem índices compostos por período
- **Severidade:** Medium. Ver DB-05.

### PERF-04 — `per_page` sem limite na API

> **Actualização (2026-12-20):** VERIFIED LOCALLY (`086f13d`): `per_page` limitado a 100 em 6 controladores da API (teste com `per_page=100000`). Servidor: **OPEN** (correcção não publicada).
- **Severidade:** Medium. Ver SEC-04: `per_page=100000` devolve tudo numa resposta.

### PERF-05 — Tudo síncrono
- **Severidade:** Low.
- **Evidência:** SMS, envio para a cloud e exportações correm dentro do pedido HTTP; não há worker de filas (no alojamento partilhado só existe cron).
- **Recomendação:** fila `database` processada pelo cron (`queue:work --stop-when-empty`) para SMS e exportações.

## 3. Cenários (hipóteses identificadas)

As estimativas abaixo **não são medições**. Usam as seguintes hipóteses:

| Hipótese | Valor |
|---|---|
| H1 — vendas por empresa por dia | 50 (pequena) a 300 (média) |
| H2 — itens por venda | 2–3 |
| H3 — pedidos por utilizador activo em hora de ponta | ~2 por minuto (POS) |
| H4 — utilizadores activos por empresa em ponta | 2 |
| H5 — tempo médio de pedido do POS e listas | 50–100 ms (medido em 32–96 ms localmente) |
| H6 — workers PHP no alojamento partilhado | desconhecido; tipicamente 10–30 processos com limite de CPU e I/O |

| Empresas activas | Pedidos/min em ponta (H3×H4) | Linhas `sales` por ano (H1) | Avaliação |
|---|---|---|---|
| 10 | ~40 | 180 mil – 1,1 M | Suportável no alojamento actual. Risco: relatórios de períodos longos (PERF-01) |
| 50 | ~200 | 0,9 – 5,5 M | Provável no limite do partilhado em ponta; os índices compostos (DB-05) tornam-se necessários |
| 100 | ~400 | 1,8 – 11 M | Exige VPS ou servidor dedicado, cache/sessões fora do ficheiro, filas e índices compostos |
| 500 | ~2 000 | 9 – 55 M | Exige infraestrutura dedicada (vários workers, base gerida, réplica para relatórios, observabilidade) |
| 1 000 | ~4 000 | 18 – 110 M | Exige arquitectura revista: réplica de leitura, particionamento ou arquivo histórico, filas dedicadas, CDN |

O limite real só se conhece com **um teste de carga num ambiente de staging igual à produção**. Até lá, os números de cima são ordens de grandeza.

## 4. Conclusão
Para um piloto com poucas empresas o desempenho do dia-a-dia é adequado. O primeiro limite real são os relatórios (PERF-01), que falham com volumes que uma empresa média atinge em meses. Deve ser corrigido antes de alargar a base de clientes.
