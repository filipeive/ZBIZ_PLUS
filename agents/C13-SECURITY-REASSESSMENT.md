# C13 — Reavaliação de segurança após a remediação local

Data: 2026-12-20.

**Âmbito:** código local do ramo `feature/security-data-integrity`.

**Nada foi publicado.** Nenhuma afirmação deste documento se refere ao servidor, excepto quando o diz explicitamente.

**Documentos relacionados:**
- `agents/auditorias/C13-*.md` (auditoria original + secção "Actualização de estado");
- `agents/ROADMAP-PRODUCTION.md`;
- `docs/C13-P0-SECURITY-FIXES.md` (detalhe técnico de cada correcção).

## Actualização — fecho técnico (2026-12-20, depois de `732e0e8`)
O texto original abaixo mantém-se. Mudanças desde então:

| ID | Antes | Agora | Evidência |
|---|---|---|---|
| SEC-18 | OPEN (decisão) | **VERIFIED LOCALLY** | `732e0e8`: a API pública só aceita slug, subdomínio ou utilizador autenticado; 11 testes, 5 falham contra o código anterior; mutação da reposição detectada; SQLite 813 passam / 4 ignorados, MariaDB 817 passam |
| SEC-14 | FIXED LOCALLY (sem browser) | **VERIFIED LOCALLY** (browser real) | Chrome 153 sem cabeça, 4 páginas, 3 payloads: 0 execuções com as vistas corrigidas e execução detectada com as vistas anteriores (`docs/C13-P0-SECURITY-FIXES.md` §8) |
| SEC-03 | VERIFIED LOCALLY | VERIFIED LOCALLY, com confirmação em browser do toast "… adicionado!" com nome malicioso | idem |
| SEC-19 | OPEN (decisão) | **OPEN, política recomendada** (opção B: paridade com a web) | `agents/C13-SEC19-API-LICENSING-COMPATIBILITY.md` |
| `TRUSTED_PROXIES` | NOT VERIFIED | NOT VERIFIED; hipótese provável de IP real (Apache directo, sem CDN) | `agents/PILOT-OPERATIONS-PLAN.md` §9 |

- A §9 (riscos que exigem validação em browser) fica cumprida localmente para SEC-14 e para o toast de SEC-03.
- A validação no servidor (P0-11) continua pendente até à publicação.
- **Classificação:** continua READY FOR INTERNAL TESTING até à publicação e aos pré-requisitos operacionais; ver `agents/FINAL-PILOT-READINESS.md`.

## Actualização — publicação em produção (2026-12-21)

**O servidor deixou de estar em `c28ad5b`.** Publicado o commit `63013b2` (46 ficheiros, migração `2026_12_23_100000_create_stock_reviews_table` executada — 71 migrações aplicadas, 0 pendentes), sem rollback, com as alterações do dono (`welcome.blade.php`, `AdminController.php`) preservadas. Sem push para o GitHub.

**Validação pós-publicação:** 34/34 verificações aprovadas, executadas numa transacção de BD revertida no final (`DB::beginTransaction`/`rollBack`), com confirmação prévia de que todas as tabelas usam InnoDB. Cobriu páginas/rotas, permissões, isolamento multi-tenant, API pública + API v1, POS/sincronização offline, stock (concorrência e stock insuficiente), `pending_stock_review` e resolução de revisões. CSRF validado em separado pelo formulário de login real. Efeitos não destrutivos: 2 linhas ERROR de um teste controlado de stock insuficiente; alguns IDs auto-incrementais consumidos.

**Backups:** dois backups `PHP_BACKUP` do `release_guard` validados por `gzip -t` + sha256 (`20261220-190131-63013b`, `20261220-194311-63013b`); reposição de ensaio pontual do primeiro (59/59 tabelas, 180/180 linhas, sem divergências).

**Por achado, distinção entre produção validada e publicado-sem-validação-específica:**
| ID | Estado no servidor |
|---|---|
| SEC-01 | **VERIFIED IN PRODUCTION** |
| SEC-18 | **VERIFIED IN PRODUCTION** (pedido externo com `X-Tenant-ID: 1` → 404) |
| SEC-04 | **VERIFIED IN PRODUCTION** nas 24 rotas exercidas; módulos do plano no resto da API continuam OPEN |
| SEC-02, SEC-09 | Publicado; não validado especificamente (exigiria SMS real) |
| SEC-03 | Publicado; não validado com payload real em produção |
| SEC-14 | Publicado; validação em browser real **ainda não repetida no servidor** (P0-11) |
| SEC-15, SEC-16 | Publicado; não validado especificamente em produção |
| SEC-05 a SEC-08, SEC-10 a SEC-12, SEC-19, SEC-20 | **Sem alteração nesta publicação** — continuam OPEN, local e no servidor |

**`TRUSTED_PROXIES` / IP real:** continua NOT VERIFIED; PHP 8.3.38 e Percona 5.7.44-48 foram confirmados só de leitura no servidor nesta sessão (`agents/PILOT-OPERATIONS-PLAN.md` §9).

**Classificação:** mantém-se READY FOR INTERNAL TESTING. A publicação (P0-8) está concluída, mas os bloqueadores operacionais (backup em rotina, monitorização, chave SMS, confirmação de IP) e a decisão de SEC-19 continuam abertos — ver §12 e §13 abaixo, e `agents/FINAL-PILOT-READINESS.md` §11.

## Legenda
| Estado | Significado |
|---|---|
| OPEN | Por corrigir |
| FIXED LOCALLY | Corrigido no código local; validação incompleta |
| VERIFIED LOCALLY | Corrigido localmente; testes reproduzem o cenário original, falham contra o código anterior e passam em SQLite e MariaDB |
| VERIFIED IN PRODUCTION | **Não usado**: nada foi publicado nem validado no servidor |
| ACCEPTED RISK | Risco aceite pelo dono (nenhum até agora) |
| NOT VERIFIED | Não foi possível verificar |

## 1. Estado do ramo

**Esta secção descreve o estado em 2026-12-20 (antes da publicação); ver a "Actualização — publicação em produção" acima para 2026-12-21.**

| Item | Valor (2026-12-20) |
|---|---|
| Ramo | `feature/security-data-integrity` |
| HEAD do código | `c324384` (o commit documental que inclui este ficheiro fica por cima) |
| Push | **não** (o ramo não existe no remoto) |
| Deploy | **não**; o servidor continua em `c28ad5b` + 2 alterações do dono |
| Ficheiros preservados | os 10 ficheiros, `marketing/` e `__pycache__/` intactos |

**Estado em 2026-12-21:** HEAD `63013b2`, publicado em produção; sem push; ficheiros preservados confirmados por sha256.

## 2. Commits desta remediação
| Commit | Conteúdo |
|---|---|
| `795faf3` | Documentos C13 (auditoria original) |
| `fc61a91` | `phpunit.xml` anula a chave httpSMS; teste de guarda |
| `e054b35` | SEC-02, SEC-09, FUN-06: recuperação por SMS |
| `4ffdc39` | SEC-03: notificações |
| `ecec98f` | SEC-14: carrinhos |
| `086f13d` | SEC-04, SEC-16, FUN-08, FUN-09: autorização na API v1 |
| `38e3233` | SEC-15: permissões na pesquisa web |
| `43f3d9c` | FUN-10: pesquisa em MySQL/MariaDB |
| `c324384` | SEC-01: API pública |
| commit documental | Esta reavaliação + actualização dos 10 documentos C13 + roadmap |

## 3. SEC-01 antes e depois

**Antes** (confirmado por teste local, endpoint activo no servidor):
- `api/v1/public/business/info`, `products/featured` e `categories/active` não tinham autenticação nem limite.
- Um visitante com `X-Tenant-ID` de qualquer empresa (IDs sequenciais) obtinha:
  - o telefone, o e-mail e a morada da empresa, mesmo pendente, suspensa ou cancelada;
  - os produtos em promoção com `purchase_price`, `stock_quantity`, `min_stock_level`, `supplier_id`, SKU, código de barras e `tenant_id`;
  - a categoria aninhada completa.
- O utilizador autenticado de um tenant obtinha os contactos de outro, mudando o cabeçalho.

**Depois** (`c324384`):
- O tenant é o resolvido pelo `IdentifyTenant`, com prioridade para o utilizador autenticado.
- Só são públicas as empresas `active`/`trial` com licença não suspensa; as restantes respondem como inexistentes, com a mesma resposta.
- As respostas usam API Resources com lista fechada de campos:
  - empresa: `name`, `slug`, `business_type`, `currency`;
  - produto: 12 campos públicos;
  - categoria: 5.
- Limite de 30 pedidos/min por IP, partilhado pelas três rotas. O IP vem da ligação: `TRUSTED_PROXIES` está vazio, por isso `X-Forwarded-For` é ignorado.

**Evidência:**
- 19 testes; 15 falham contra o código anterior.
- Mutações detectadas: sem limite (4), estado do tenant ignorado (5), modelo serializado completo (2).

**Estado:** **VERIFIED LOCALLY.** Servidor: **OPEN.**

**Residual:**
- SEC-18: enumeração por ID dos dados públicos mínimos (decisão).
- `TRUSTED_PROXIES` no servidor por confirmar (P0-10).

## 4. Estado dos restantes achados corrigidos
| ID | Achado | Estado local | Evidência | Servidor |
|---|---|---|---|---|
| SEC-02 | OTP sem limite de tentativas | VERIFIED LOCALLY | 22 testes; 13 falham contra o código anterior; M6 detectada (4) | OPEN |
| SEC-03 | XSS nas notificações (`x-html`) | VERIFIED LOCALLY | 12 testes; 9 falham contra a vista anterior e com a mutação `x-html` | OPEN |
| SEC-04 | 24 rotas API sem permissão | VERIFIED LOCALLY (24 rotas) | 37 testes; 17 falham com as rotas anteriores; guarda de paridade | OPEN |
| SEC-09 | Enumeração e abuso de SMS | VERIFIED LOCALLY | resposta neutra, máscara, 3 envios/15 min | OPEN |
| SEC-14 | XSS nos carrinhos (`innerHTML`) | **FIXED LOCALLY** | guarda estática + páginas renderizadas + `escapeHtml` executada em Node; **JavaScript dos ecrãs não executado em browser** | OPEN |
| SEC-15 | Pesquisa web sem permissões | VERIFIED LOCALLY | 7 testes; 3 falham contra o código anterior (também em MariaDB) | OPEN |
| SEC-16 | IDOR em notificações da API | VERIFIED LOCALLY | teste negativo e positivo; mutação detectada | OPEN |
| SEC-17 | Suite com a chave SMS real | FIXED LOCALLY | `TestSuiteSmsSafetyTest`; **envios passados NOT VERIFIED** | n/a |
| FUN-06 | Normalização dos telefones | VERIFIED LOCALLY | 8 combinações de formato | OPEN |
| FUN-08/09/10 | API de dívidas/encomendas com 500; leitura de notificações que não gravava; `/search` com 500 em MySQL | VERIFIED LOCALLY | testes positivos; FUN-10 falha em MariaDB com o código anterior | OPEN |

## 5. Testes em SQLite
| Execução | Resultado |
|---|---|
| Suite completa, depois de `c324384` | **802 passam, 4 ignorados** (os 4 dependem de MariaDB) |
| `tests/Feature/Security` + `tests/Feature/MultiTenancy` | 460 passam, 1 ignorado |

## 6. Testes em MariaDB
- **Base:** MariaDB 10.11.14 descartável, recriada nesta sessão na pasta temporária, porta 3399, modo Percona (`explicit_defaults_for_timestamp=0`). Sem dados reais.
- **Resultado:** suite completa, depois de `c324384`: **806 passam.**
  - A primeira execução teve 1 falha por permissões da base descartável: o teste C11 de reposição cria `zbiz_test_s9_restore`.
  - Corrigido o `GRANT` só na instância descartável, os 806 passam.
- **Não testados:** Percona 5.7 real e MySQL 8.4.

## 7. Testes de regressão e de mutação
| Correcção | Testes | Falham contra o código anterior | Mutações detectadas |
|---|---|---|---|
| SMS / OTP | 22 | 13 | M6 (4), anulação desligada (2) |
| Notificações | 12 | 9 | `x-html` (9), `json_encode` sem HEX (2) |
| Carrinhos | 5 | 3 | — (sem browser) |
| API v1 | 37 | 17 | dono da notificação (1), `per_page` (1), M7 + `TenantScope` (1) |
| Pesquisa web | 7 | 3 | — |
| API pública | 19 | 15 | limite (4), estado (5), modelo completo (2) |

**Mutação M7 da C13:** removendo só o filtro manual de tenant em `Api/V1/ExpenseController@index`, os testes continuam a passar. Isso é **esperado**: o `TenantScope` continua a filtrar. A sobrevivência da M7 na C13 indicava redundância, não falta de isolamento. Removendo as duas camadas, o teste falha.

Todos os ficheiros mutados foram repostos com verificação sha256.

## 8. Vulnerabilidades ainda abertas
| ID | Severidade | Descrição | Estado |
|---|---|---|---|
| SEC-05 | High | 157 avisos de dependências; Laravel 12.20.0 | OPEN (exige autorização para actualizar) |
| SEC-06 | Medium | Webhooks sem autenticação nem limite, que registam corpos completos | OPEN |
| SEC-07 | Medium | `/demo-login` sem guarda de ambiente | OPEN |
| SEC-08 | Medium | SVG em logótipos; recibos no disco público | OPEN |
| SEC-10 | Low | Pagamentos de salário de todos os tenants carregados em memória | OPEN |
| SEC-11 | Low | `orderBy` com coluna do pedido (500) | OPEN |
| SEC-12 | Low | Telefones completos nos logs | OPEN |
| SEC-18 | Low | API pública: enumeração por ID de dados públicos mínimos | OPEN (decisão) |
| SEC-19 | Medium | Módulos do plano e subscrição no resto da API v1 | OPEN (decisão) |
| SEC-20 | Low | Recuperação por e-mail revela se o e-mail existe | OPEN |
| CSP | — | Sem Content-Security-Policy (defesa em profundidade para SEC-03/SEC-14) | OPEN (P2-8) |

**No servidor, todos os achados SEC-01 a SEC-04, SEC-09 e SEC-14 a SEC-16 continuam presentes.** A versão vulnerável está publicada.

## 9. Riscos que exigem validação em browser
- **SEC-14 (carrinhos de venda, encomenda e dívida):** um produto com `<img src=x onerror=…>` no nome deve aparecer como texto ao ser adicionado. O teste actual só prova que o escape existe e é aplicado.
- **Notificações (SEC-03):** confirmar visualmente as mensagens com aspas, acentos e quebras de linha.
- **Recuperação por SMS:** confirmar o ecrã com o número mascarado e as mensagens de limite.
- **Pesquisa do topo:** confirmar que as secções aparecem conforme o papel.

## 10. Riscos operacionais
| Risco | Estado |
|---|---|
| Backups externos com reposição verificada (OPS-01/02) | OPEN |
| Monitorização, alertas, rastreio de erros (OPS-03) | OPEN |
| Rotação de logs, nível `warning` (OPS-04) | OPEN |
| Deploy de `vendor/` nunca exercitado no servidor (OPS-05) | OPEN |
| Procedimento de incidentes (OPS-06) | OPEN |
| Percona 5.7 sem suporte | OPEN (P1-3) |
| `TRUSTED_PROXIES` no servidor | NOT VERIFIED (P0-10) |
| Chave httpSMS | ver §10.1 |

### 10.1 Chave SMS (Etapa D)

**Factos:**
- O `.env` local tem `HTTPSMS_KEY` preenchida. O valor não foi lido nem mostrado; verificou-se apenas que não está vazio.
- O `.env.example` tem a chave vazia, e não há cópias noutros ficheiros locais versionados ou de deploy.
- Até `fc61a91`, o `phpunit.xml` não anulava a chave, por isso os testes que chegam ao `SmsService` podiam chamar o httpSMS. Isto inclui:
  - o teste de OTP com o número `849998877`, existente desde `b7e9924` (2026-09-16);
  - os testes de pré-registo, aprovação e licença na consola do dono.

**Mecanismos de auditoria locais:**
- A suite regista no canal `null`, por isso não deixa linhas no `laravel.log`.
- O `SmsService::logSms` grava em `sms_logs`, mas nos testes essa tabela vive em SQLite em memória ou na base descartável, apagadas no fim de cada execução.
- As entradas de SMS no `laravel.log` local vêm do uso da aplicação em desenvolvimento, não da suite.
- O pedido HTTP sai por cURL sem registo local.

**Conclusão: não é possível confirmar, com os meios locais, se foram enviados SMS durante os testes (NOT VERIFIED).** Só o painel do fornecedor httpSMS, ou o histórico de mensagens enviadas do telemóvel Android que o httpSMS usa como emissor, o podem confirmar. Não houve acesso a nenhum dos dois, e nenhuma chamada foi feita ao fornecedor.

**Recomendação (não executada):**
1. O dono consulta esse histórico nas datas de execução da suite.
2. Roda a chave por precaução, porque esteve em claro numa máquina de desenvolvimento e pode ter sido usada por testes.
3. Actualiza o `.env` do servidor numa janela autorizada.
4. Usa uma chave diferente (ou nenhuma) em desenvolvimento.

## 11. Diferenças entre o ambiente local e o servidor

**Esta tabela descreve o estado até 2026-12-20, antes da publicação.** Desde 2026-12-21 o servidor está em `63013b2` (ver "Actualização — publicação em produção" acima); mantém-se aqui como registo histórico.

| Aspecto | Local (`c324384`) | Servidor até 2026-12-20 (`c28ad5b` + dono) |
|---|---|---|
| C12-B (`pending_stock_review`) | presente | ausente; migração `2026_12_23_100000` por aplicar |
| SEC-01 a SEC-04, SEC-09, SEC-14 a SEC-16 | corrigidos | **vulneráveis** |
| FUN-06, FUN-08 a FUN-10 | corrigidos | presentes (FUN-10 presumível em Percona; não verificado lá) |
| `TRUSTED_PROXIES` | vazio | desconhecido |
| Motor | testado em MariaDB 10.11 e SQLite | Percona 5.7.44 (sem suporte) |
| CSS | build local | `app-laOT2FBO.css` (difere do local) |
| Alterações do dono | não versionadas | presentes (`welcome.blade.php`, `AdminController.php`) |

**Estado a partir de 2026-12-21** (depois de `63013b2`): o código do servidor passou a ser idêntico ao local no commit publicado; `welcome.blade.php`/`AdminController.php` continuam preservados; o motor confirmado é Percona 5.7.44-48 com PHP 8.3.38; `TRUSTED_PROXIES` continua NOT VERIFIED.

## 12. Recomendações antes da publicação (histórico até 2026-12-20) e estado em 2026-12-21
1. ~~**Enquanto não houver publicação:** decidir a contenção no servidor (P0-1).~~ **Sem objecto desde 2026-12-21** para SEC-01 (publicado e validado em produção); SEC-02 continua publicado sem validação específica, mas já não é a versão vulnerável.
2. ~~**Backup completo e verificado** antes da publicação (P0-6).~~ **Feito** (dois backups `release_guard`, validados por `gzip -t` e sha256, mais uma reposição de ensaio). A rotina diária continua por instalar.
3. **Confirmar `TRUSTED_PROXIES`** sem expor valores (P0-10). **Continua pendente** — só PHP/motor foram confirmados nesta sessão.
4. ~~**Plano de deploy**~~ **Executado em 2026-12-21**: `63013b2`, 46 ficheiros, migração C12-B aplicada, `welcome.blade.php`/`AdminController.php` preservados, sem alteração de `composer.lock`.
5. **Verificação no servidor**, depois do deploy, sem dados reais de clientes: **parcialmente feita** (34/34 verificações em transacção revertida cobriram isolamento, API, POS/stock, permissões); **falta** confirmar na prática o 429 a partir do 31.º pedido, o bloqueio do OTP ao 5.º erro e o aparecimento de HTML como texto com um payload real em produção.
6. **Validação em browser** dos carrinhos (P0-11). **Continua pendente no servidor** — só foi feita localmente (Chrome headless).
7. **Rotação da chave SMS** decidida pelo dono (P0-9). **Continua pendente** — o painel httpSMS não foi consultado nesta sessão.
8. Com o acima, **alguns achados já podem ser marcados como VERIFIED IN PRODUCTION** (SEC-01, SEC-18, SEC-04 nas rotas exercidas); os restantes continuam "publicado, não validado especificamente" até se cumprirem os pontos 3, 5, 6 e 7.

## 13. Classificação global

**READY FOR INTERNAL TESTING: sem alteração, apesar da publicação de 2026-12-21.**

A remediação local fechou as quatro vulnerabilidades High confirmadas e três achados novos, com testes que reproduzem os cenários originais, e a publicação de `63013b2` levou essas correcções ao servidor. A classificação não sobe para CONTROLLED PILOT porque:
- os bloqueadores operacionais (backup diário em rotina, monitorização, logs) continuam abertos;
- há validações pendentes em browser real no servidor (SEC-14) e validações específicas de SEC-02, SEC-03, SEC-09, SEC-15 e SEC-16 em produção;
- a chave SMS (histórico/rotação) e `TRUSTED_PROXIES` continuam NOT VERIFIED;
- a decisão sobre SEC-19 (paridade de módulos na API) continua por tomar.

Uma suite verde, e mesmo uma publicação bem-sucedida com 34/34 verificações, não são prova de que todos os achados estão especificamente comprovados em produção.
