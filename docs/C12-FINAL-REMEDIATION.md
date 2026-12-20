# C12: Correcção final, limpeza de dados de teste e prontidão para produção

Ramo `feature/security-data-integrity` (sem push). Ambiente real: `https://zbizplus.online`
(ambiente de testes do dono; Percona Server 5.7.44-48, PHP 8.3, LiteSpeed). Data: 2026-12-20.

## Commits

| Commit | Conjunto |
|---|---|
| `2420ccb` | §2 Redução de stock atómica (sem stock negativo, também em concorrência) |
| `9514425` | §1 Definições só da empresa do contexto, mensagens genéricas, interruptor de stock negativo |
| `c8735db` | §5 Guarda de deploy (`scripts/deploy/release_guard.py`) |
| `4957bd5` | §6 Remoção do `ON UPDATE CURRENT_TIMESTAMP` implícito no Percona/MySQL 5.7 (migração) |
| `c28ad5b` | §6 Defeitos encontrados no Percona: PDF, pesquisa de produtos, relatórios, páginas sem vista |

## §1 AdminController e definições

**Problema.**
- Oito respostas a utilizadores com `manage_settings` incluíam `$e->getMessage()`, que pode conter SQL, caminhos ou respostas remotas.
- `updateSettings` recorria à primeira empresa (`Tenant::first()`) e a `tenant_id = 1` quando não havia contexto.
- `saveSettings` recorria à empresa 1, ou gravava com `tenant_id` NULL (definição global).
- A configuração de stock negativo não existia na interface.

**Causa.** Os valores de recurso foram escritos para a instalação de empresa única e o tratamento de erros era genérico.

**Correcção.**
- Sem empresa no contexto (super admin fora do modo de suporte), as duas acções recusam.
- Os erros passam por `PublicError`: mensagem genérica com referência, e o detalhe fica só no log.
- Novo interruptor "Permitir vender sem stock (stock negativo)", gravado só na empresa actual. Cada alteração fica auditada (`user_activities.action = inventory_policy_change`).
- A política global (`INVENTORY_ALLOW_NEGATIVE_STOCK`) só pode ser alterada no `.env` do servidor.
- As 3 alterações de URL por omissão que o dono tinha no `AdminController` (por commitar) foram preservadas na árvore de trabalho e não fazem parte do commit.

**Ficheiros.**
- `app/Http/Controllers/AdminController.php`
- `resources/views/settings/index.blade.php`

**Testes.** `tests/Feature/Security/C12SettingsAndStockTest.php` cobre:
- o interruptor e a sua auditoria;
- o isolamento entre empresas;
- a recusa sem contexto, sem tocar em nenhuma empresa nem nas definições globais;
- a recusa para quem não é admin;
- a ausência de `getMessage()` fora de logs.

## §2 Stock negativo

**Precedência.** O stock negativo é permitido se `INVENTORY_ALLOW_NEGATIVE_STOCK=true` (servidor, todas as empresas) **ou** se a empresa tiver `settings.allow_negative_stock = 1`. Caso contrário, é proibido.

**Problema (concorrência).** A verificação do S9 bloqueava a linha com `lockForUpdate`, mas isso só vale dentro de uma transacção. `Product::updateStock`, pedidos, dívidas e saídas manuais corriam em autocommit. Dois pedidos simultâneos podiam passar ambos a verificação e deixar o stock abaixo de zero. Isto foi reproduzido em teste: o código anterior termina com stock −35.

**Correcção.**
- **Saídas de stock.** `StockAvailability::removeFromProduct()` e `removeFromBranch()` fazem um único `UPDATE … WHERE stock_quantity >= ?`. Se nenhuma linha for alterada, lança `InsufficientStockException`; na API isso é um 422 com `insufficient_stock`.
- **Pontos de chamada.** Usam o novo mecanismo:
  - `Product::updateStock`, que serve vendas web/API, conversão de cotações, pedidos e ajustes pela API;
  - `Order`;
  - `DebtController` (2 pontos);
  - saídas manuais (`StockMovementController`, numa transacção);
  - reversões de compras (editar e eliminar despesas com produto).
- **POS (`StockManagerService`).** Já trabalhava dentro de uma transacção, com a linha do produto bloqueada. Não foi alterado.
- **Já correctos.** As transferências entre filiais e a dispensa FEFO de lotes já validavam o saldo bloqueado.
- **Histórico.** Os movimentos e saldos históricos não são alterados.

**Fora da regra (por decisão pendente do dono).**
- **Vendas POS offline (`pos_offline`).** Representam vendas que já aconteceram e continuam a ser aceites mesmo sem stock, o que pode deixar o stock negativo com a política desactivada. Recusá-las perderia o registo financeiro. Rever a regra é uma decisão de negócio.
- **Ingestão de catálogo (`/api/sync/ingest`).** Replica o stock absoluto da instalação local (fonte de verdade). Não desconta stock.

**Ficheiros.**
- `app/Support/Inventory/StockAvailability.php`
- `app/Models/Product.php`
- `app/Models/Order.php`
- `app/Http/Controllers/DebtController.php`
- `app/Http/Controllers/StockMovementController.php`
- `app/Http/Controllers/ExpenseController.php`

**Testes.** `C12SettingsAndStockTest` cobre:
- a corrida real entre verificação e escrita (falha com o código anterior);
- o modelo desactualizado;
- a dupla saída;
- a flag do servidor;
- a saída manual;
- a eliminação de uma compra cujo stock já foi vendido.

## §3 Limpeza dos dados de teste (zbizplus.online)

**Identificação.** Antes da limpeza existiam só dois tenants:
- 1 `fdsmultiservices` (original, criado a 2026-12-05);
- 3 `s9-validacao-b` (S9).

Todos os registos criados a partir de 2026-12-19 foram inventariados. Todas as colunas de referência (`user_id`, `product_id`, `sale_id`, `branch_id`, `tenant_id`, morph, `reference_*`) foram varridas. Cada registo era atribuível aos utilizadores S9 (8–11) ou ao tenant 3.

Mantidos por não serem dados S9:
- `backup_records` 1 (`legacy`);
- o ficheiro `backup_t0_2026-12-19_14-35-01.sql`, anterior ao S9.

**Backup antes da limpeza.**
- Directório: `/home2/fil59537/zbiz_s9_backups/20261220-044324`.
- Dump sha256 `a1788fcc…8a2d`; ficheiros (tar) `f7177cf3…859f`.
- Restauro verificado num MariaDB local: 59 tabelas e contagens iguais.

**Execução.**
- O script corre numa transacção e aborta a qualquer divergência dos conjuntos esperados.
- Foi ensaiado primeiro na cópia restaurada e depois executado no servidor em modo de simulação.
- Nenhuma eliminação foi feita por tenant no tenant 1.

| Tabela | IDs eliminados |
|---|---|
| financial_transactions | 7, 8 (200 MT e 999 900 MT) |
| sales / sale_items | 4, 5, 6, 7, 9, 10 |
| stock_movements | 6, 7, 8, 9 |
| products | 5 (S9-A-001, stock −9946), 6 |
| users | 8, 9, 10, 11 |
| user_activities | 18–34 |
| temporary_passwords | 1 |
| backup_records | 2 (+ ficheiro `backup_t1_empresa_…_web.sql`) |
| offline_sync_attempts | 1 |
| license_keys / subscriptions / branches / tenants | 2 / 3 / 3 / 3 |

**Reconciliação.** A conta 4 (caixa do tenant 1) passou de 1 000 135,00 para **35,00**. É o resultado da lógica da aplicação (remover uma entrada desconta o seu valor) e coincide com o recálculo independente: abertura 0 + 90 de vendas − 55 de despesas.

**Antes e depois.**

| | Antes | Depois |
|---|---|---|
| Vendas (tenant 1) | 5 · 1 000 827,50 MT | 3 · 727,50 MT |
| Transacções financeiras | 8 | 6 |
| Movimentos de stock | 9 | 5 |
| Produtos | 6 | 4 |
| Produtos com stock negativo | 1 | 0 |
| Utilizadores | 7 | 3 |
| Tenants | 2 | 1 |
| Referências órfãs | 0 | 0 |

**Verificações finais.**
- A impressão digital dos dados originais do tenant 1 (vendas 1–3, produtos 1–4, movimentos 1–5, transacções 1–6, utilizadores 1–3, despesas, clientes) é **idêntica** antes e depois.
- O stock de cada produto original é igual ao líquido dos seus movimentos.
- O saldo de cada conta é igual ao recalculado.

## §4 Revalidação no ambiente real

**Método.**
- Fixtures efémeras: tenants `c12-reval-a` e `c12-reval-b`, 4 utilizadores e 1 licença.
- Removidas no fim com guardas, e a impressão digital do tenant 1 ficou inalterada.
- Resultado: **42/42 PASS**.

| Área | Verificações |
|---|---|
| Stock (P4) | 422 `insufficient_stock` sem efeitos; ajuste de saída acima do stock recusado. **8 vendas HTTP simultâneas de 3 un. com 10 em stock:** 3 × 201, 5 × 422, stock final 1, 3 saídas = 9 un. |
| Política de stock | Interruptor na interface; admin activa (só no tenant A, 0 linhas globais, auditado); venda abaixo de zero aceite; bloqueia de novo; cashier não altera |
| Isolamento | Produto, ajuste, listagem, venda e revogação de tokens entre empresas recusados |
| Backup (P3) | Exportação da empresa: `scope=tenant`, sha256 OK, 0600, 0 dados de outras empresas, 0 tokens, 0 senhas temporárias |
| Sync | Sem token ou com token desconhecido → 401; tenant alheio → 403; reenvio do mesmo `offline_id` (×2) não duplica |
| F07 | Token Sanctum e token de sync na query string → 401; no corpo → aceite |
| Mensagens internas | Erro de stock e valores fora do intervalo sem SQL nem caminhos |
| license_meta | Assinatura válida (kid `lm-20261220-138e15`); alterado → inválido; de outra empresa → inválido |
| SSRF | Recusados: loopback, metadata 169.254, rede privada, `localhost`, credenciais no URL, ftp e host não autorizado. Permitido: o host do operador |
| F06 | Proxy do ambiente ignorado (pedido directo, IP fixado); redireccionamento 301 não seguido |
| F05 | Resposta acima do limite recusada |
| Tokens | `expires_at` passado → 401; TTL absoluto (> 30 dias) → 401; revogação pelo admin → 401; logout → 401 |

## §5 Integridade do deploy

`scripts/deploy/release_guard.py` usa o `deploy.py` local (não versionado) só para o transporte FTPS. Um deploy só é dado como bem-sucedido se **todos** os passos passarem:

1. **Fonte limpa.** `git archive` do commit; as alterações locais nunca são enviadas, salvo `--overlay` declarado.
2. **Cobertura.** Todos os PHP de `app/`, `routes/`, `config/`, `database/migrations/` e `bootstrap/` e as vistas Blade estão na lista. Uma lacuna aborta antes de enviar. Um `composer.lock` diferente do servidor também aborta.
3. **Manifesto sha256 remoto antes do envio.**
4. **Backup prévio no servidor.** Dump da base de dados (gzip -t e "Dump completed") e cópia de cada ficheiro a substituir, em `/home2/fil59537/zbiz_releases/<id>/`. Sem backup, não há envio.
5. **Envio** só dos ficheiros diferentes.
6. **Manifesto sha256 depois.** Cada ficheiro tem de coincidir com o commit; ao primeiro desvio aborta e indica o comando de rollback.
7. **Migrações** (com `--migrate`) e saúde da aplicação: arranque, todas as classes de `app/` carregáveis, controladores das rotas existentes, 0 migrações pendentes.
8. **Verificações HTTP.** `/up`; `/login` com formulário e CSRF; `/dashboard` sem sessão → `/login`; API sem token → 401 JSON sem detalhes internos.

**Rollback.**
- **Ficheiros:** `--rollback <id>` repõe as cópias, apaga os ficheiros novos e volta a verificar o sha256 e a saúde da aplicação.
- **Testado no servidor.** Deploy da release `20261220-045200-951442`, rollback (8 repostos, 0 divergências, saudável, sha256 igual ao estado anterior) e novo deploy.
- **Base de dados:** restauro do dump da release, que é destrutivo e exige autorização:
  `zcat /home2/fil59537/zbiz_releases/<id>/db.sql.gz | mysql --defaults-extra-file=<ficheiro 0600 com as credenciais> fil59537_zbiz_plus`
  O restauro destes dumps foi testado em MariaDB local; no servidor não foi executado.

**Alterações do dono já publicadas no servidor.**
- `resources/views/welcome.blade.php` (por commitar) é mantido com `--keep`.
- `AdminController.php` vai com `--overlay`: C12 mais as URLs do dono.
- Comando usado:
  `release_guard.py --target zbizplus --expect-site https://zbizplus.online --deploy [--migrate] --keep resources/views/welcome.blade.php --overlay app/Http/Controllers/AdminController.php`

**Limitações.**
- `public/build/` (não versionado) e `vendor/` não são cobertos: um `composer.lock` diferente aborta.
- `--self-test` cobre as regras de abortar, sem rede.

**Releases no servidor (mantidas):**
- `20261220-045200-951442` (revertida, para teste de rollback)
- `20261220-045439-951442`
- `20261220-050922-4957bd`
- `20261220-051801-c28ad5`

## §6 Compatibilidade da base de dados

### Comprovado em Percona Server 5.7.44-48 (motor real)

- **Migrações.** As 70 migrações correm; a última (`2026_12_22_100000`) foi aplicada pelo guarda de deploy.
- **Esquema igual a uma migração limpa.**
  - 739 colunas, 262 índices, 82 chaves estrangeiras e 59 tabelas InnoDB com utf8mb4_unicode_ci.
  - Única diferença: `json` no Percona contra `longtext` no MariaDB, que é o alias de JSON no MariaDB.
- **Modo SQL da sessão.** `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`.
- **Consultas.**
  - Todas as páginas GET sem parâmetros (135, como admin e como super admin) executadas no servidor numa transacção revertida: **0 erros 500**.
  - Facturas e pré-visualizações em PDF geradas.
  - Dados confirmados inalterados.
- **Transacções e bloqueios.** Testes de concorrência com 8 pedidos HTTP simultâneos (§4).

**Defeitos encontrados no Percona e corrigidos:**
- **`ON UPDATE CURRENT_TIMESTAMP` implícito.** Com `explicit_defaults_for_timestamp=OFF`, `cash_shifts.opened_at` era reescrito ao fechar o turno e `temporary_passwords.expires_at` em qualquer actualização. Migração `2026_12_22_100000`, reproduzida em MariaDB com `explicit_defaults_for_timestamp=0`. O servidor não tinha turnos nem senhas temporárias, por isso não havia dados afectados.
- **PDF.** O dompdf procurava `base_path('public')`, que não existe no alojamento, e toda a geração de PDF falhava.
- **Pesquisa de produtos nas vendas.** Usava uma coluna `code` inexistente; o SQLite escondia o erro.
- **Relatórios.** Lucros e perdas na API (`tenant_id` ambíguo); relatório de despesas (variável em falta); insights (divisão por zero; `MONTH()` em SQLite).
- **Páginas sem vista.** 5 páginas davam 500 e agora redireccionam.

### Comprovado localmente (não é o motor de produção)

- SQLite: suite completa.
- MariaDB 10.11.14: suite completa, configurado como o servidor (`explicit_defaults_for_timestamp=0`, `ONLY_FULL_GROUP_BY`).

### NÃO comprovado

- **MySQL 8.0 / 8.4.** Não foi executado nenhum teste. Diferenças conhecidas que exigem validação real:
  - `explicit_defaults_for_timestamp=ON` por omissão;
  - autenticação `caching_sha2_password`;
  - palavras reservadas novas;
  - optimizador diferente;
  - `utf8mb4_0900_ai_ci` como colação por omissão.

**Não declarar compatibilidade com MySQL 8.**

### Riscos do motor

- **Fim de vida.** O MySQL 5.7 terminou o suporte em Outubro de 2023 e o 5.7.44 foi a última versão comunitária. O Percona Server 5.7 também deixou de ter actualizações públicas (só suporte pós-EOL pago).
- **Correcções de segurança.** Não há correcções públicas de segurança nem de bugs para este motor.
- **Recomendação.** Antes da produção comercial, planear a migração do alojamento para MySQL 8.0/8.4 LTS ou MariaDB LTS, e repetir nesse motor a suite, a comparação de esquema e a sonda de rotas.

## §7 Regressão

| Ambiente | Resultado |
|---|---|
| SQLite (suite completa) | 684 passed, 4 skipped, 0 failed |
| MariaDB 10.11 (modo do servidor) | 689 passed, 0 failed |
| Percona hospedado: revalidação | 42/42 PASS |
| Percona hospedado: páginas GET | 135 × 2 papéis, 0 erros 500 |

**Testes novos.** Cada teste novo falha no código anterior, ou documenta a falha anterior:
- `C12SettingsAndStockTest`: a corrida dá −35 no código anterior;
- `C12TimestampDefaultsTest`: 2 falhas no esquema anterior;
- `C12GetRoutesSmokeTest`: 8 falhas no código anterior.

## Estado do servidor

- **Código:** commit `c28ad5b` mais as 2 alterações do dono, verificado por sha256 (578 ficheiros).
- **Migrações:** 0 pendentes.
- **Chave de assinatura `license_meta`:** configurada.
- **Dados:** um único tenant (`fdsmultiservices`) com os dados originais; nenhum dado de teste.

## Avaliação de prontidão comercial

**Corrigido e comprovado no ambiente real.**
- Redução de stock atómica e concorrência.
- Política de stock negativo por empresa, com auditoria.
- Mensagens genéricas.
- F05, F06, F07 e SSRF.
- Isolamento de backups.
- Assinatura `license_meta`.
- Idempotência do sync.
- Expiração e revogação de tokens.
- Limpeza dos dados de teste.
- Deploy verificado e rollback de ficheiros.
- `ON UPDATE` implícito.
- PDF, pesquisa, relatórios e páginas com erro 500.

**Corrigido, mas não validado no ambiente real** (só testes locais):
- recusa do super admin sem contexto;
- saída manual de stock e eliminação de compras com stock insuficiente;
- caminho do POS web (`/pos/sale`, stock por filial);
- restauro do dump da base de dados (testado em MariaDB local, não executado no servidor).

**Ainda pendente.**
- Decisão sobre vendas POS offline com stock insuficiente quando o stock negativo está desactivado.
- Compatibilidade com MySQL 8 não comprovada.
- As alterações do dono no `welcome.blade.php` e no `AdminController` (URLs) continuam por commitar, mas já estão no servidor.
- O deploy de `vendor/` e `public/build/` não é coberto pelo guarda.
- Pagamentos, SMS e notificações reais não foram validados (proibido por regra).

**Risco residual não aceite** (exige decisão do dono):
- motor em fim de vida (Percona/MySQL 5.7);
- vendas offline que podem deixar stock negativo.

**Conclusão.**
- O ambiente hospedado está consistente e os pontos do C12 estão corrigidos e, na sua maioria, comprovados no motor real.
- **Não está pronto para produção comercial geral** enquanto o motor estiver em fim de vida sem plano de migração e a regra das vendas offline não estiver decidida.
- Pode servir para um piloto controlado com uma empresa, com backups e o rollback acima.

---

## Adenda C12-B (vendas offline sem stock, vendor/build, motor da base de dados)

Decisão do dono: aceitar a venda offline e marcá-la para revisão (`pending_stock_review`).

| Commit | Conteúdo |
|---|---|
| `9539132` | `pending_stock_review`: registo, revisão, regularização auditada, interface, relatórios e testes |
| `84c86e0` | Prova de concorrência com processos paralelos (opt-in, `tests/Concurrency`) |
| `588b615` | Views do C12-B só com classes que existem no CSS publicado |
| `77575eb` | Deploy verificado de `vendor/` e `public/build/` |
| `4f9116f` | Plano de migração do motor; backup compatível com MariaDB |

**Testes**

| Ambiente | Resultado |
|---|---|
| SQLite | 698 passados, 4 ignorados (exclusivos de MySQL) |
| MariaDB 10.11, modo Percona 5.7 | 702/702 |
| MariaDB 10.11, modo nativo | 702/702 |
| Concorrência real (MariaDB) | 3/3, estável em 3 execuções |

Cenários de concorrência:
- 8 vendas de 10 unidades com stock 50: 8 vendas, 50 unidades descontadas, 30 em revisão, stock 0, 8 transacções;
- a mesma venda offline enviada 6 vezes em simultâneo: 1 venda, 1 movimento, 1 revisão, 1 transacção;
- 5 regularizações simultâneas: um 200 e quatro 409, 2 movimentos, 1 auditoria.

**Pendentes desta adenda:**
- Não está no servidor: falta a migração `2026_12_23_100000` e os ficheiros.
- MySQL 8.4 não testado.
- `npm ci` não executado (exige autorização).

Ver `docs/C12B-VENDOR-BUILD-DEPLOY.md` e `docs/C12B-DB-ENGINE-MIGRATION-PLAN.md`.
