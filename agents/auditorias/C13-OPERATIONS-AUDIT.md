# C13 — Auditoria de operações

Data: 2026-12-20. Base: HEAD `97ab995`.

**Método:**
- leitura de `routes/console.php`, `config/logging.php`, `app/Console`, `app/Services/Backup*` e `scripts/deploy/release_guard.py`;
- os relatórios C11, C12 e C12-B;
- cabeçalhos públicos do servidor.

**Não houve acesso ao painel nem ao cron do servidor.** Tudo o que depende disso está marcado como **desconhecido**.

## 1. Situação actual

| Área | Situação | Evidência |
|---|---|---|
| Agendamento | Só `zbiz:sync-push` de 5 em 5 minutos | `routes/console.php` |
| Cron no servidor | **Desconhecido** se `schedule:run` está configurado | sem acesso |
| Backups da aplicação | Comandos existem (`BackupService`, `TenantScopedDumper`, `zbiz:backup-cloud-push`, `zbiz:backups:classify`), mas **sem agendamento** | `routes/console.php` |
| Backups do fornecedor | **Desconhecido** | — |
| Ensaio de reposição | Feito localmente no C12-B (dump → MariaDB `zbiz_restore`); nunca no servidor | relatório C12-B |
| Monitorização | **Nenhuma** (sem uptime externo, sem rastreio de erros, 0 `Log::critical`) | `grep` |
| Alertas | Nenhum | — |
| Logs | Canal `single`, sem rotação; `.env.example` com `LOG_LEVEL=debug` | `config/logging.php:21,57` |
| Endpoints de saúde | `/up`, `/api/health`, `/api/ping` (200) | pedidos públicos |
| Deploy | `release_guard.py`: staging, sonda HTTP, rollback, `--keep`/`--overlay`; assets por `--deploy-assets` (não usado no servidor) | C12 / C12-B |
| Rollback do código | Automático em falha da sonda | `release_guard.py` |
| Rollback da base | Só por backup (5 migrações com `down()` vazio) | DB-07 |
| Gestão de incidentes | Sem procedimento escrito | — |
| Actualizações de segurança | Dependências atrasadas (SEC-05); motor sem suporte (DB) | `composer audit` |

## 2. Achados

### OPS-01 — Sem backups agendados nem confirmação de backups do fornecedor
- **Severidade:** **High** (bloqueador).
- **Impacto:**
  - Uma falha do alojamento, um erro humano ou uma migração errada pode perder dados financeiros de todos os tenants.
  - RPO e RTO actuais: indefinidos.
- **Recomendação:** ver o plano, §3.1.
- **Teste necessário:** reposição mensal verificada (contagens e totais por tenant).
- **Estado:** aberto.

### OPS-02 — Reposição nunca ensaiada no ambiente de produção
- **Severidade:** High.
- **Recomendação:** um ensaio trimestral numa base separada do alojamento (ou local), com tempo medido (RTO real).
- **Estado:** aberto.

### OPS-03 — Sem monitorização nem alertas
- **Severidade:** High.
- **Impacto:** as falhas (500 nos relatórios, falha da sincronização, disco cheio) só são conhecidas quando o cliente reclama.
- **Recomendação:**
  - monitor de disponibilidade externo sobre `/up` (gratuito);
  - rastreio de erros (Sentry ou semelhante, com remoção de dados pessoais);
  - alerta de falha do cron e da sincronização.
- **Estado:** aberto.

### OPS-04 — Logs sem rotação e com nível debug
- **Severidade:** Medium.
- **Impacto:** disco cheio no alojamento partilhado; dados pessoais nos logs (SEC-12); webhooks sem autenticação podem encher o log (SEC-06).
- **Recomendação:** `LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=14`, `LOG_LEVEL=warning` em produção. Confirmar os valores reais do `.env` do servidor **sem os mostrar**.
- **Estado:** aberto.

### OPS-05 — Deploy de dependências (`vendor/`) não exercitado no servidor
- **Severidade:** Medium.
- **Evidência:** `--deploy-assets` foi implementado e testado localmente (C12-B), mas nunca corrido em produção. A actualização de segurança (SEC-05) depende dele.
- **Recomendação:** primeiro uso numa janela anunciada, com rollback pronto e o CSS do servidor preservado (o build local é diferente).
- **Estado:** aberto.

### OPS-06 — Sem procedimento de incidentes nem de notificação de violação de dados
- **Severidade:** Medium.
- **Impacto:** perante SEC-01 (fuga de dados já possível), não há passos definidos para avaliar, conter e comunicar.
- **Recomendação:** ver o plano, §3.5.
- **Estado:** aberto.

## 3. Plano operacional proposto

### 3.1 Backups — objectivo para o piloto: RPO ≤ 24 h, RTO ≤ 4 h
1. Confirmar com o fornecedor a política de backups (frequência, retenção, reposição por pedido) e registar a resposta.
2. Agendar `backup` diário da base (dump completo, comprimido) às 02:00, com retenção local de 7 dias e cópia **fora do alojamento** (cloud push já existente) com retenção de 30 dias.
3. Backup semanal de `storage/app` (logótipos, recibos).
4. Encriptar as cópias fora do alojamento.
5. Verificação automática: tamanho do ficheiro, integridade do arquivo e contagem de tabelas. Alertar se falhar.
6. Para o lançamento comercial: RPO ≤ 1 h (binlog ou dumps horários) e RTO ≤ 2 h.

### 3.2 Ensaio de reposição
- **Mensal:** repor o último backup numa base local descartável e comparar contagens e somas por tenant (vendas, transacções, stock).
- **Trimestral:** ensaio completo cronometrado (código e base), registando o RTO real.

### 3.3 Monitorização e alertas
| O quê | Como | Alerta |
|---|---|---|
| Disponibilidade | monitor externo a `/up` a cada 1–5 min | e-mail/SMS ao responsável |
| Erros 500 | rastreio de erros | novo erro ou pico |
| Cron/agendamento | `schedule:run` grava um "heartbeat"; o monitor verifica a idade | parado há mais de 15 min |
| Sincronização | falhas de `zbiz:sync-push` e ingest com erro | mais de N falhas por hora |
| Backups | estado do último backup | falha ou ausência há mais de 26 h |
| Disco | tamanho de `storage/logs` e da base | acima de 80% da quota |
| Certificado TLS | monitor externo | menos de 14 dias |

### 3.4 Logs
- `daily`, 14 dias, nível `warning` em produção;
- números de telefone mascarados;
- sem corpos de pedidos completos.

### 3.5 Incidentes
1. **Classificar:** S1 (indisponível ou fuga de dados), S2 (funcionalidade crítica degradada), S3 (outros).
2. **Conter.** Exemplo para SEC-01/02: desactivar a rota afectada com um deploy mínimo pelo `release_guard`, com rollback.
3. **Avaliar o impacto:** logs de acesso do alojamento (pedidos a `/api/v1/public/*` e `forgot-password`).
4. **Comunicar** aos clientes afectados, por escrito, em prazo definido.
5. **Corrigir** com um teste de regressão.
6. **Revisão pós-incidente** registada em `agents/`.

### 3.6 Deploy e rollback
- Manter `release_guard` com `--keep resources/views/welcome.blade.php --overlay app/Http/Controllers/AdminController.php` (alterações do dono).
- Antes de cada deploy:
  - suite verde (CI);
  - backup imediato da base;
  - migrações revistas (as que não se revertem exigem backup).
- Janela anunciada aos clientes; sonda automática; rollback automático do código; rollback da base só por backup.

### 3.7 Actualizações
- **Mensal:** `composer audit` e `npm audit --omit=dev`; actualizações de segurança via `--deploy-assets`.
- **Motor da base:** pedir ao fornecedor a migração para MariaDB 10.11 (ver C13-DATABASE-AUDIT).

## 4. Conclusão
As operações são o ponto mais fraco para a produção comercial. O processo de deploy é bom; backup verificado, monitorização e alertas não existem.

Sem OPS-01 a OPS-03 resolvidos, mesmo um piloto põe em risco dados financeiros reais.
