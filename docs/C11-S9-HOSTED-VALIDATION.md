# C11 §9 — Validação no ambiente hospedado de testes

Data: 2026-12-19. Ramo: `feature/security-data-integrity` em `f51bc93`. Ferramenta: `deploy.py --target zbizplus`, por indicação do proprietário.
**Esta validação não equivale a aprovação para produção comercial.**

## 1. Identificação do ambiente (pré-deploy, só leitura)

| Item | Valor verificado |
|---|---|
| URL | https://zbizplus.online (perfil `.deploy.hostgator.zbizplus.env`) |
| Servidor | HostGator, FTPS 192.185.214.13. `lifechurchmz.com` não foi tocado (`assert_safe_remote_targets`). |
| Aplicação | `/home2/fil59537/zbiz_plus`. Público em `/home2/fil59537/zbizplus.online`. Sem `.git` (instalação por FTPS). |
| Runtime | PHP 8.3.38 (LiteSpeed), Laravel 12.20.0, Sanctum v4.3.3, `APP_ENV=production`, `APP_DEBUG=false` |
| Base de dados | `fil59537_zbiz_plus`, **Percona Server 5.7.44-48**, InnoDB Dynamic, `innodb_large_prefix=ON`, as 56 tabelas em `utf8mb4_unicode_ci`, `sql_mode` com `ONLY_FULL_GROUP_BY` e `STRICT_TRANS_TABLES` |
| Tenants | Um único tenant: `fdsmultiservices` (id 1, do proprietário). 2 utilizadores de tenant e 1 super admin. Sem dados de terceiros. |
| Dados | 4 produtos, 3 vendas, 5 movimentos de stock, 6 transacções financeiras, 1 licença |
| Versão instalada | Último deploy às 09:05 do mesmo dia. 124 ficheiros atrasados face ao HEAD. 64 migrações aplicadas e 4 pendentes. |

## 2. Backup e verificação

- Destino: `/home2/fil59537/zbiz_s9_backups/20261219-211910/`, fora da raiz pública, permissões 0700/0600, com `SHA256SUMS`.
- Base de dados: `mysqldump --single-transaction --routines --triggers`, ficheiro `db-fil59537_zbiz_plus-20261219-211910.sql.gz`, sha256 `43070bff…26ee`.
  - Integridade: `gzip -t` OK, termina em "Dump completed" e contém 56 `CREATE TABLE`.
- Ficheiros: `files-20261219-211910.tar.gz` (app sem `vendor/`, incluindo `.env` e `storage/`, mais o público), 1102 entradas, sha256 `0ba138fd…3434`.
  - O `vendor/` não foi alterado pelo deploy. A sua referência é o sha256 de `vendor/composer/installed.json` (`91be3472…f2d0`).
- **Restauro testado:** o dump foi restaurado num MariaDB 10.11 descartável e local. As 56 tabelas e as contagens (tenants, users, products, sales, stock, migrations, financial_transactions) coincidem com o servidor.
  - A cópia local do dump foi verificada por sha256. Fica no scratchpad da sessão, que não é persistente.

## 3. Deploy e migrações

- Foram enviados 122 ficheiros pendentes, todos idênticos ao HEAD. Ficaram excluídos `public/build/*`, que não pertence ao ramo, e os 10 ficheiros preservados, que não estavam pendentes.
- **Incidente:** o `deploy.py` só percorre os directórios dos seus grupos, pelo que nunca enviou `app/Support/**` nem `app/Exceptions/SensitiveSettingWriteException.php` (18 classes, incluindo as de sincronização da C9).
  - Efeito: o arranque falhou (500 durante cerca de 2 minutos) na linha `Sanctum::authenticateAccessTokensUsing([ApiTokenPolicy::class, 'accepts'])`.
  - Correcção: as 18 classes foram enviadas explicitamente e o site recuperou.
- Migrações: `migrate --force`, seguido do `LandingPageSeeder` sem overwrite e da reconstrução das caches. Todos os passos terminaram com código 0. As migrações aplicadas (batch 2) foram:
  - `2026_12_19_100000_create_sale_adjustment_audits_table`
  - `2026_12_19_110000_create_offline_sync_attempts_table`
  - `2026_12_19_130000_create_backup_records_table`
  - `2026_12_20_100000_add_idempotency_key_to_debt_payments_table`
- **Compatibilidade com o Percona 5.7.44 validada no motor real** para estas 4 migrações: índices abaixo de 3072 bytes, `JSON` suportado e FKs `bigint unsigned`. As restantes 64 já estavam aplicadas neste motor.
- Verificação pós-deploy: os 544 ficheiros rastreados (`app`, `config`, `routes`, `migrations`, `seeders`, `views`, `bootstrap`) coincidem byte a byte (sha256) com o HEAD. Os dados pré-existentes ficaram inalterados.

## 4. Resultados da validação

Contas e dados de teste:
- 3 utilizadores no tenant 1 (admin, manager e cashier, `@s9-validacao.invalid`);
- o tenant 3 `s9-validacao-b`, com filial, subscrição, admin e uma licença de teste descartável;
- um produto de teste por tenant.

As passwords são aleatórias e não foram registadas. Não houve pagamentos, notificações nem alteração de credenciais reais.

| Área | Teste | Resultado |
|---|---|---|
| Login | Password errada → 422. Login API dos 4 perfis → 200 com `expires_at` (+30 dias) | PASS |
| Perfis | cashier e manager → `/api/v1/users` 403. O admin lista só utilizadores do seu tenant. O cashier não ajusta stock (403). O cashier não abre `/settings` nem `/admin/logs`. | PASS |
| Isolamento | Admin B → produto, utilizador e ajuste de stock de A: 404. Listagem de B sem produtos de A. Venda com produto de outro tenant → 422. Revogação cruzada → 404. Ingest com `tenant_id` de outra licença → 403. | PASS |
| Stock | Ajuste +5 pelo admin → 55. A venda de 2 unidades baixa para 53. | PASS |
| POS | Venda pelo cashier → 201. Preço alterado sem permissão → 422. | PASS |
| Tokens | `expires_at` passado → 401. Inactividade (`last_used_at` > 30 dias) → 401. Logout, revogação pelo admin, desactivação e mudança de password → 401 (0 tokens restantes). Token Sanctum na query string → 401. | PASS |
| Logs | `/admin/logs` com admin de tenant → 403 | PASS |
| Licença | `/profile` sem a chave completa (mascarada) | PASS |
| Ingest | Sem token ou com token desconhecido → 401. Venda válida criada. Idempotência por `offline_id`. Licença revogada → 403 `license_not_usable`. | PASS |
| Sync local→cloud | Instalação local (BD descartável) contra o ingest hospedado: token errado (exit 1, HTTP 401) e licença revogada (exit 1, HTTP 403) **mantêm a venda pendente**. Token válido sincroniza e marca. | PASS |
| Backups | Backup de tenant pelo admin → 403 (fail-closed). Ver P3. | PASS (bloqueio) / ver P3 |
| Reposição web de password | → 500. A transacção é revertida e a password não muda. | FAIL (pré-existente) |
| F07 | `?sync_token=` aceite pelo ingest (200) | FAIL (aberto) |
| Mensagens internas | O ingest devolve o SQL completo da excepção em `sales_results[].error` | FAIL (aberto) |

## 5. Problemas encontrados

| # | Gravidade | Problema | Proposta (não aplicada) |
|---|---|---|---|
| P1 | Alta (operacional) | `deploy.py` omite `app/Support/**` e `app/Exceptions/*`. Um deploy normal deixa o site em 500. | Incluir esses directórios nos grupos do `deploy.py` ou percorrer `app/` inteiro. Até lá, enviá-los explicitamente com `--file`. |
| P2 | Média | Ingest expõe `$e->getMessage()` (SQL, colunas, valores) ao cliente | Devolver um código genérico e uma referência, e registar o detalhe apenas no log |
| P3 | Média (funcional) | O backup de tenant fica inutilizável em qualquer instalação com super admin ou registos de plataforma: há linhas sem tenant em `users`, `sms_logs` e `user_activities`. | Dump filtrado por tenant (sem o dump completo). Não convém alargar a allowlist, porque o super admin entraria no dump. |
| P4 | Média (pré-existente, inventário) | Nenhum fluxo de venda valida o stock disponível. Uma venda de 9999 unidades foi aceite e o stock ficou em −9946. | Decisão de regra de negócio do proprietário. Não alterado. |
| P5 | Média (pré-existente) | Reposição web de password → 500, por divergência entre o modelo `TemporaryPassword` e o esquema | Alinhar o modelo ou uma migração. Envolve o `AdminController`/`UserController`, a decidir. |
| F07 | Baixa | Token de sync aceite na query string. Confirmado em produção de testes. | Ler apenas `X-Sync-Token`, `Bearer` ou o corpo (`$request->json()`/`request->request`), nunca a query |
| F05 | Baixa | Limite de resposta apenas via `Content-Length` | Callback `progress` do Guzzle que aborta quando o descarregado excede `max_response_bytes` |
| F06 | Baixa (não explorável neste host: sem variáveis de proxy) | O libcurl respeita `HTTP(S)_PROXY` | `CURLOPT_PROXY => ''` e `CURLOPT_NOPROXY => '*'` em `SyncHttp` |
| N1 | Informativo | `license_meta` sai não assinado, porque `LICENSE_META_*` não está configurado no servidor. Os clientes ignoram renovações. | Gerar as chaves com `zbiz:license:meta-keygen` e configurar a `.env`. É uma alteração de credenciais, que precisa de autorização. |
| N2 | Informativo | O TTL é aplicado só via `expires_at`, sem dupla verificação por `created_at` | Defesa em profundidade opcional |
| N3 | Informativo | O ingest confia nos totais enviados pelo cliente (`subtotal`, `total_amount`) | Recalcular no servidor, em linha com a C3 |

## 6. Dados de teste que permanecem

- Tenant 1:
  - utilizadores 8, 9 e 10 (desactivados);
  - produto 5 (stock −9946);
  - vendas 4 (200 MT) e 5 (999 900 MT), com movimentos e 2 transacções financeiras.
- Tenant 3 `s9-validacao-b`:
  - utilizador 11 (desactivado);
  - licença 2 (revogada);
  - produto 6;
  - vendas 6 e 7.
- Nenhum token activo. A remoção destes dados aguarda autorização.

## 7. Rollback

1. Repor os ficheiros a partir de `files-20261219-211910.tar.gz` (`app` e público). O `vendor` não mudou.
2. Restaurar a base de dados a partir de `db-…-20261219-211910.sql.gz`. Isto também elimina os dados de teste do §6.
   - Em alternativa, sem perder dados posteriores: `migrate:rollback --step=1` desfaz apenas o batch 2. As 4 migrações têm `down()` e as tabelas novas só contêm dados de teste.
3. Reconstruir as caches (`deploy.py --migrate` sem migrações pendentes, ou `optimize:clear` + `config:cache` + `route:cache`).

## 8. Veredicto

O ramo funciona no motor real (Percona 5.7.44), e as correcções C11 validadas em ambiente hospedado comportam-se como esperado.

**Prontidão comercial: NÃO APTO.** Pesam:
- P1 (processo de deploy);
- P2 (exposição de mensagens);
- P3 (backup de tenant inutilizável);
- P4 e P5 (pré-existentes);
- F05, F06 e F07 (abertos, baixos).

A compatibilidade com o MySQL 8.0 continua por validar.

## 9. Remediação (2026-12-20)

Commits:
- `1affa59` (P2, F05, F06, F07, N2, N3);
- `f364e82` (P4);
- `754abaf` (P3);
- `9333b0e` (P5);
- `c79ac09` (rotas e testes).

P1 foi corrigido no `deploy.py`, que é local e gitignored: o grupo cobre agora `app/` inteiro e o script aborta se algum PHP de `app/` ficar fora do deploy.

| Achado | Correcção | Validação no ambiente hospedado |
|---|---|---|
| P1 | `deploy.py` cobre `app/` e tem verificação de cobertura | O segundo deploy (35 ficheiros) correu sem incidente. 548 ficheiros iguais ao HEAD. |
| P2 | `PublicError`: as mensagens de negócio passam. SQL, PDO, erros PHP e caminhos dão uma mensagem genérica com referência, e o detalhe vai só para o log. Aplicado ao ingest e a 15 controladores e serviços. | Valor fora do intervalo → `invalid_values`, sem SQLSTATE nem SQL |
| P3 | `TenantScopedDumper`: exportação filtrada da empresa. Fail-closed perante tabelas não classificadas. Segredos e tabelas operacionais só com estrutura. O dump completo continua só para a plataforma. | Backup do tenant 1 criado (0600, sha256 OK): 1 linha em `tenants`, 0 dados de outras empresas, 0 tokens e 0 senhas temporárias. O restauro foi testado em SQLite e MariaDB. |
| P4 | `StockAvailability` com lock em todas as saídas (API, web, POS, crédito, pedidos, saídas manuais). Responde 422 `insufficient_stock`. Excepções: o canal `pos_offline`, o opt-in por empresa (`settings.allow_negative_stock`) e o opt-in global (`INVENTORY_ALLOW_NEGATIVE_STOCK`). | 9999 unidades com 49 em stock → 422 e stock inalterado. Venda normal → 201. |
| P5 | Modelo `TemporaryPassword` alinhado com o esquema, mais a migração `used_at` (batch 3). Reposição numa transacção. O login com a senha temporária já não a anula, por isso a troca é obrigatória. | Reposição → 200. Login com a temporária → `/password/change`. Dashboard bloqueado. A senha antiga deixa de funcionar. |
| F05 | Limite de resposta aplicado durante a transferência | Testes locais com servidor real |
| F06 | `CURLOPT_PROXY=''` e `NOPROXY=*` | Testes locais: o proxy não recebe nada |
| F07 | Credenciais só no cabeçalho ou no corpo | Query → 401. Corpo → 200. `verify-license` por query → 422. |
| N2 | TTL também por `created_at`, para tokens emitidos com expiração | Testes locais |
| N3 | Validação de intervalos. Totais divergentes ficam em `offline_sync_attempts` para revisão. | Total divergente → `created` e marcado para revisão |
| §6 | As 15 rotas sem método foram removidas (nenhuma estava referenciada) | Nenhuma rota aponta para um método inexistente |
| Testes | Ids fixos removidos (`SettingsUpdateTest`, `LocalCloudSyncTest`). Os testes deixam de escrever no `laravel.log` de desenvolvimento. | SQLite: 668 passed e 3 skipped. MariaDB: 672 passed. 0 falhas. |

Backup prévio ao segundo deploy: `/home2/fil59537/zbiz_s9_backups/20261219-220133/` (dump com sha256 `c7adaed7…fb0e`, restauro testado; tarball com sha256 `74b9a669…bd3`).

Pendente:
- **N1 (assinatura de `license_meta`): FECHADO em 2026-12-20.** As chaves ECDSA P-256 foram geradas no próprio servidor (a privada nunca saiu de lá) e acrescentadas ao `.env` remoto, com backup prévio em `.env.bak-s9-20261220-033627`. O kid é `lm-20261220-138e15` e as caches foram reconstruídas. A chave pública ficou como valor por omissão em `config/license.php` para as instalações locais. Verificação de ponta a ponta: um `license_meta` real do ingest hospedado é aceite localmente; com o conteúdo alterado ou outra empresa é recusado.
- **`AdminController` (ficheiro preservado):** 7 respostas ainda incluem `$e->getMessage()`, visíveis a admins com `manage_settings`. Também não tem a opção de interface para `allow_negative_stock`. Proposta: usar `PublicError::message($e)` nessas 7 linhas e acrescentar o campo à validação de `updateSettings`.
- **MySQL 8.0:** sem servidor disponível (não há Docker nem binário). O motor de produção, o Percona 5.7.44, está validado.
- **Dados de teste da S9 no servidor:** contas desactivadas e licença revogada. A remoção aguarda autorização.
- **Nota:** a exportação da empresa inclui `license_audit_logs.details`, que pode mencionar o email do operador da plataforma que emitiu a licença. Não há credenciais.
