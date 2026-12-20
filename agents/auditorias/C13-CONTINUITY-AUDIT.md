# C13 — Auditoria de continuidade

Data: 2026-12-20. Âmbito: repositório local, Git, documentação e verificações públicas (só leitura) de https://zbizplus.online.
Nada foi alterado no servidor: não houve `--plan`, deploy, migração nem pedidos autenticados.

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

### Commits locais posteriores à auditoria (sem push, sem deploy)
| Commit | Conteúdo |
|---|---|
| `795faf3` | Documentos C13 |
| `fc61a91` | A suite deixa de herdar a chave SMS real |
| `e054b35` | Recuperação por SMS (SEC-02, SEC-09, FUN-06) |
| `4ffdc39` | XSS nas notificações (SEC-03) |
| `ecec98f` | XSS nos carrinhos (SEC-14) |
| `086f13d` | Autorização na API v1 (SEC-04, SEC-16, FUN-08, FUN-09) |
| `38e3233` | Permissões na pesquisa web (SEC-15) |
| `43f3d9c` | Pesquisa em MySQL/MariaDB (FUN-10) |
| `c324384` | API pública (SEC-01) |
| (este commit documental) | Actualização dos documentos C13 e reavaliação |

**Diferença local/servidor:** o servidor continua em `c28ad5b` + as 2 alterações do dono. Ao C12-B por publicar juntam-se agora as correcções acima.

**Migrações:** nenhuma migração nova. Continua pendente no servidor só `2026_12_23_100000` (C12-B).

**Ficheiros preservados:** os 10 ficheiros preservados, `marketing/` e `__pycache__/` não foram tocados. A referência sha256 foi recriada depois de a pasta temporária da sessão ter sido limpa; as estatísticas do diff coincidem com as registadas antes.

---

## 1. Estado local

| Item | Valor | Evidência |
|---|---|---|
| Ramo | `feature/security-data-integrity` | `git branch --show-current` |
| HEAD | `97ab995` (`97ab99540153…`) | `git rev-parse HEAD` |
| Commits no ramo | 259 no total; 58 à frente de `main` | `git log --oneline \| wc -l`; `git log main..HEAD` |
| Remoto | o ramo **não existe** no `origin`, sem upstream | `git ls-remote --heads origin …` vazio; `git rev-parse @{u}` falha |
| Reescrita de histórico | nenhuma: o reflog mostra só `commit` desde o C12 (06:41 → 15:36) | `git reflog` |
| Working tree | só os 10 ficheiros preservados modificados, mais `__pycache__/` e `marketing/` por seguir | `git status --short` |
| Ficheiros preservados | intactos: 10/10 com o mesmo sha256 da linha de base de C12-B; o AdminController mantém as 3 URLs do dono | `sha256sum -c`; `git diff AdminController` |
| Ramo de auditoria | `feature/product-maturity-audit` em `b0c9c63` | `git log -1` |
| Worktree kilo | `30e743d` (movida por operação externa às 15:06; `b0e43aa` existe); não lhe toquei | `git worktree list`; reflog da worktree |
| `agents/` | **ignorada pelo Git** (`.gitignore:51`); o directório pedido `agentes/` não existe, por isso os relatórios foram criados em `agents/auditorias/` | `git check-ignore -v` |

### Commits C12 e C12-B (confirmados)

| Commit | Fase | Conteúdo |
|---|---|---|
| `2420ccb` | C12 §2 | baixa de stock atómica condicional |
| `9514425` | C12 §1 | definições só por tenant, erros genéricos, interruptor de stock negativo |
| `c8735db` | C12 §5 | `release_guard.py` |
| `4957bd5` | C12 §6 | remoção do `ON UPDATE CURRENT_TIMESTAMP` implícito |
| `c28ad5b` | C12 §6 | PDF, pesquisa, relatórios, páginas sem vista (**último código publicado**) |
| `30e743d` | C12 | documentação |
| `9539132` | C12-B | `pending_stock_review` |
| `84c86e0` | C12-B | prova de concorrência (opt-in) |
| `588b615` | C12-B | classes CSS das vistas |
| `77575eb` | C12-B | deploy de `vendor/` e `public/build/` |
| `4f9116f` | C12-B | plano de motor e backup compatível com MariaDB |
| `97ab995` | C12-B | documentação |

## 2. Migrações

- 71 ficheiros em `database/migrations`.
- Desde o código publicado (`c28ad5b`) só foi acrescentada uma: `2026_12_23_100000_create_stock_reviews_table.php`.
- **Pendente no servidor:** essa migração. As outras 70 foram aplicadas no C12 (relatório C12; não verificado de novo nesta fase, por não poder contactar a aplicação remota).
- Cinco migrações têm um `down()` sem efeito e não podem ser revertidas:
  - `2026_04_28_120000`
  - `2026_09_15_180000`
  - `2026_09_16_220000`
  - `2026_09_17_100000`
  - `2026_11_27_213000`

## 3. Diferenças entre o código local e o publicado

`git diff c28ad5b HEAD`: 24 ficheiros, +2240/−32. Fora de `docs/` e `tests/`:
- `app/Actions/Sales/CreateSaleFromPosAction.php`
- `app/Http/Controllers/{ReportController,SaleController,StockReviewController}.php`
- `app/Models/StockReview.php`
- `app/Services/Inventory/{StockManagerService,StockReviewService}.php`
- `app/Services/Pharmacy/PharmacyBatchService.php`
- `app/Services/Sales/SaleDeletionService.php`
- migração `2026_12_23_100000`
- `resources/views/{partials/sidebar,reports/sales_specialized,sales/index,sales/show,stock_reviews/index}.blade.php`
- `routes/web.php`
- `scripts/deploy/release_guard.py` (não é enviado ao servidor)

### Prova (só leitura, sem autenticação) de que o servidor está no estado C12

| Pedido público | Resultado | Interpretação |
|---|---|---|
| `GET /stock-reviews` | **404** | a rota C12-B não existe no servidor |
| `GET /stock-movements` | 302 → `/login` | uma rota existente responde com redirecção |
| `GET /up` | 200 | aplicação activa |
| `GET /api/v1/public/business/info` (sem cabeçalho de tenant) | 404 com a mensagem do controlador ("Negócio não encontrado.") | o endpoint público está activo; não foram pedidos dados de nenhum tenant |
| CSS servido (`app-laOT2FBO.css`) | sha256 diferente do `public/build` local | o build publicado não corresponde ao build local |

**Conclusão:** o servidor corre `c28ad5b` mais as alterações do dono. Isto é inferido da combinação acima e do relatório C12; não verifiquei os hashes no servidor (exigiria `--plan`, excluído por esta fase).

Os ficheiros onde estão os achados de segurança SEC-01 a SEC-04 são idênticos entre `c28ad5b` e o HEAD. Por isso esses achados aplicam-se ao servidor.

## 4. Rastreabilidade

Legenda: **L** = implementado localmente · **VL** = validado localmente · **VS** = validado no servidor · **P** = publicado · **—** = não.

| Trabalho | Implementado | Testado | Publicado | Evidência |
|---|---|---|---|---|
| A/B isolamento de tenants e modo suporte | L | VL (testes `Security/TenantIsolation*`, `SupportMode*`); mutação M1 detectada por 9 testes | P | docs `TENANT-ISOLATION-VALIDACAO-2026-12.md`; C13 mutação M1 |
| C1–C5 POS, preços, pagamentos, idempotência | L | VL (`Sales/*`, `POS/*`) | P | `POS-PRECOS-E-DESCONTOS.md` |
| C6 reconciliação financeira (serviços) | L | VL | P | `FINANCIAL-DATA-RECONCILIATION.md`; reconciliação histórica **não executada** como um todo |
| C7 auditoria da base de dados de produção | relatório | — | n/a | `PRODUCTION-FINANCIAL-RECONCILIATION-REPORT.md` |
| C8 credenciais | relatório | — | rotação **não feita** | `SECURITY-CREDENTIAL-ROTATION.md` |
| C9–C10 hardening e auditoria independente | L | VL | P | `C10-POST-C9-INDEPENDENT-AUDIT.md` |
| C11 remediação | L | VL; VS (S9, 42/42 no C12) | P | `C11-*.md`, `C12-FINAL-REMEDIATION.md` |
| C12 stock atómico, definições, release guard, Percona | L | VL; VS (reval 42/42, 135 rotas × 2 papéis) | P (`c28ad5b`) | `C12-FINAL-REMEDIATION.md` |
| C12 limpeza dos dados de teste hospedados | n/a | VS (0 órfãos; conta 4 reconciliada) | executado no servidor | `C12-FINAL-REMEDIATION.md §3` |
| C12-B `pending_stock_review` | L | VL (SQLite 698 / MariaDB 702 / concorrência 3/3) | **—** | commits `9539132`, `84c86e0`; `/stock-reviews` 404 no servidor |
| C12-B deploy de vendor/build | L | VL (servidor falso) | **—** (nunca usado no servidor) | `C12B-VENDOR-BUILD-DEPLOY.md` |
| C12-B backup compatível com MariaDB | L | VL (dump + restauro) | n/a (script local) | `4f9116f` |
| Migração do motor da base de dados | plano | VL (suite em MariaDB) | **—** | `C12B-DB-ENGINE-MIGRATION-PLAN.md` |

## 5. Divergências entre o documento de contexto, o Git e o servidor

| Tema | Contexto | Verificado | Decisão |
|---|---|---|---|
| Pasta de relatórios | `agentes/` | existe `agents/` (ignorada pelo Git) | relatórios em `agents/auditorias/`; **pede decisão**: versionar ou não |
| Servidor web | "Nginx / alojamento partilhado" | cabeçalho `Server: Apache` | registado; sem impacto nesta fase |
| Testes C12-B | "698 passados, 4 ignorados" | igual (reexecutado no C12-B) | — |
| Estado de deploy | servidor em C12 | consistente com as provas públicas | — |
