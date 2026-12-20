# C13 — Auditoria funcional

Data: 2026-12-20. Base: HEAD `97ab995`.

**Método:**
- leitura das rotas, dos controladores, das vistas e dos seeders de planos;
- execução da suite (702 casos, SQLite e MariaDB);
- sondas descartáveis.

**Não foi feito teste manual com utilizadores reais.**

**Classificação usada:**
- **Completo:** fluxo ponta a ponta com rota, interface e testes.
- **Parcial:** existe, mas com lacunas relevantes.
- **Só interface:** há ecrã, mas falta lógica ou rota.
- **Não implementado.**
- **Não testado:** implementado, mas sem teste automático.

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

### Estado dos achados funcionais
- **FUN-06:** VERIFIED LOCALLY (`e054b35`); servidor OPEN.
- **FUN-01 a FUN-05 e FUN-07:** OPEN, sem alteração.
- **Matriz §1:** a "Recuperação de palavra-passe por SMS" passa a "Completo localmente (por publicar)".

### Defeitos encontrados durante a remediação (corrigidos localmente)
| ID | Descrição | Estado local | Servidor |
|---|---|---|---|
| FUN-08 | `Api/V1/DebtController@index` e `OrderController@index/show` carregavam as relações inexistentes `debtItems`/`orderItems`: 500 sempre que havia dados | VERIFIED LOCALLY (`086f13d`, testes positivos em `C13ApiAuthorizationTest`) | OPEN |
| FUN-09 | `PATCH /api/v1/notifications/{id}/read` não gravava (`read_at` fora de `$fillable`) | VERIFIED LOCALLY (`086f13d`) | OPEN |
| FUN-10 | `/search` (tipo "all") dava 500 em MySQL/MariaDB: filtro por `categories.status`, coluna inexistente. O SQLite trata o identificador desconhecido como texto e não falhava | VERIFIED LOCALLY (`43f3d9c`; falha em MariaDB com o código anterior) | OPEN, presumivelmente afecta o servidor (Percona); não verificado lá |

---

## 1. Matriz funcional

### POS e vendas
| Funcionalidade | Estado | Evidência / nota |
|---|---|---|
| Venda no POS (dinheiro, M-Pesa/e-Mola manual, crédito) | Completo | `CreateSaleFromPosAction`; testes POS (24) e Sales (84) |
| Venda a crédito → dívida | Completo | `createDebtFromCreditSale`; testes |
| Numeração de facturas | **Parcial** | bloqueio por tenant no servidor; sem índice único; a sincronização aceita o número do cliente (FUN-02) |
| Anulação/eliminação de venda | **Parcial** | eliminação física (FUN-01) |
| Devoluções / notas de crédito | **Não implementado** | sem modelo, rota nem interface |
| Vendas offline (sincronização) | Completo | idempotente; `pending_stock_review` (C12-B); concorrência 3/3 |
| Revisão de stock de vendas offline | Completo localmente | C12-B, **não publicado** |
| Recibos e impressão (A4/térmica) | Completo | vistas de recibo; não há testes de layout |
| Cotações | Parcial / não testado | rotas e vistas existem; sem testes dedicados |

### Inventário
| Funcionalidade | Estado | Evidência / nota |
|---|---|---|
| Produtos, categorias, fornecedores | Completo | CRUD + testes de isolamento |
| Movimentos de stock | Completo | bloqueios; a mutação M2 é detectada |
| Lotes e validade (FEFO) | Parcial | lotes no formulário de produto; alertas de validade em `NotificationController.php:30-44`; poucos testes (Inventory 3) |
| Transferências entre filiais | **Só serviço, sem rota nem interface** | serviço e acção existem, sem rota; a funcionalidade `stock_transfers` é **vendida** no plano Business (`PlanSeeder.php:46`) — FUN-03 |
| Inventário físico (contagem) | **Não implementado** | — |
| Consulta de stock noutra filial | **Só interface/código morto** | `BranchProductInquiryController` sem rotas (ARC-03) |

### Finanças
| Funcionalidade | Estado | Evidência / nota |
|---|---|---|
| Contas financeiras e transacções | Completo | testes Finance (24) |
| Despesas com recibos | Completo, com problema | recibos no disco público (SEC-08) |
| Dívidas e pagamentos | **Parcial** | 5 caminhos de escrita (ARC-02); vencimento nunca automático (FUN-04) |
| Salários | Parcial | pagamento e recibo assinado; consulta de todos os tenants (SEC-10) |
| Relatórios | Parcial | funcionam com volume baixo; com 20 000 vendas no período há falha fatal (PERF-01); 10 vistas com classes Bootstrap (UX-03) |
| Exportações Excel/PDF | Parcial / não testado | síncronas e em memória |

### Gestão do negócio
| Funcionalidade | Estado | Evidência / nota |
|---|---|---|
| Filiais e multi-filial | Completo | módulo `multi_branch`; teste de alternância |
| Utilizadores, papéis e permissões | Completo na web | permissões em falta na API (SEC-04) |
| Planos, licenças e subscrições | Completo (atribuição manual) | testes Licensing (20) |
| Pagamento da subscrição por M-Pesa | **Parcial** | webhook robusto, mas `initiateC2B` nunca é chamado (doc 15) — FUN-05 |
| e-Mola | **Não implementado (integração)** | só existe como método de pagamento registado à mão |
| SMS (OTP, notificações) | Parcial | erro de normalização do número (FUN-06) |
| Backups | Parcial | comandos existem; sem agendamento (OPS-01) |
| Consola do dono (super admin) | Completo | C11; modo suporte; **alvo do XSS** (SEC-03) |
| Recuperação de palavra-passe por SMS | Parcial, vulnerável | SEC-02 |

### Verticais
| Vertical | Estado | Nota |
|---|---|---|
| Farmácia | Parcial | lotes e validade; receitas só como modelo (sem rota nem interface) |
| Restaurante | Parcial | mesas e cozinha existem; 6 testes nas verticais |
| Reprografia | Parcial | serviços como produtos; sem teste específico |
| Serviços / Retalho | Completo (uso genérico do POS) | — |

## 2. Achados

### FUN-01 — Vendas eliminadas fisicamente
- **Severidade:** High (fiscal e auditoria).
- **Evidência:** `app/Services/SaleDeletionService.php:79-80` (`delete()` sem `SoftDeletes` em `Sale`). O serviço repõe o stock e reverte as transacções, mas a venda e o número da factura desaparecem.
- **Impacto:** buracos na série de facturas sem registo de anulação; não há rasto para uma auditoria fiscal.
- **Recomendação:** substituir a eliminação por anulação (estado `cancelled`, motivo, utilizador, data), mantendo o número. Exige decisão de negócio e fiscal, que **não pode ser alterada em silêncio**.
- **Teste necessário:** a anulação mantém a linha e o número, reverte stock e finanças uma só vez, e aparece nos relatórios como anulada.
- **Estado:** aberto.

### FUN-02 — Unicidade do número de factura não garantida
- **Severidade:** Medium.
- **Evidência:** não há índice único `(tenant_id, invoice_number)`; `SyncIngestController.php:454` aceita o número enviado pelo cliente.
- **Impacto:** possíveis números duplicados entre o POS online e os clientes offline.
- **Recomendação:** antes de criar o índice único, medir duplicados existentes no servidor (consulta só de leitura, com autorização); depois, o servidor atribui os números.
- **Teste necessário:** duas vendas offline com o mesmo número não geram duplicado.
- **Estado:** aberto.

### FUN-03 — Funcionalidade vendida sem interface: transferências de stock
- **Severidade:** High (comercial).
- **Evidência:** `PlanSeeder.php:46` inclui `stock_transfers` no plano Business; não há rota nem vista.
- **Impacto:** cliente paga por uma funcionalidade que não pode usar.
- **Recomendação:** ligar o serviço existente a rotas e interface, com testes, ou retirar a funcionalidade da descrição do plano.
- **Estado:** aberto.

### FUN-04 — Dívidas nunca ficam vencidas automaticamente
- **Severidade:** Medium.
- **Evidência:** o job está vazio; a rota manual `debts/update-overdue-status` não tem botão na interface; só `zbiz:sync-push` está agendado.
- **Impacto:** relatórios de dívidas vencidas e alertas errados.
- **Recomendação:** comando agendado diário (por tenant) que actualize o estado.
- **Teste necessário:** dívida com data ultrapassada passa a `overdue` depois de correr o comando.
- **Estado:** aberto.

### FUN-05 — Pagamento de subscrição por M-Pesa incompleto
- **Severidade:** Medium (comercial).
- **Evidência:** o webhook e a confirmação estão implementados e testados (M5 detectada), mas `initiateC2B` não é chamado por nenhum fluxo.
- **Impacto:** a cobrança é manual.
- **Recomendação:** manter a cobrança manual no piloto; implementar o início do pagamento com sandbox **antes** do lançamento comercial.
- **Estado:** aberto.

### FUN-06 — Normalização do número de telefone para SMS
- **Severidade:** Medium.
- **Evidência:** `'258' . ltrim($digitsOnly, '258')`. A função `ltrim` remove **caracteres** e não um prefixo, por isso `841112233` fica `25841112233`, sem o `8` inicial. Confirmado na sonda OTP: o utilizador com o telefone `+258841112233` não era encontrado.
- **Impacto:** o OTP ou a notificação vão para outro número, ou o utilizador não é encontrado.
- **Recomendação:** remover o prefixo com `str_starts_with`/`substr`; testes com números 82, 84, 85, 86 e 87, com e sem `+258`.
- **Estado:** aberto.
- **Actualização (2026-12-20):** VERIFIED LOCALLY (`e054b35`). `App\Support\Phone\MozambiquePhone` retira o prefixo 258 em vez dos caracteres; 8 combinações de formato testadas. Servidor: **OPEN** (correcção não publicada).

### FUN-07 — Ausência de devoluções e de inventário físico
- **Severidade:** Medium (adopção).
- **Impacto:** o retalho e a farmácia precisam dos dois para fechar o mês.
- **Recomendação:** está no roadmap (P2), depois de corrigir os bloqueadores.
- **Estado:** não implementado.

## 3. Conclusão funcional
O núcleo POS → stock → finanças está implementado e testado para operação diária num tenant pequeno.

Bloqueiam a venda comercial em geral:
- a eliminação física de vendas (FUN-01);
- funcionalidades vendidas sem interface (FUN-03);
- cobrança de subscrição manual (FUN-05);
- falta de devoluções e de contagem de inventário (FUN-07).
