# C13 — Auditoria de cobertura de testes

Data: 2026-12-20. Base: HEAD `97ab995`.

Não há ferramenta de cobertura de linhas (sem pcov nem xdebug; a instalação exige autorização). Por isso, a eficácia foi medida com **testes de mutação manuais**: alterar o código, correr a suite e repor o ficheiro com verificação sha256. Todos os ficheiros foram repostos e verificados.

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

### Estado da cobertura depois da remediação local
**Suite actual:**
- SQLite: 802 passam, 4 ignorados (dependem de MariaDB).
- MariaDB 10.11 descartável (modo Percona): 806 passam.
- Antes: 702.

**Testes novos** (`tests/Feature/Security/`):
| Teste | Casos |
|---|---|
| `TestSuiteSmsSafetyTest` | 2 |
| `C13PasswordResetOtpTest` | 22 |
| `C13ToastXssTest` | 12 |
| `C13ClientTemplateXssTest` | 5 |
| `C13ApiAuthorizationTest` | 37 |
| `C13WebSearchPermissionTest` | 7 |
| `C13PublicApiExposureTest` | 19 |

**Mutações:**
| ID | C13 | Agora |
|---|---|---|
| M6 (OTP não comparado) | sobrevivia | 4 falhas |
| M7 (só filtro manual de tenant na API) | sobrevivia | continua a sobreviver, o que é esperado: a redundância do `TenantScope` cobre-o. M7 + `TenantScope` desligado: 1 falha |

Mutações novas detectadas: limite de tentativas, `x-html`, `json_encode` sem HEX, verificação do dono da notificação, `per_page`, limite da API pública, estado do tenant público, produto serializado completo.

**Matriz §4, linhas com mudança de risco:**
| Módulo | Risco |
|---|---|
| API v1 (isolamento e permissões) | Alto → Baixo localmente |
| Recuperação de palavra-passe | Alto → Baixo localmente |
| XSS / saída de vistas | Alto → Médio (sem testes de browser nem CSP) |
| API pública | Alto → Baixo localmente |

**Continua em aberto:**
- CI;
- testes de browser (SEC-14 sem execução real de JavaScript);
- cobertura medida;
- relatórios;
- devoluções.

**Lição nova:** o SQLite aceita identificadores inexistentes entre aspas como texto (FUN-10), por isso a suite em MariaDB é necessária, não opcional.

---

## 1. Inventário

| Indicador | Valor |
|---|---|
| Métodos de teste | 656 (702 casos com data sets) |
| Testes unitários (`tests/Unit`) | 0 |
| Testes de browser / E2E | 0 |
| Testes de concorrência (opt-in, processos paralelos) | 3 |
| CI (`.github/workflows`) | **inexistente** |
| Cobertura de linhas | não medida |

### Resultados das execuções (locais)

| Motor | Resultado |
|---|---|
| SQLite em memória | 698 passaram, 4 ignorados (dependem do MariaDB) |
| MariaDB 10.11 em modo Percona (`explicit_defaults_for_timestamp=0`) | 702/702 |
| MariaDB 10.11 nativo | 702/702 |
| Concorrência (MariaDB) | 3/3 |

**Não foi corrida nenhuma suite contra Percona 5.7 real nem contra MySQL 8.4.**

## 2. Distribuição por área

| Área | Testes | Peso |
|---|---|---|
| Security (isolamento, permissões, fail-closed) | 297 | alto |
| Sales | 84 | alto |
| POS | 24 | médio |
| Finance | 24 | médio |
| Licensing | 20 | médio |
| Auth | 15 | baixo |
| Sync | 15 | médio |
| Payments (M-Pesa) | 12 | médio |
| Verticals | 6 | baixo |
| MultiTenancy | 5 | (complementa Security) |
| Owner | 4 | baixo |
| Inventory | 3 | **muito baixo** |
| Order | 3 | **muito baixo** |
| Backup | 3 | baixo |
| Concurrency | 3 (opt-in) | — |

## 3. Testes de mutação

| ID | Mutação | Testes que falharam | Veredicto |
|---|---|---|---|
| M1 | `TenantScope` deixa de filtrar | 9 | detectada |
| M2 | verificação de stock `>=` removida | 7 | detectada |
| M3 | verificação de permissões devolve sempre verdadeiro | 21 | detectada |
| M4 | `isPending` (`pending_stock_review`) removido | 1 | detectada (frágil: 1 teste) |
| M5 | segredo do webhook M-Pesa não verificado | 1 | detectada (frágil) |
| **M6** | **OTP de reposição não comparado** | **0** | **sobreviveu** |
| **M7** | **filtro de tenant removido em `Api/V1/ExpenseController@index`** | **0** | **sobreviveu** |

As mutações M6 e M7 mostram que **as rotas da API v1 e o fluxo de recuperação por SMS não têm testes que protejam o comportamento correcto.** Coincidem com SEC-02 e SEC-04.

## 4. Matriz módulo × lacunas × risco

| Módulo | Testes existentes | Lacunas | Risco |
|---|---|---|---|
| Isolamento de tenants (web) | Muitos (Security 297) | consola/filas sem contexto (ARC-05) | Baixo |
| Isolamento de tenants (API v1) | Poucos | índices da API sem teste cruzado (M7) | **Alto** |
| Permissões (web) | M3 detectada por 21 testes | — | Baixo |
| Permissões (API v1) | nenhum de paridade | 24 rotas sem permissão (SEC-04) | **Alto** |
| Recuperação de palavra-passe | revogação de tokens | OTP, limite de tentativas, normalização do número (M6, FUN-06) | **Alto** |
| XSS / saída de vistas | nenhum | toasts `x-html` (SEC-03) | **Alto** |
| API pública | nenhum | fuga de dados (SEC-01) | **Alto** |
| POS e vendas | 108 | devoluções inexistentes; anulação | Médio |
| Numeração de facturas | parcial | duplicados via sincronização | Médio |
| Stock / inventário | 3 + POS | lotes, FEFO, validade, transferências | Médio |
| Dívidas | parte de Sales/Finance | paridade dos 5 caminhos (ARC-02); vencimento | Médio |
| Finanças | 24 | exportações | Médio |
| Relatórios | quase nenhum | totais, volume e memória (PERF-01) | **Alto** |
| Sincronização offline | 15 + concorrência 3 | número de factura do cliente | Médio |
| M-Pesa | 12 | início do pagamento inexistente | Médio |
| Licenças e planos | 20 | módulos do plano na API | Médio |
| Backups | 3 | reposição de ponta a ponta automatizada | Médio |
| Uploads | nenhum | SVG, ficheiros públicos (SEC-08) | Médio |
| Verticais | 6 | restaurante, farmácia, reprografia | Médio |
| Interface (vistas) | renderização parcial | rotas inexistentes em vistas (ARC-03); classes CSS | Médio |

## 5. Recomendações (por ordem)
1. **CI mínimo**: suite em SQLite e em MariaDB a cada commit (GitHub Actions ou equivalente). Sem CI, a qualidade depende de execuções manuais.
2. Testes de regressão para cada achado High (SEC-01 a SEC-04), escritos **antes** da correcção e confirmados por mutação (M6 e M7 devem passar a ser detectadas).
3. Teste de paridade web/API gerado a partir da tabela de rotas.
4. Testes de caracterização dos relatórios (totais) e um teste de volume com limite de memória.
5. Smoke de renderização de todas as vistas (detecta rotas inexistentes e erros de Blade).
6. Mais testes para os casos com um único teste (M4, M5).
7. Medir a cobertura com pcov, quando autorizado.

## 6. Conclusão
A suite é forte onde o projecto investiu (isolamento web, vendas, sincronização) e fraca precisamente onde estão as vulnerabilidades confirmadas: API, recuperação de palavra-passe, saída HTML e relatórios.

**O número de testes que passam (702) não é, por si, prova de prontidão.**
