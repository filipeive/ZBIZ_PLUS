# ZBIZ+ — Prontidão final para o piloto controlado

**Data:** 2026-12-20; actualizado em 2026-12-21 depois da publicação em produção.

**Ramo:** `feature/security-data-integrity`, HEAD de código `63013b2` (inclui o commit documental `63013b2`, que sucede `732e0e8`). Não está no remoto.

**Servidor:** publicado em `63013b2` em 2026-12-21 (46 ficheiros, migração `2026_12_23_100000_create_stock_reviews_table` executada, sem rollback), substituindo `c28ad5b` + as duas alterações do dono. As alterações do dono (`welcome.blade.php`, `AdminController.php`) foram **preservadas** na publicação. Ver §1 para o estado por achado — **nem todas as correcções têm validação específica em produção**, apenas as marcadas "VERIFIED IN PRODUCTION".

**Classificação actual:** **READY FOR INTERNAL TESTING**.
- **Código:** publicado em produção.
- **Entrada no piloto:** a publicação (P0-8, §14) está concluída; continuam pendentes os bloqueadores operacionais (backup diário em rotina, monitorização, chave SMS, `TRUSTED_PROXIES`) e a decisão sobre SEC-19 — ver §11.

**Documentos de detalhe:**
- `docs/C13-P0-SECURITY-FIXES.md` (cada correcção, §0–8);
- `agents/C13-SECURITY-REASSESSMENT.md`;
- `agents/C13-SEC19-API-LICENSING-COMPATIBILITY.md`;
- `agents/PILOT-OPERATIONS-PLAN.md`;
- `agents/ROADMAP-PRODUCTION.md`;
- `agents/auditorias/C13-*.md`.

## 1. Estado de segurança

| ID | Achado | Gravidade | Local | Servidor | Evidência |
|---|---|---|---|---|---|
| SEC-01 | API pública expunha contactos, custos, stock e fornecedor | High | VERIFIED LOCALLY | **VERIFIED IN PRODUCTION** (`63013b2`, 2026-12-21) | `c324384`; 19 testes, 15 falham contra o código anterior; 3 mutações detectadas |
| SEC-02 | OTP por SMS sem limite de tentativas | High | VERIFIED LOCALLY | Publicado (`63013b2`); não validado especificamente em produção (exigiria SMS real) | `e054b35`; 22 testes, 13 falham contra o código anterior |
| SEC-03 | XSS nas notificações (toasts) | High | VERIFIED LOCALLY + browser (toast em vendas) | Publicado (`63013b2`); não validado com payload real em produção | `4ffdc39`; 12 testes; Chrome real |
| SEC-04 | API v1 sem permissões nas leituras | High | VERIFIED LOCALLY | **VERIFIED IN PRODUCTION** nas 24 rotas exercidas na validação pós-publicação (`63013b2`) | `086f13d`; 37 testes; versão antiga → 17 falhas |
| SEC-09 | Abuso de SMS e enumeração por telefone | Medium | VERIFIED LOCALLY | Publicado (`63013b2`); não validado especificamente em produção | `e054b35` |
| SEC-14 | XSS nos carrinhos (venda, encomenda, dívida) | High | **VERIFIED LOCALLY (browser real)** | Publicado (`63013b2`); validação em browser real **ainda não repetida no servidor** (P0-11) | `ecec98f`; 5 testes; Chrome 153: 0 execuções, controlo negativo detectado (§6) |
| SEC-15 | Pesquisa web sem verificação de permissões | Medium | VERIFIED LOCALLY | Publicado (`63013b2`); não validado especificamente em produção | `38e3233` |
| SEC-16 | IDOR: `markAsRead` sem verificar o dono | Low | VERIFIED LOCALLY | Publicado (`63013b2`); não validado especificamente em produção | `086f13d` |
| SEC-17 / OPS-07 | Suite podia herdar a chave SMS real | Medium | VERIFIED LOCALLY (suite) | — | `fc61a91`; histórico: NOT VERIFIED (§9) |
| **SEC-18** | Enumeração de empresas por ID sequencial na API pública | Low | **VERIFIED LOCALLY** | **VERIFIED IN PRODUCTION**: pedido externo com `X-Tenant-ID: 1` devolveu 404 (`63013b2`) | **`732e0e8`**; 11 testes, 5 falham contra o código anterior; mutação detectada |
| **SEC-19** | Módulos do plano e subscrição no resto da API v1 | Medium | **OPEN; política recomendada (opção B), por aprovar** | OPEN; sem alteração nesta publicação; decisão do dono por tomar | `C13-SEC19-API-LICENSING-COMPATIBILITY.md` |
| SEC-20 | Recuperação por e-mail revela se o e-mail existe | Low | OPEN | OPEN | P1-16 |
| SEC-05 | Dependências desactualizadas (Laravel 12.20, phpspreadsheet, dompdf) | High | OPEN | OPEN | P1-2 (exige descarregar pacotes) |
| SEC-06 | Webhooks sem autenticação | Medium | OPEN | OPEN | P1-8 |
| SEC-07 | `demo-login` | Medium | OPEN | OPEN | P1-8 |
| SEC-08 | Uploads (SVG, recibos públicos) | Medium | OPEN | OPEN | P1-9 |
| SEC-10–12 | Salários de todos os tenants em memória; `orderBy` vindo do pedido; telefones completos nos logs de SMS | Low | OPEN | OPEN | P1/P2 |
| CSP | Sem Content-Security-Policy | — | OPEN | OPEN | P2-8 |

**Isolamento multi-tenant:**
- Nenhuma alteração desta fase o enfraquece.
- A SEC-18 restringe a API pública e deixa o `IdentifyTenant` igual para o resto da aplicação.
- Os testes de multi-tenancy e de segurança continuam verdes.

## 2. Estado funcional
- **Corrigido localmente:**
  - FUN-06 (normalização de números de Moçambique);
  - FUN-08/FUN-09 (relações inexistentes em dívidas e encomendas na API, que davam 500);
  - FUN-10 (pesquisa de categorias por `is_active`, que dava 500 em MariaDB);
  - C12-B: revisão de stock para vendas POS offline sem stock (`9539132`), com migração aditiva.
- **Abertos, sem bloquear o piloto:**
  - anulação de vendas (FUN-01, decisão fiscal);
  - numeração de facturas na sincronização (FUN-02);
  - transferências de stock (FUN-03);
  - vencimento automático de dívidas (FUN-04);
  - M-Pesa de ponta a ponta (FUN-05);
  - devoluções e inventário (FUN-07).
  
  Todos vão para P1/P2 (§12).

## 3. Compatibilidade desktop e mobile
- **Desktop (Electron, `desktop/main.js`) e mobile (WebView Android):** carregam a interface web por `loadURL`/`loadUrl` e usam sessão e CSRF como o browser. **Nenhuma correcção desta fase muda o contrato que usam.**
  - A SEC-18 só afecta quem identifica empresas por `X-Tenant-ID` na API pública, e nenhum cliente o faz.
  - A SEC-04 só afecta clientes da API v1 com token; nenhum foi encontrado.
- **POS offline (`pos/sync-offline`):** sem alterações nesta fase.
  - Com a subscrição expirada recebe 403 e **mantém** a fila no dispositivo.
  - Não avisa o operador. Fica como recomendação em `C13-SEC19-…` §5, por decisão separada.
- **Instalação local offline (`api/sync/*`):** sem alterações. Usa a chave de licença, não a API v1.

## 4. Estado da API

| Grupo | Autenticação | Permissões | Módulo do plano | Subscrição | Limite |
|---|---|---|---|---|---|
| `api/v1/public/*` | nenhuma | — | — | só empresas `active`/`trial` com licença não suspensa | 30/min por IP |
| `api/v1/*` (autenticadas) | Sanctum (30 dias) | **todas as rotas** (`086f13d`) | dívidas e pesquisa de produtos, clientes e funcionários; **resto em falta (SEC-19)** | **não verificada (SEC-19)** | — |
| `api/*` do grupo web (`api/search`, `api/notifications`, `api/dashboard/*`) | sessão | sim | por secção | sim | — |
| `api/sync/*` | chave de licença | — | — | licença utilizável | 30/min |
| `api/webhooks/*` | `VerifyMpesaWebhook` (M-Pesa); **nenhuma** nos outros dois (SEC-06) | — | — | — | — |

**Contrato da API pública (alterações desta fase):**
- `business/info` devolve só `name`, `slug`, `business_type`, `currency`;
- produtos e categorias seguem listas fechadas;
- a empresa é identificada por `X-Tenant-Slug` ou pelo subdomínio, e o ID numérico deixa de funcionar.

## 5. Testes

| Execução | Resultado |
|---|---|
| Suite completa, SQLite (`php artisan test`) | **813 passam, 4 ignorados** (dependem de MariaDB) |
| Suite completa, MariaDB 10.11.14 descartável (modo Percona: `explicit_defaults_for_timestamp=0`) | **817 passam, 0 falhas** |
| Testes novos desta fase de fecho | 11 (`C13PublicTenantEnumerationTest`) |
| Regressões | nenhuma |

- **Nota MariaDB:** a primeira execução falhou num teste novo por causa do próprio teste, não do código (§7 do documento técnico). Foi corrigido e confirmado nos dois motores.
- **Base de dados:** nenhum teste usou a base de desenvolvimento `zbiz_plus_db`.

## 6. Validação em browser
- **Ambiente:** Chrome 153 real, sem cabeça, conduzido pelo DevTools Protocol, sem instalar nada.
- **Servidor:** isolado em `127.0.0.1:8099`, sobre uma base SQLite descartável.
- **Procedimento:**
  - login real pelo formulário;
  - três nomes de produto maliciosos (`<img onerror>`, `<svg onload>`, `</td><script>`) adicionados em 4 páginas pelas funções da própria página.

| Página | Vistas actuais | Vistas anteriores (controlo) |
|---|---|---|
| `sales/create` (+ toast) | 0 execuções, 0 elementos injectados, nomes como texto | JavaScript executado; `<img>`/`<svg>`/`<script>` injectados |
| `orders/create` | idem | executado |
| `orders/{id}/edit` (renderização inicial) | idem | executado |
| `debts/create` | idem | executado |

- As capturas de ecrã ficaram na pasta temporária da sessão.
- **Falta** a mesma verificação no servidor depois da publicação (P0-11).

## 7. Backup e recuperação
- **Estado em 2026-12-20:** plano pronto e executável; nada configurado.
- **Actualização 2026-12-21:** dois backups manuais do `release_guard` (`PHP_BACKUP`) foram executados antes das etapas da publicação — `20261220-190131-63013b` (antes do envio de ficheiros) e `20261220-194311-63013b` (imediatamente antes da publicação final). Ambos validados por `gzip -t`, confirmação da linha `Dump completed` e sha256 contra o manifesto gerado no servidor; 59/59 tabelas presentes. Foi feita **uma reposição de ensaio** do primeiro backup numa instância MariaDB local descartável: 59/59 tabelas e 180/180 linhas idênticas às de produção, sem diferenças. **Isto é uma prova pontual, ligada à publicação — não é ainda a rotina diária de backup com cron, cópia externa e ensaio mensal** descrita abaixo, que continua por instalar (P0-6).
- Ver `PILOT-OPERATIONS-PLAN.md` §1–4 para o plano da rotina ainda não configurada.
- **Script diário:** `mysqldump --single-transaction` + `gzip -9`, com estas verificações:
  - `gzip -t`, tamanho, número de tabelas, `Dump completed`;
  - contagens e somas por tenant para comparar na reposição;
  - sha256;
  - retenção de 7 dias e um batimento para o alerta.
- **Cópia externa:** o PC do dono puxa os ficheiros por `rsync` (SSH) todos os dias, verifica o sha256, guarda 30 dias em disco encriptado.
- **Ensaio de reposição:** mensal, numa MariaDB descartável. O `diff` das contagens tem de vir vazio e o tempo é o RTO.
- **Pré-requisitos:** SSH/terminal do cPanel; caminho do PHP; política de backups da HostGator; quota.
- **Backup do deploy:** o `release_guard` já faz um dump verificado antes de cada deploy (testado no servidor no C12).

## 8. Monitorização
- **Estado:** **estratégia definida; nenhum serviço configurado.** Ver `PILOT-OPERATIONS-PLAN.md` §5–7.
- **Disponibilidade:** monitor externo gratuito para `/up`, `/login` (com `_token`), `/api/health`, certificado TLS e domínio. Alerta após 2 falhas (cerca de 10 min).
- **Falhas:**
  - `MAILTO` no cron do backup;
  - batimento de backup e de cron (Healthchecks.io);
  - resumo diário de `ERROR`/`CRITICAL` dos logs.
- **Logs:** `LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=14`, `LOG_LEVEL=warning`.
- **Rastreio de erros em tempo real:** P1, porque precisa de um pacote novo.

## 9. Chave SMS (httpSMS)

| O quê | Pode confirmar-se localmente? | Resultado |
|---|---|---|
| A suite já não usa a chave | sim | `phpunit.xml` força `HTTPSMS_KEY`/`HTTPSMS_API_KEY` vazias (`fc61a91`); `TestSuiteSmsSafetyTest` falha se voltarem |
| O `.env` local tem uma chave real | sim (sem ler o valor) | `HTTPSMS_KEY` definida (67 caracteres); `HTTPSMS_FROM` definido |
| A chave local é igual à de produção | não | só o dono, comparando no painel ou no `.env` do servidor sem os mostrar |
| Foram enviados SMS reais pelos testes (2026-09-16 a `fc61a91`) | **não** | a suite regista no canal `null` e as tabelas `sms_logs` dos testes são apagadas |
| Um servidor local que leia este `.env` envia SMS reais | sim | ao usar a recuperação por telefone, o pré-registo ou a consola do dono |

**O que exige o painel httpSMS (ou o telemóvel emissor):**
- histórico de mensagens enviadas entre 2026-09-16 e 2026-12-20;
- procurar destinos de teste (`849998877` e outros números dos testes) e textos de OTP ou pré-registo;
- a caixa de enviadas do telemóvel Android associado ao httpSMS é uma segunda fonte.

**Procedimento recomendado de rotação** (🔒, só com autorização):
1. Consultar o histórico acima e registar o resultado, sem números completos.
2. No painel httpSMS, gerar uma chave nova. A antiga deixa de ser válida, por isso o servidor deixa de enviar SMS até ao passo 3: fazê-lo numa janela curta.
3. No `.env` do servidor, alterar **só** `HTTPSMS_KEY`, pelo File Manager do cPanel, e depois `php artisan config:clear`.
4. Verificar com **um** SMS controlado, para o telemóvel do dono (recuperação da conta do próprio dono), e confirmar no painel.
5. No `.env` local, deixar `HTTPSMS_KEY` vazia. O `SmsService` regista um aviso e não envia nada.
   - Para testar SMS em desenvolvimento: uma conta httpSMS separada, com outro telemóvel e uma chave própria.
6. Registar a data da rotação em `docs/SECURITY-CREDENTIAL-ROTATION.md`.

**Separação entre desenvolvimento e produção:**
- produção: só no `.env` do servidor;
- desenvolvimento: vazia, ou uma chave própria;
- suite: sempre vazia (já garantido).

## 10. Riscos aceites para o piloto (propostos, a confirmar pelo dono)

| Risco | Porque é aceitável no piloto | Mitigação |
|---|---|---|
| SEC-19: API v1 sem módulos nem subscrição | os clientes do piloto usam web, desktop e mobile (sessão), não a API v1; as empresas do piloto estão activas | revogar os tokens de qualquer empresa suspensa; P1-14 antes do lançamento comercial |
| SEC-05: dependências atrasadas | sem exploração conhecida no uso do piloto; a actualização precisa de deploy de `vendor/`, ainda não exercitado | P1-2 com janela e rollback |
| SEC-06/07/08 | superfície limitada; sem dados de terceiros no piloto | P1-8, P1-9 |
| SEC-20 | só revela se um e-mail existe | P1-16 |
| Sem CSP | o escape foi corrigido e validado em browser | P2-8 |
| Percona 5.7 fora de suporte | suite e esquema compatíveis; backups verificados | P1-3 |
| Vendas offline retidas depois da expiração | a fila não se perde; o piloto tem subscrições activas | `C13-SEC19-…` §5 |
| CGNAT: limites por IP partilhados | o controlo principal é por telefone e OTP | vigiar respostas 429 |
| Rastreio de erros só diário | volume do piloto pequeno | P1 |

## 11. Bloqueadores ainda existentes

**Todos exigem autorização ou acção do dono; nenhum exige mais código para o piloto.**
1. ~~**Publicação** (P0-8).~~ **CONCLUÍDO em 2026-12-21** (`63013b2`, 46 ficheiros, migração executada, 34/34 verificações aprovadas, sem rollback). Nota: SEC-02, SEC-03, SEC-09, SEC-14, SEC-15 e SEC-16 estão publicados mas **sem validação específica em produção** (ver §1) — a contenção P0-1 deixou de ter objecto para SEC-01 (validado em produção), mas a ausência de validação específica dos restantes não é, por si só, razão para reactivar a contenção, já que o código publicado é o mesmo testado localmente.
2. **Backups diários, com cópia externa e uma reposição verificada em rotina** (P0-6). Uma reposição de ensaio pontual já foi feita ligada à publicação (§7); falta instalar a rotina.
3. **Monitor de disponibilidade e alertas; logs `daily`/`warning`** (P0-7). Continua OPEN, sem configuração.
4. **Chave SMS:** consultar o histórico e rodar a chave (P0-9). Continua NOT VERIFIED — não foi consultado o painel httpSMS nesta sessão.
5. **IP real do cliente / `TRUSTED_PROXIES`:** confirmação só de leitura (P0-10). **Parcialmente validado em 2026-12-21** — chamada de teste directa confirmou `REMOTE_ADDR` real e ausência de cabeçalhos de encaminhamento; o log de acesso mostrou origens públicas variadas, sem IP interno. **Não fechado:** um IPv6 do bloco publicado pela Cloudflare (`2a06:98c0:3600::103`) apareceu no log, sem se poder excluir uma camada de proxy/CDN; falta confirmação do suporte da HostGator. `TRUSTED_PROXIES` mantém-se vazio, sem alteração. Ver `PILOT-OPERATIONS-PLAN.md` §9.
6. **Validação no servidor depois da publicação** (P0-11). **Parcialmente feito:** 34/34 verificações funcionais/segurança cobriram páginas, rotas, permissões, isolamento, API, POS/stock e revisões de stock (dentro de uma transacção revertida); **falta** a validação em browser real de SEC-14 no servidor e a validação específica de SEC-02/03/09/15/16 com cenários reais.
7. **Aprovar a política de SEC-19** (opção B ou outra) e aceitar formalmente os riscos do §10. Continua sem decisão do dono.

## 12. Backlog pós-piloto
- **P1:**
  - CI (P1-1);
  - dependências (P1-2);
  - motor MariaDB (P1-3);
  - anulação de vendas (P1-4);
  - numeração de facturas (P1-5);
  - relatórios em SQL (P1-6);
  - transferências de stock (P1-7);
  - webhooks e `demo-login` (P1-8);
  - uploads (P1-9);
  - caminho único de pagamento de dívidas (P1-10);
  - vencimento de dívidas (P1-11);
  - ecrãs Bootstrap (P1-12);
  - incidentes (P1-13);
  - **SEC-19 opção B (P1-14)**;
  - SEC-20 (P1-16);
  - testes de browser na CI (P1-17);
  - sincronização offline depois da expiração, com aviso no POS (`C13-SEC19-…` §5);
  - rastreio de erros.
- **P2:** sem alterações (`ROADMAP-PRODUCTION.md`).

## 13. Commits desde o servidor (`c28ad5b`), por ordem

| Commit | Tipo | Descrição |
|---|---|---|
| `30e743d` | docs | Relatório final C12 e changelog |
| `9539132` | feat | `pending_stock_review` para vendas POS offline sem stock (C12-B) |
| `84c86e0` | test | Prova de concorrência opcional das revisões de stock (C12-B) |
| `588b615` | fix | Vistas C12-B só com classes do CSS publicado |
| `77575eb` | feat | Deploy verificado de `vendor/` e `public/build/` (C12-B) |
| `4f9116f` | docs | Plano de migração do Percona 5.7; backup compatível com MariaDB |
| `97ab995` | docs | C12-B no changelog e adenda ao relatório C12 |
| `795faf3` | docs | Auditoria C13 e roadmap |
| `fc61a91` | test | Credenciais httpSMS vazias na suite |
| `e054b35` | fix | SEC-02, SEC-09, FUN-06 |
| `4ffdc39` | fix | SEC-03 |
| `ecec98f` | fix | SEC-14 |
| `086f13d` | fix | SEC-04, SEC-16, FUN-08, FUN-09 |
| `38e3233` | fix | SEC-15 |
| `43f3d9c` | fix | FUN-10 |
| `c324384` | fix | SEC-01 |
| `8f70d71` | docs | Estado da remediação C13 |
| `732e0e8` | fix | **SEC-18** |
| `63013b2` | docs | Fecho técnico: SEC-19, plano operacional, prontidão do piloto — **este é o commit publicado em produção em 2026-12-21** |
| (próximo commit) | docs | Actualização documental pós-publicação (este commit, ainda por criar) |

**Publicado em 2026-12-21:**
- **Migração executada:** `2026_12_23_100000_create_stock_reviews_table` (aditiva: tabela + coluna nullable + índice). 71 migrações aplicadas no total, 0 pendentes.
- **Sem alterações** em `composer.lock`, `package-lock.json`, `config/`, `bootstrap/` nem `.htaccess` — confirmado antes e depois do envio.

## 14. Plano de publicação (🔒 cada passo exige autorização) — **EXECUTADO em 2026-12-21**

| # | Passo | Comando ou acção planeada | O que foi efectivamente feito | Critério |
|---|---|---|---|---|
| 1 | Autorizações | publicação, migração, contenção se for preciso, riscos do §10, SEC-19 | Backup autorizado em separado; depois autorizados os 46 ficheiros + a migração, com condições explícitas (sem seeders, sem `cache:clear`/`config:cache`/`route:cache`/`view:cache`, sem rollback destrutivo automático da base) | registadas por escrito — cumprido |
| 2 | Pré-verificação local | `git status` (só os 10 ficheiros preservados, `__pycache__/`, `marketing/`); `php artisan test` (SQLite) e a suite em MariaDB | Confirmado; reconfirmado o commit `63013b2` e os 46 ficheiros esperados antes de publicar | 0 falhas — cumprido |
| 3 | Plano | `release_guard.py --plan` | Executado via `release_guard.build_plan()`, chamado por um script próprio em vez do CLI completo (ver nota abaixo) | lista de ficheiros esperada; `composer.lock` igual — cumprido |
| 4 | Backup manual imediato | script do `PILOT-OPERATIONS-PLAN.md` §1 (ou o dump automático do `release_guard`) + cópia para o PC do dono | Dois backups `PHP_BACKUP` executados (`20261220-190131-63013b`, `20261220-194311-63013b`); cópia local da produção levada para o PC do dono, verificada por restore drill e depois **apagada de forma segura** (`shred`), por instrução expressa do dono | `gzip -t` OK, sha256 — cumprido |
| 5 | Deploy | `release_guard.py --deploy --migrate` | **Não foi usado o CLI de alto nível** (que executaria `db:seed` e operações de cache, proibidas pela autorização). Em vez disso, um script próprio (`publish.py`) chamou directamente as primitivas do `release_guard` (`build_plan`, `remote_manifest`, `PHP_BACKUP`, `deploy()`) e executou a migração isolada por `--path` (só o ficheiro autorizado) | manifesto sha256 igual; migrações pendentes = 0 (71 aplicadas); verificações HTTP verdes — cumprido |
| 6 | Verificação funcional | login; venda POS; venda offline e sincronização; encomenda; dívida; relatórios | Executado dentro de uma transacção de BD revertida no final (`DB::beginTransaction`/`rollBack`), com confirmação prévia de que todas as tabelas usam InnoDB | sem 500; logs sem `ERROR` novos (2 linhas ERROR esperadas, de um teste controlado de stock insuficiente) — cumprido |
| 7 | Verificação de segurança (não destrutiva, numa empresa de teste) | `GET /api/v1/public/business/info` com `X-Tenant-ID` → 404; com `X-Tenant-Slug` → 4 campos | Confirmado externamente, sem autenticação: `X-Tenant-ID: 1` → 404; `/api/health` → 200 | conforme esperado — cumprido |
| 8 | Operações | cron do backup, cópia externa, monitores, logs `daily`, `SYNC_MODE=manual` | **Não executado nesta publicação** — fora do âmbito autorizado (ver §11, itens 2–4) | primeiro backup verificado e reposto localmente — feito para o backup manual, não para a rotina |
| 9 | Rollback, se for preciso | `… --rollback <id>` (código); a base só por restauro (destrutivo, autorização) | **Não foi necessário** — 0 falhas no processo de publicação | sha256 igual ao anterior; saudável — N/A |

## 15. Critérios de entrada no piloto (actualizado 2026-12-21)
- [x] Publicação feita (`63013b2`, 46 ficheiros, migração executada, sem rollback). **Parcial quanto à verificação:** SEC-01, SEC-18 e SEC-04 (nas rotas exercidas) estão **VERIFIED IN PRODUCTION**; SEC-02, SEC-03, SEC-09, SEC-14, SEC-15 e SEC-16 estão publicados mas **ainda sem validação específica em produção** (§1, §11.6).
- [ ] Um backup diário automático verificado + cópia externa + **uma reposição bem-sucedida** com contagens iguais, **em rotina**. Feito apenas como ensaio pontual ligado à publicação (§7); a rotina continua por instalar.
- [ ] Monitor de disponibilidade activo, com alerta testado (por exemplo, pausa ou falha simulada no monitor). Continua OPEN.
- [ ] Logs `daily`, nível `warning`. Continua OPEN (configuração não aplicada no servidor).
- [ ] Chave httpSMS: histórico consultado; rodada ou aceite por escrito. Continua NOT VERIFIED — não consultado nesta sessão.
- [ ] `TRUSTED_PROXIES` confirmado (IP real visível). **Parcialmente validado em 2026-12-21** (chamada de teste directa + leitura de logs); falta confirmação da HostGator sobre um IPv6 da Cloudflare observado no log. Ver `PILOT-OPERATIONS-PLAN.md` §9.
- [ ] Política de SEC-19 aprovada e riscos do §10 aceites por escrito. Continua sem decisão do dono.
- [ ] Empresa(s) do piloto identificadas, com subscrição activa e utilizadores criados pelo dono. Ainda não feito.
- [ ] Procedimento de incidentes mínimo conhecido (C13-OPERATIONS §3.5) e contacto de suporte definido. Sem alteração.
- [x] Suite verde em SQLite e MariaDB no commit publicado (813/817, ver §5) — confirmado localmente antes da publicação; a suite automatizada não corre contra a base de produção.

**Saída do piloto para o lançamento comercial limitado:** 30 dias sem incidentes S1, mais as P1 críticas (P1-1, P1-2, P1-3, P1-14).
