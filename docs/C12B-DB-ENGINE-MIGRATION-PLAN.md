# C12-B — Plano técnico: migração do Percona Server 5.7 para um motor suportado

Estado: **plano**. Nada foi alterado no servidor. A execução exige autorização própria (é uma operação
de infra-estrutura com corte de serviço) e as condições de ambiente do dono:
- identificação do ambiente;
- backup completo com restauro verificado;
- nenhum dado de terceiros.

## 1. Situação actual

- **Motor:** Percona Server 5.7.44-48, `explicit_defaults_for_timestamp=OFF`, na conta de alojamento
  partilhado do zbizplus.online (base `fil59537_zbiz_plus`, 70 migrações aplicadas).
- **Suporte:**
  - A série 5.7 está fora do suporte upstream: o MySQL 5.7 terminou em Outubro de 2023, e o Percona
    só dá suporte pós-EOL pago.
  - O MySQL 8.0 também já terminou (Abril de 2026). **Não é alvo.**
- **Riscos de ficar:** sem correcções de segurança; o comportamento implícito de `TIMESTAMP` já causou
  um defeito (resolvido pela migração `2026_12_22_100000`).

## 2. Alvos possíveis

| Motor | Suporte da comunidade até | Notas |
|---|---|---|
| **MariaDB 10.11 LTS** | 2028 | Validado aqui: suite completa a passar (ver §4). É o que os painéis cPanel mais oferecem. |
| MariaDB 11.4 LTS | 2029 | Mais longo; mesma família de compatibilidade. Não testado aqui. |
| MariaDB 11.8 LTS | 2028 | Não testado aqui. |
| **MySQL 8.4 LTS** | Abril de 2032 | O mais longo. **Não testado aqui**: não há MySQL 8 nem Docker neste ambiente. |

**Recomendação:**
- MariaDB 10.11 ou 11.4 se o alojamento o oferecer: é o caminho validado.
- MySQL 8.4 LTS se o alojamento só oferecer MySQL, ou numa VPS/serviço gerido. Neste caso, primeiro
  correr a validação do §4 contra uma instância 8.4 descartável.
- A escolha depende do que o fornecedor do alojamento permite. Num plano partilhado o motor costuma
  ser imposto: confirmar com o fornecedor (pedido de suporte) antes de tudo.

## 3. Diferenças conhecidas e estado da aplicação

| Tema | 5.7 → alvo | Estado no ZBIZ+ |
|---|---|---|
| `explicit_defaults_for_timestamp` | OFF no servidor actual; ON por omissão no MySQL 8.x e no MariaDB ≥ 10.10 | Já não há `ON UPDATE CURRENT_TIMESTAMP` implícito (migração C12 §6). Suite verde nos dois modos. |
| `sql_mode` | O Laravel (`strict => true`) define o modo por ligação | Independente do servidor. Suite verde com o modo nativo do MariaDB e com o modo Percona. |
| Palavras reservadas novas (`rank`, `groups`, `system`, `lead`, `window`, `row_number`…) | Erro de sintaxe se usadas sem aspas | Varrimento das 112 chamadas SQL cruas e das migrações: nenhuma ocorrência. |
| Funções removidas (`PASSWORD()`, `ENCRYPT()`, `SQL_CALC_FOUND_ROWS`, query cache) | Removidas ou obsoletas no 8.x | Nenhuma ocorrência. |
| `GROUP BY … ASC/DESC` e ordenação implícita do `GROUP BY` | Removidas no 8.0 | Nenhuma ocorrência. As listagens usam `ORDER BY` explícito. |
| Autenticação (MySQL 8.4) | `caching_sha2_password` por omissão; `mysql_native_password` desactivado | O `pdo_mysql` do PHP 8.3 suporta-o. Confirmar que o utilizador da aplicação é criado com o plugin por omissão e que a ligação é por socket/TLS (o `sha2` exige TLS ou RSA fora de socket). |
| Colação (MySQL 8.x) | Omissão `utf8mb4_0900_ai_ci` | A aplicação fixa `utf8mb4_unicode_ci` por ligação e nas tabelas. Manter as tabelas importadas em `utf8mb4_unicode_ci`; não misturar colações nos JOINs. |
| `mysqldump` | O do MariaDB recusa `--set-gtid-purged` | **Corrigido:** o backup do `release_guard` só usa a opção se o `mysqldump` do servidor a suportar. Sem isto, o backup prévio falhava no MariaDB e bloqueava todos os deploys. Validado com dump, `gzip -t`, restauro e checksums iguais. |
| Optimizador | Planos diferentes (8.x: hash joins, histogramas; MariaDB: optimizador próprio) | Funcionalmente coberto pela suite. Desempenho: comparar os relatórios mais pesados (`reports/*`) antes e depois. |
| Concorrência / bloqueios | InnoDB nos dois casos | Prova com processos paralelos (`tests/Concurrency`) verde no MariaDB 10.11. |

## 4. Validação já feita (local, MariaDB 10.11.14 descartável)

| Modo | Resultado |
|---|---|
| Modo Percona 5.7 (`explicit_defaults_for_timestamp=0`, `sql_mode` do servidor) | 702 testes, 0 falhas |
| Modo nativo MariaDB (omissões) | 702 testes, 0 falhas |
| Concorrência real (`ZBIZ_CONCURRENCY_DB`) | 3/3 (venda em excesso, mesma venda offline 6×, 5 regularizações simultâneas) |
| Backup → restauro do `release_guard` | dump válido; restauro com 60 tabelas e checksums iguais |

**A fazer antes de escolher MySQL 8.4:** a mesma bateria contra um MySQL 8.4 descartável, mais um
utilizador `caching_sha2_password` por TCP e por socket.

## 5. Procedimento de migração

**Preparação (sem impacto)**
1. Confirmar com o fornecedor:
   - motor e versão disponíveis;
   - se a migração é feita por ele ou por nós (nova base num servidor novo);
   - host e porta novos;
   - janela de manutenção.
2. Inventário da base actual:
   - tabelas, linhas e tamanho;
   - colação de cada tabela e coluna;
   - utilizadores e privilégios;
   - `SHOW CREATE TABLE` de todas as tabelas (base de comparação).
3. Restauro de ensaio. O último dump do `release_guard` é restaurado numa base de teste **no motor de
   destino**; correr a validação do §4 e o smoke das rotas (135 GET × 2 papéis) contra essa cópia.

**Corte (janela de manutenção; serviço em modo de manutenção)**

4. `php artisan down` com segredo de bypass. As vendas POS offline ficam na fila local dos
   dispositivos e sincronizam depois.
5. Backup completo final (`mysqldump --single-transaction --routines --triggers --hex-blob
   --default-character-set=utf8mb4`), mais `gzip -t` e sha256. Copiar para fora do servidor.
6. Criar a base no destino com `utf8mb4` / `utf8mb4_unicode_ci` e um utilizador com privilégios
   mínimos (sem `SUPER`, sem acesso a outras bases).
7. Importar o dump. Comparar:
   - contagem de linhas por tabela;
   - `CHECKSUM TABLE` das tabelas financeiras e de stock;
   - `migrations` (70 linhas);
   - `SHOW CREATE TABLE`: mesmos tipos e colações; sem `ON UPDATE` implícito.
8. Alterar no `.env` do servidor só `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`,
   com autorização específica para credenciais. Depois `config:clear`.
9. Verificações:
   - `release_guard --plan`: saúde, migrações pendentes = 0, versão do motor;
   - HTTP funcional;
   - smoke de rotas autenticadas;
   - uma venda de teste com reversão, **sem** transacções financeiras reais.
10. `php artisan up`. Vigiar `storage/logs` e as sincronizações offline durante 24 h.

**Rollback**
- Até ao passo 10: repor os valores anteriores do `.env` (a base 5.7 continua intacta e sem escritas
  desde o passo 4), `config:clear`, `up`.
- Depois do passo 10 há escritas novas no destino. Voltar ao 5.7 exige exportar o destino e
  importá-lo no 5.7. É possível porque o esquema não usa funcionalidades exclusivas do 8.x/MariaDB,
  mas é destrutivo para a base 5.7 e exige um novo backup e autorização.
- Manter a base 5.7 só de leitura durante pelo menos 7 dias antes de a remover.

## 6. Critérios de aceitação

- [ ] Contagens e checksums iguais entre a origem e o destino.
- [ ] `migrations_pending = []` e saúde da aplicação verde.
- [ ] Smoke de rotas: 0 erros 500.
- [ ] Suite e prova de concorrência verdes no motor de destino (já cumprido para o MariaDB 10.11).
- [ ] Backup do `release_guard` funcional no destino (dump + restauro de ensaio).
- [ ] Desempenho dos relatórios principais não pior do que 20 % face ao actual.

## 7. Fora do âmbito deste plano

- A mudança de alojamento (VPS ou serviço gerido), se o plano partilhado não oferecer um motor
  suportado.
- A rotação de credenciais (exige autorização específica).
