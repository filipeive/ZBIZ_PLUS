# C13 — Avaliação de prontidão para produção

Data: 2026-12-20.

**Base local:** HEAD `97ab995` (`feature/security-data-integrity`, 58 commits à frente de `main`, sem push).

**Servidor:** `c28ad5b` + 2 alterações do dono, em https://zbizplus.online.

**Documentos de suporte** (nesta pasta):
- `C13-CONTINUITY-AUDIT.md`
- `C13-ARCHITECTURE-AUDIT.md`
- `C13-SECURITY-AUDIT.md`
- `C13-FUNCTIONAL-AUDIT.md`
- `C13-TEST-COVERAGE-AUDIT.md`
- `C13-DATABASE-AUDIT.md`
- `C13-PERFORMANCE-AUDIT.md`
- `C13-OPERATIONS-AUDIT.md`
- `C13-UX-AUDIT.md`

Roadmap: `agents/ROADMAP-PRODUCTION.md`.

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

O estado no servidor publicado em 2026-12-20 (`c28ad5b` + alterações do dono) **não mudou nesse momento**. Nenhuma correcção tinha sido publicada nessa data; a secção seguinte regista a publicação ocorrida em 2026-12-21.

## Actualização — publicação em produção (2026-12-21)

**HEAD local e do servidor:** commit `63013b2` (ramo `feature/security-data-integrity`), publicado em produção em 2026-12-21. **Sem push para o GitHub.**

**Resumo da publicação:** 46 ficheiros enviados; migração `2026_12_23_100000_create_stock_reviews_table` executada (71 migrações aplicadas no total, 0 pendentes); sem rollback (0 falhas no processo); `welcome.blade.php` e `AdminController.php` preservados (alterações do dono intocadas); `vendor/` não actualizado (composer.lock inalterado). Detalhe completo: `agents/FINAL-PILOT-READINESS.md` e `docs/C13-P0-SECURITY-FIXES.md`.

**Validação pós-publicação:** 34/34 verificações aprovadas, executadas dentro de uma transacção de base de dados revertida no final (`DB::beginTransaction()` / `DB::rollBack()`), com confirmação prévia de que todas as tabelas usam o motor InnoDB. Cobriu: páginas/rotas, autenticação/permissões, isolamento multi-tenant, API pública + API v1, sincronização POS/offline, stock (incluindo concorrência e stock insuficiente), criação/consulta de `pending_stock_review`, resolução de revisões de stock, e ausência de erros HTTP/integridade das funcionalidades existentes. CSRF foi validado em separado, através do formulário de login real (fora da transacção revertida). Efeitos não destrutivos: 2 linhas ERROR no log, geradas por um teste controlado de stock insuficiente; alguns IDs auto-incrementais foram consumidos e não reutilizados.

**Backups de produção:** dois backups `release_guard` (`PHP_BACKUP`) executados e validados nesta sequência — `20261220-190131-63013b` (antes do envio de ficheiros) e `20261220-194311-63013b` (imediatamente antes da publicação final). Ambos validados por `gzip -t`, confirmação da linha `Dump completed` e verificação de sha256 contra o manifesto gerado no servidor; 59/59 tabelas presentes em ambos. Foi feita uma reposição de ensaio (restore drill) do primeiro backup numa instância MariaDB local descartável, com resultado 59/59 tabelas e 180/180 linhas idênticas às de produção. Esta reposição é uma prova pontual, não a reposição mensal recorrente prevista em `agents/PILOT-OPERATIONS-PLAN.md` §4, que continua por instalar como rotina.

**Por achado, distinção entre "validado em produção" e "publicado mas ainda sem validação específica em produção":**
| Achado | Estado |
|---|---|
| SEC-01 (API pública) | **VERIFIED IN PRODUCTION** — pedido externo não autenticado confirmado sem exposição de dados sensíveis |
| SEC-18 (enumeração por ID) | **VERIFIED IN PRODUCTION** — pedido externo com `X-Tenant-ID: 1` devolveu 404 |
| SEC-04 (permissões/módulos na API v1) | **VERIFIED IN PRODUCTION** nas rotas exercidas pela validação (24 rotas); módulos no resto da API fora do âmbito desta validação |
| SEC-02, SEC-09 (OTP) | Publicado (`63013b2`); **não validado especificamente em produção** nesta sessão (exigiria enviar SMS reais, não autorizado) |
| SEC-03 (XSS armazenado) | Publicado (`63013b2`); **não validado especificamente em produção** com payload real |
| SEC-14 | Publicado (`63013b2`); validação em browser real foi feita em ambiente local (Chrome headless), **não ainda repetida contra o servidor publicado** |
| SEC-15, SEC-16 | Publicado (`63013b2`); **não validado especificamente em produção** |
| SEC-05 a SEC-08, SEC-10 a SEC-12, SEC-19, SEC-20 | **Sem alteração nesta publicação** — continuam OPEN, tanto localmente como no servidor |

**Bloqueadores P0 ainda OPEN após a publicação:** backup diário agendado fora do alojamento (ainda não instalado como rotina — P0-5/P0-6), monitorização de disponibilidade e rastreio de erros (P0-6), rotação de logs, decisão sobre a chave SMS (histórico/rotação — não verificado nesta sessão), confirmação definitiva de como o alojamento entrega o IP real do cliente para o rate limiting (documentado como hipótese razoável em `agents/PILOT-OPERATIONS-PLAN.md` §9, não confirmado com o fornecedor), e a decisão de política de paridade API/licenciamento (SEC-19, análise em `agents/C13-SEC19-API-LICENSING-COMPATIBILITY.md`, sem decisão do dono).

### Classificação após a publicação: mantém-se **READY FOR INTERNAL TESTING**

**Porquê não sobe, apesar da publicação de 2026-12-21:**
1. **As correcções SEC-01 a SEC-04, SEC-09, SEC-14 a SEC-16 e FUN-10 foram publicadas** (commit `63013b2`), mas só SEC-01, SEC-18 e SEC-04 (nas rotas exercidas) têm validação específica confirmada em produção; as restantes estão publicadas mas ainda **não validadas em produção** (ver tabela por achado acima).
2. **Os bloqueadores operacionais P0 continuam abertos:** backup diário agendado fora do alojamento como rotina (houve um backup manual e uma reposição de ensaio pontual, não a rotina), monitorização e alertas, rotação de logs.
3. **Há decisões pendentes:** rotação/histórico da chave SMS, confirmação de `TRUSTED_PROXIES`/IP real com o fornecedor, paridade de módulos na API (SEC-19).
4. **Os testes não substituem toda a validação no servidor:** a validação em produção desta sessão (34/34, em transacção revertida) cobriu páginas, rotas, permissões, isolamento, API, POS/stock e revisões de stock, mas não cobriu OTP real por SMS, XSS com payload real, nem SEC-14/15/16 especificamente; a suite local (802 SQLite / 806 MariaDB) continua a não provar por si só a segurança em produção.

### Bloqueadores P0 (§4), estado actual (actualizado 2026-12-21)
| # | Item | Estado local | Servidor |
|---|---|---|---|
| 1 | API pública | VERIFIED LOCALLY (`c324384`) | **VERIFIED IN PRODUCTION** (`63013b2`) |
| 2 | OTP, limites, normalização | VERIFIED LOCALLY (`e054b35`) | Publicado (`63013b2`); não validado especificamente em produção (exigiria SMS real) |
| 3 | Notificações `x-text` | VERIFIED LOCALLY (`4ffdc39`) | Publicado (`63013b2`); não validado especificamente em produção |
| 4 | Permissões na API v1 | VERIFIED LOCALLY nas 24 rotas (`086f13d`); módulos no resto da API OPEN | **VERIFIED IN PRODUCTION** nas 24 rotas exercidas (`63013b2`); módulos no resto da API continuam OPEN |
| 5 | Backup externo + reposição verificada | Reposição de ensaio feita (59/59 tabelas, 180/180 linhas, ambiente local descartável) | Dois backups manuais validados (`20261220-190131-63013b`, `20261220-194311-63013b`); **rotina diária agendada ainda OPEN** |
| 6 | Monitorização, erros, rotação de logs | OPEN | OPEN |
| 7 | Publicação controlada (C12-B + correcções) | — | **CONCLUÍDO em 2026-12-21** (`63013b2`, 46 ficheiros, migração executada, sem rollback, 34/34 verificações) |

**A passagem a CONTROLLED PILOT continua a exigir os itens 5 e 6** (rotina de backup diário e monitorização/alertas/rotação de logs ainda não configurados — ver `agents/PILOT-OPERATIONS-PLAN.md`), a validação em produção dos achados ainda marcados "publicado, não validado" acima, e as decisões pendentes (chave SMS, `TRUSTED_PROXIES`, SEC-19).

---

## 1. Classificação

> ## **READY FOR INTERNAL TESTING**
> Passa a **READY FOR CONTROLLED PILOT** quando os 7 bloqueadores P0 (§4) estiverem fechados e verificados.

### Fundamentação
1. **Há quatro vulnerabilidades High confirmadas por teste**, três delas activas no servidor publicado, porque os ficheiros são idênticos entre `c28ad5b` e o HEAD:
   - **SEC-01:** qualquer visitante anónimo obtém os contactos de qualquer empresa e o preço de custo e stock dos seus produtos.
   - **SEC-02:** a recuperação de palavra-passe por SMS permite adivinhar o OTP sem limite, o que dá tomada de conta.
   - **SEC-03:** XSS armazenado que pode atingir o super admin em modo suporte.
   - **SEC-04:** está no código local e no servidor.
   
   Com dados reais de clientes, estes problemas não são aceitáveis nem num piloto.
2. **Não há backup agendado nem confirmado** (OPS-01), nem monitorização (OPS-03). Um piloto com dados financeiros reais sem backup verificado não é controlado.
3. **As correcções e o C12-B ainda não foram publicados.**
4. O resto (dependências, motor EOL, relatórios em memória, eliminação física de vendas, funcionalidades vendidas sem interface) bloqueia o **lançamento comercial**, mas não um piloto pequeno e acompanhado.

**Comparação com o C12:** o C12 classificou o sistema como "piloto controlado". A classificação **desce** porque o C13 testou superfícies que as fases anteriores não cobriam (API pública, recuperação por SMS, saída HTML, autorização da API) e encontrou falhas confirmadas. **Não houve regressão do código:** houve mais evidência.

A classificação não se baseia no número de testes (702 passam): as mutações M6 e M7 mostram que a suite não cobre as áreas vulneráveis.

## 2. Estado por dimensão

| Dimensão | Estado | Principal razão |
|---|---|---|
| Técnico / continuidade | Bom | histórico limpo; C12-B local por publicar; documentação actualizada |
| Arquitectura | Razoável | monólito adequado; API sem autorização; relatórios em memória |
| Segurança | **Insuficiente** | 4 High confirmadas (SEC-01 a SEC-04), dependências desactualizadas (SEC-05) |
| Funcional | Razoável para operação diária | sem devoluções nem inventário físico; eliminação física de vendas; transferências vendidas sem interface |
| Base de dados | Razoável | DECIMAL e transacções bem feitos; FKs e `NOT NULL` em falta; motor EOL |
| Testes | Bom no núcleo, fraco nas áreas vulneráveis | sem CI; M6/M7 sobrevivem |
| Desempenho | Suficiente para poucos clientes | relatório falha com 20 000 vendas no período |
| Operações / infraestrutura | **Insuficiente** | sem backup agendado, monitorização nem alertas |
| UX | Razoável | 10 ecrãs com estilos partidos; `x-html` |

## 3. Riscos comerciais
| Risco | Origem | Consequência |
|---|---|---|
| Fuga de dados entre clientes | SEC-01, SEC-04 | perda de confiança; obrigações legais de protecção de dados |
| Tomada de conta | SEC-02, SEC-03 | fraude, alteração de dados financeiros |
| Perda de dados | OPS-01/02 | perda de histórico financeiro sem recuperação |
| Não conformidade fiscal | FUN-01, FUN-02 | séries de facturas com buracos ou duplicados |
| Cliente paga por funcionalidade inexistente | FUN-03 | reclamações, reembolsos |
| Cobrança manual de subscrições | FUN-05 | custo operacional; atrasos de pagamento |
| Falhas visíveis com volume | PERF-01 | relatórios indisponíveis para os melhores clientes |
| Software sem correcções de segurança | SEC-05, motor EOL | exposição crescente a vulnerabilidades públicas |

## 4. Bloqueadores

### P0 — antes de qualquer piloto com dados reais
| # | Item | Achados | Esforço estimado |
|---|---|---|---|
| 1 | Conter a API pública (desactivar ou restringir campos e limitar pedidos) | SEC-01 | 0,5 dia |
| 2 | Limite de tentativas e invalidação do OTP; `throttle` nas rotas; resposta neutra; corrigir a normalização do telefone | SEC-02, SEC-09, FUN-06 | 1–1,5 dias |
| 3 | `x-text` nas notificações e escape das mensagens | SEC-03, UX-01 | 0,5 dia |
| 4 | Permissões e módulos do plano em todas as rotas API v1; limite de `per_page`; teste de paridade | SEC-04, ARC-04 | 1,5–2 dias |
| 5 | Backup diário agendado fora do alojamento + uma reposição verificada | OPS-01, OPS-02 | 1 dia + confirmação do fornecedor |
| 6 | Monitor de disponibilidade + rastreio de erros + rotação dos logs | OPS-03, OPS-04 | 0,5–1 dia |
| 7 | Publicar (com autorização) o C12-B e as correcções P0, com o procedimento `release_guard` | continuidade | 0,5 dia |

### P1 — antes do lançamento comercial limitado
- Actualização das dependências (SEC-05) com o primeiro deploy de `vendor/` (OPS-05).
- Migração para MariaDB 10.11 (DB).
- Anulação em vez de eliminação de vendas (FUN-01, DB-06), com decisão fiscal.
- Unicidade do número de factura (FUN-02, DB-03).
- Relatórios em SQL (PERF-01).
- Transferências de stock ou retirada do plano (FUN-03).
- Webhooks e `demo-login` (SEC-06, SEC-07); uploads (SEC-08).
- Um único caminho de pagamento de dívida (ARC-02).
- CI.
- Estilos partidos (UX-03).

### P2 — antes da produção comercial geral
- Devoluções e inventário físico (FUN-07).
- Pagamento da subscrição por M-Pesa (FUN-05).
- FKs e `NOT NULL` em `tenant_id` (DB-01).
- Índices compostos (DB-05).
- Filas (PERF-05).
- Contexto de tenant em jobs (ARC-05).
- Teste de carga em staging.
- RPO ≤ 1 h.

## 5. Plano de contenção imediato
**Proposto em 2026-12-20; nada tinha sido executado até essa data.** Nota de 2026-12-21: com a publicação de `63013b2`, os itens 1 a 3 abaixo (contenção de SEC-01, SEC-02, SEC-03 por `.htaccess`/processo) ficaram **sem objecto**, porque as correcções de código já estão publicadas e, no caso de SEC-01, validadas em produção. O item 4 (SEC-04) mantém-se parcialmente relevante apenas para os módulos da API ainda não cobertos pela correcção publicada.

Enquanto as correcções P0 não forem publicadas, o dono pode reduzir a exposição **sem alterar o código**:
1. **SEC-01:** pedir ao fornecedor, ou fazer no `.htaccess`, um bloqueio de `^/api/v1/public/` (nenhuma vista usa estas rotas).
2. **SEC-02:** bloquear temporariamente `POST /forgot-password` e `/forgot-password/verify-otp` (`.htaccess`). A reposição faz-se pelo administrador do tenant ou pelo dono.
3. **SEC-03:** pedir aos administradores dos tenants que não usem nomes com HTML; o super admin evita o modo suporte em tenants desconhecidos até à correcção.
4. **SEC-04:** sem contenção barata (a API é usada pelos clientes desktop e mobile); prioridade na correcção.
5. Rever os logs de acesso do alojamento para pedidos a `/api/v1/public/*` e `forgot-password`, para avaliar se houve exploração.

Cada uma destas acções altera o ambiente alojado e **exige a autorização do dono**.

## 6. Condições para subir de nível
| Nível | Condições |
|---|---|
| CONTROLLED PILOT | P0 fechados, com testes de regressão que matam M6/M7, publicados e verificados no servidor; backup verificado; monitor activo; até cerca de 5 empresas acompanhadas, com acordo escrito de piloto |
| LIMITED COMMERCIAL LAUNCH | P1 fechados; CI verde; motor suportado; `composer audit` sem High/Critical aplicáveis; 30 dias de piloto sem incidentes S1 |
| GENERAL COMMERCIAL PRODUCTION | P2 fechados; teste de carga; RPO ≤ 1 h e RTO ≤ 2 h ensaiados; procedimento de incidentes testado |
