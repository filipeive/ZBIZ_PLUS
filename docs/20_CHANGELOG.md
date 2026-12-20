# CHANGELOG: ZBIZ+
## `docs/20_CHANGELOG.md`

Todas as alterações notáveis no projeto ZBIZ+ serão documentadas neste arquivo.
O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/), e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

---

## [Unreleased]

### Added (C12-B: vendas offline sem stock, `pending_stock_review`)
- Uma venda POS offline sem stock suficiente, com o stock negativo desactivado, é **sempre registada e sincronizada**:
  - desconta-se só o stock existente (nunca abaixo de zero);
  - a falta fica numa revisão de stock (`stock_reviews`, venda com `stock_review_status = pending`).
- Regularização só por quem tem `adjust_stock`, com motivo obrigatório. Duas opções:
  - "registar entrada em falta": movimentos de entrada e saída novos;
  - "aceitar divergência": sem movimento.
- A venda, os itens e os movimentos originais nunca mudam; tudo é auditado.
- Idempotente perante sincronizações repetidas e concorrentes: sem movimentos nem transacções duplicados.
- Interface: página "Revisões de Stock" com contador na barra lateral, aviso na venda, filtro `?stock_review=` na lista de vendas e resumo à parte no relatório de vendas.
- Uma venda com revisão pendente não pode ser eliminada. O POS online continua a recusar vendas sem stock.
- Deploy: `release_guard.py --deploy-assets` para `vendor/` e `public/build/`, com staging verificado por sha256, sonda de arranque, troca atómica e reposição automática. Ver `docs/C12B-VENDOR-BUILD-DEPLOY.md`.
- Plano de migração do Percona 5.7: `docs/C12B-DB-ENGINE-MIGRATION-PLAN.md`.

### Fixed (C12-B)
- Backup do `release_guard` compatível com o `mysqldump` do MariaDB (`--set-gtid-purged` condicional).
- Uma falha remota no `release_guard` passa a abortar de forma controlada, em vez de terminar com um traceback.

### Fixed (C12: correcção final; detalhe em `docs/C12-FINAL-REMEDIATION.md`)
- Stock: as saídas são um `UPDATE` condicional atómico (`stock_quantity >= ?`). Sem stock negativo também entre pedidos concorrentes, salvo permissão da empresa ou `INVENTORY_ALLOW_NEGATIVE_STOCK`. Abrange vendas, pedidos, dívidas, saídas manuais e reversões de compras.
- Definições: interruptor "stock negativo" por empresa, auditado. Sem recurso à empresa 1 nem a definições globais sem contexto. Os erros já não mostram detalhes internos.
- Base de dados: removido o `ON UPDATE CURRENT_TIMESTAMP` implícito (Percona/MySQL 5.7) de `cash_shifts.opened_at` e `temporary_passwords.expires_at`.
- PDF no alojamento ("Cannot resolve public path"), pesquisa de produtos nas vendas, relatório de lucros e perdas da API, relatório de despesas e insights corrigidos. As páginas sem vista redireccionam.
- Deploy: `scripts/deploy/release_guard.py` com fonte limpa, cobertura, backup, sha256 antes e depois, verificação da aplicação e HTTP, e rollback testado.

### Security (C11 — correcção dos achados C10; detalhe em `docs/C11-SECURITY-REMEDIATION.md`)
- C11.1 (F03): sem palavra-passe por omissão do super admin. `zbiz:super-admin:create` e `zbiz:super-admin:reset-password` exigem palavra-passe forte explícita; o seeder nunca repõe nem imprime palavras-passe; seeders de demonstração bloqueados fora de local/testing.
- C11.2 (F01): política central de definições sensíveis. Chaves normalizadas independentemente da colação, credenciais de integração só pelo endpoint dedicado, payloads aninhados e variantes recusados, auditoria sem valores.
- C11.3 (F02): delegação de permissões. Ninguém concede o que não pode delegar nem altera o próprio papel; `super_admin` não é atribuível a terceiros; hierarquia sobre os alvos (web e API). **API:** `/api/v1/users` passa a exigir `manage_users`.
- C11.4 (F09): o serial da licença é mascarado no perfil e nunca é serializado; ingest e upload de backup só aceitam licenças utilizáveis (não expiradas): 403 `license_not_usable`.
- C11.5 (F10): `/admin/logs*` exclusivo da plataforma; "limpar" arquiva em vez de apagar; operações auditadas.
- C11.6 (E2): tokens Sanctum com expiração (30 dias), expiração por inactividade, revogação ao mudar ou repor a palavra-passe e ao desactivar a conta, conta inactiva sem acesso (401), listagem e revogação de tokens; o login devolve `expires_at`.
- C11.7 (F04): `zbiz:sync-push` só marca os registos confirmados pela nuvem; exit code 0, 1 ou 2 (parcial); o ecrã mostra sucesso, parcial ou erro real.
- C11.8 (F08/E4): backups fail-closed. Ficheiros antigos ficam "unclassified" até `zbiz:backups:classify`; o dump só é do tenant se a base não tiver dados de outros tenants ou da plataforma.
- Secção 6 (E3): removida a rota pública `/register/verify-admin`; `orders/*/create-debt` e `process-completion` exigem `create_debts`/`create_sales`; as restantes 15 rotas sem método estão documentadas.
- Secção 7 (E1): renovação de licença por sync só com `license_meta` assinado (ECDSA P-256, `kid`); `verify-license` sem e-mail, telefone nem NUIT; activação sem expiração válida recusada.

### Audit (C10 — auditoria independente pós-C9, sem correcções funcionais)
- Adicionados testes `c10-audit` (35): matriz SSRF com servidores HTTP locais e curl real (fixação de IP, redireccionamentos, limites, timeouts); sync-push ponta a ponta (falhas mantêm registos pendentes); caracterização dos achados C10-F01–F10.
- Documentados `docs/C10-POST-C9-INDEPENDENT-AUDIT.md` e `docs/C10-DEPLOY-READINESS-CHECKLIST.md`. Conclusão: **NÃO APTO**. C9.2 parcialmente corrigido (F01, F02, F09); novo risco crítico potencial no `SuperAdminSeeder` (F03); MySQL 5.7.44 não validado em execução.

### Security
- C9.1: o token mestre de sincronização deixa de ter valor por omissão. Sem `CLOUD_SYNC_TOKEN`/`SYNC_TOKEN` a autenticação por token mestre fica desactivada, e o antigo valor público é sempre recusado. O envio de backups com o token mestre exige um `tenant_id` existente. `sync:push`, `zbiz:backup-cloud-push` e `zbiz:offline-setup` não usam nem escrevem um token por omissão.
- C9.2: o token de sincronização nunca é mostrado nas definições nem devolvido em JSON (só "configurado"/"não configurado"); o serial da licença aparece pelos últimos 4 caracteres. A nova permissão `manage_integrations` controla o endpoint dedicado `POST /settings/sync/credentials`; os formulários gerais deixam de gravar credenciais. `Tenant::settings` não é serializado.
- C9.3: "Testar ligação", o envio de backups e os comandos de sync só usam destinos configurados no servidor: HTTPS, hosts do operador (`CLOUD_SYNC_URL`, `SYNC_ALLOWED_HOSTS`), sem loopback, IPs privados, link-local ou CGNAT, com IP fixado, sem seguir redireccionamentos, com timeouts e limite de resposta. O token do ambiente só vai para o host de `CLOUD_SYNC_URL`.
- C9.4: backups com propriedade registada (`backup_records`, migração aditiva). Num servidor com várias empresas os dumps são de plataforma (só o super admin); numa instalação com uma só empresa são dessa empresa. Download, eliminação e envio por uuid com autorização no servidor e auditoria. Os ficheiros antigos são mantidos e adoptados. A password da base de dados deixa de passar pela linha de comandos do `mysqldump`.
- C9.5: o registo público da API (`/api/v1/auth/register`) fica desactivado (403 uniforme, sem criar contas nem tokens, tentativas registadas). Rate limiting por IP em login, registo e reposição de senha da API.
- `TenantScope` falha fechado: num pedido HTTP sem tenant resolvido, consultas a modelos com `BelongsToTenant` não devolvem linhas (antes devolviam as de todos os tenants). Consola e filas mantêm o comportamento anterior.
- Novo middleware `tenant.required`: utilizador autenticado sem tenant (não super admin) recebe 403 nas rotas de tenant (web e API).
- Modo suporte exige super admin e `support_owner_id` igual ao utilizador; sessões inválidas são descartadas e registadas. Início e fim do modo suporte ficam em log.
- `current_tenant_id` da sessão só é aceite para super admin.
- Route model binding limitado ao tenant activo: `IdentifyTenant` corre antes de `SubstituteBindings` e o novo guarda `EnforceTenantRouteBindings` devolve 404 a modelos vinculados de outro tenant (web e API), incluindo o super admin em modo suporte e modelos sem scope (`User`, `Branch`).
- `TenantContext` reposto no início de cada pedido (sem herança de tenant entre pedidos em processos persistentes).
- Em modo suporte a consola do dono fica bloqueada (403) excepto "sair do modo suporte"; listagens de utilizadores e folha salarial limitadas ao tenant suportado; ligação "Control Center SaaS" oculta durante o suporte.
- `RestaurantTable` e `CashShiftAudit` passam a usar `BelongsToTenant`.
- `Setting::get/set` deixam de ler ou escrever definições de outro tenant.
- Teste de arquitectura para modelos com `tenant_id` sem scope.
- Gestão de utilizadores isolada por tenant: rotas `/users/{user}` devolvem 404 para utilizadores de outro tenant; antes um admin de tenant podia editar qualquer utilizador, incluindo o super admin.
- Só o super admin pode atribuir o papel `super_admin` (utilizadores e perfil).
- Pesquisa de funcionários, listas de dívidas, pesquisa global e relatório de despesas limitados ao tenant.
- Cotações passam a exigir `create_sales`/`view_sales`; conversão protegida contra dupla submissão.
- Preço de venda decidido pelo servidor (POS, POS offline, API v1, venda manual): um preço diferente do preço efectivo do produto exige a nova permissão `override_price` (por defeito só gerente e admin) e um motivo obrigatório, e fica auditado com utilizador, tenant, valor autorizado, valor aplicado e motivo.
- Descontos exigem a nova permissão `apply_discount` (por defeito gerente, caixa e staff, como antes) e nunca excedem a linha nem o subtotal; o total não pode ficar negativo. A definição "Permitir Descontos no POS" passa a ser aplicada no servidor.
- Desconto pós-venda (web e API) exige `edit_sales` e `apply_discount`; valores acima da linha ou do subtotal são recusados em vez de limitados em silêncio; vendas sem preço original ou com desconto global não distribuído são recusadas para não corromper o total.

- Pagamentos: valor pago validado no servidor em todos os canais (POS, offline, venda manual, API v1); pagamento insuficiente devolve 422 em vez de ser elevado em silêncio; entrada a crédito acima do total recusada.
- Não é possível passar uma venda de/para crédito pela edição web ou pela API (a venda pareceria paga com a dívida activa).
- `finances:sync-missing-sales` deixa de lançar vendas na conta de outra empresa ou numa conta sem tenant: conta resolvida pelo tenant e filial da venda, sem criação automática de contas, idempotente e atómico por venda; nova opção `--tenant`.
- Guarda no razão: lançamentos numa conta de outro tenant são recusados.
- Vendas offline rejeitadas devolvem HTTP 422, ficam na fila local para revisão e só são reenviadas por utilizador com `override_price`, com motivo.

### Fixed
- Teste de backup na nuvem: a fixture cria o tenant com o id pretendido (falhava em MariaDB).
- Webhook M-Pesa obtém a subscrição explicitamente pela chave do pagamento (necessário com o scope a falhar fechado).
- Editar utilizador com nova senha, desactivar utilizador e invalidar senhas temporárias davam erro SQL (coluna `used` inexistente).
- POS reutiliza a chave de idempotência em novas tentativas, evitando vendas duplicadas quando a resposta se perde.
- Vendas POS e API registam `original_unit_price` com o preço aplicado (antes 0 no POS), evitando que um desconto pós-venda zerasse o total.
- Totais de linha do POS calculados em aritmética decimal (bcmath), sem erros de arredondamento de `float`.
- Venda manual: totais e distribuição do desconto geral em decimal, com os cêntimos residuais repartidos de forma exacta (antes a soma das linhas podia diferir do total em 1 cêntimo).
- Venda manual sem `customer_phone` ou `notes` no pedido dava erro; os campos passam a ser opcionais.
- API v1: vendas sem lançamento no razão, vendas a crédito sem dívida, descontos sem relançamento e eliminação sem estorno.
- Edição de venda: M-Pesa e e-Mola eram oferecidos no formulário mas recusados pela validação.
- POS offline: a fila deixa de poder ser esvaziada quando a resposta não traz resultados; a mensagem de sucesso só conta vendas efectivamente gravadas.
- Testes: `memory_limit` de 512M na configuração PHPUnit (a suite completa excedia os 128M por omissão).
- Pagamentos de dívidas idempotentes: o formulário e a API (`Idempotency-Key`) enviam uma chave por pagamento, com índice único `(debt_id, idempotency_key)`. Um duplo clique ou um reenvio já não regista dois pagamentos nem dois recebimentos; a mesma chave com outro valor é recusada.
- API v1 de dívidas: os pagamentos passam a usar a acção da web (lock, saldo validado, recebimento no razão, métodos válidos); `mark-as-paid` exige o meio de pagamento e regista o pagamento do saldo (antes marcava como paga sem receber); cancelar só dívidas activas ou parcialmente pagas, com devolução do stock das dívidas de produtos; eliminar só dívidas canceladas e sem pagamentos.
- Eliminar uma venda (web e API) repõe o stock da filial e o global tal como foram descontados (a web repunha só o global e a API nada), estorna o razão do tenant da venda, fica auditado e não repete efeitos em pedidos simultâneos. Vendas com dívida, encomenda ou cotação associada deixam de poder ser eliminadas isoladamente.

### Added
- Documentação da Fase A de endurecimento (`docs/SECURITY-HARDENING-PHASE-A.md`) e script de verificação da migração para uma instância MySQL 5.7 descartável (`scripts/security/c9-migration-compat-check.sh`, ainda não executado em 5.7).
- Auditoria de credenciais e plano de rotação e invalidação de sessões (`docs/SECURITY-CREDENTIAL-ROTATION.md`), inventário só de leitura sem valores (`docs/sql/credential-exposure-inventory.sql`) e 12 testes de caracterização (`tests/Feature/Security/CredentialExposureCharacterizationTest.php`). Nenhuma credencial foi rodada nem revogada.
- Relatório da auditoria só de leitura de uma cópia da produção (`docs/PRODUCTION-FINANCIAL-RECONCILIATION-REPORT.md`): razão consistente, 3 contas sem tenant vazias, propostas para o provisionamento de contas e a data da migração de idempotência (não aplicadas).
- Auditoria de reconciliação financeira só de leitura (`docs/sql/financial-reconciliation-audit.sql`) e plano de migração histórica (`docs/FINANCIAL-DATA-RECONCILIATION.md`), não executado.
- Coluna `debt_payments.idempotency_key` com índice único `(debt_id, idempotency_key)` (migração aditiva).
- Tabela `sale_adjustment_audits` (migração aditiva) e modelo `SaleAdjustmentAudit` com `BelongsToTenant`.
- Tabela `offline_sync_attempts` (migração aditiva) e modelo `OfflineSyncAttempt`; modal "Vendas offline por rever" no POS.
- `FinancialAccountResolver`, `SaleLedgerBackfillService`, `SalePaymentService`.
- Documentação: `PAGAMENTOS-E-RAZAO-FINANCEIRO.md`.
- `SalePricingService`: preço autorizado, verificação de permissões de preço/desconto e aritmética monetária decimal.
- Design tokens de marca por tenant (`brand_color_tokens()`, `partials/brand-tokens`, `resources/css/tokens.css`, Tailwind `tenant-*`/`status-*`), aplicados aos componentes `x-ui`, POS, barra superior e dashboard.
- Documentação: `MATURITY-AUDIT-2026-12.md`, `16-IMPLEMENTATION-GAPS.md`, `08-TENANT-BRANDING-AND-THEMES.md`, `09-I18N-AND-LOCALIZATION.md`, `17-COMPETITIVE-BENCHMARK.md`.

---

## [1.0.22] - 2026-09-17 - Catálogo Nacional Farmacêutico MZ, Cofre de Backup em Nuvem e PWA Mobile
### Added & Improved
- **Catálogo Nacional Farmacêutico de Moçambique (`zbiz:seed-pharma-catalog`):** pré-população oficial com mais de 60 medicamentos de alta rotatividade, substância ativa (DCI), dosagem, isenção Art. 9º CIVA e rastreabilidade FEFO/ANARME.
- **Cofre de Backup em Nuvem Central (`/api/sync/backup-upload`, `zbiz:backup-cloud-push`):** envio seguro de dumps SQL para o servidor central com autenticação por chave de licença e isolamento por tenant.
- **PWA & Navegação Mobile (`resources/views/layouts/app.blade.php`, `public/manifest.json`):** Bottom Navigation Bar responsiva com acesso rápido a Dashboard, Stock, Caixa PDV, Vendas e Menu, além de refinamentos visuais Soft UI Evolution.
- **Multitenancy nas Definições:** correção do índice único de `settings` para suportar chaves isoladas por tenant (`tenant_id + key`).

---

## [1.0.21] - 2026-09-16 - Login Flexível, SMS OTP, Fecho A4, Turno Diário Obrigatório e Isolamento do Ledger
### Added & Improved
- **Autenticação Flexível & Recuperação por SMS OTP:** login unificado por E-mail, Nome de Utilizador, Telemóvel (Vodacom/Tmcel/Movitel) ou Código de Colaborador, e recuperação de palavra-passe via SMS OTP.
- **Racionalização financeira:** removida a duplicação do saldo no Dashboard, substituída por Fluxo Líquido do Mês; Finanças passou a apresentar Liquidez Atual com descrição de caixa, carteiras e contas operacionais.
- **Isolamento do ledger por tenant/filial:** a sincronização de recebimentos de vendas passou a resolver contas financeiras dentro da empresa e filial corretas, evitando associação por slug global.
- **Controlo diário de turnos no POS:** operadores não administradores precisam abrir o caixa do dia antes de finalizar vendas; a regra é aplicada na interface, no endpoint de venda e na sincronização offline.
- **Relatório de Fecho de Caixa A4:** adicionada a rota `/cash-shifts/{shift}/receipt-a4`, com resumo financeiro, auditoria de numerário, diferença e assinaturas para arquivo.
- **Procedimento para turnos antigos:** documentada a regularização administrativa com contagem física e justificação obrigatória, sem encerramento automático com valores presumidos.
- **Alertas automáticos de validade por filial:** o dashboard consulta lotes vencidos e próximos do vencimento (90 dias) da filial ativa, atualiza a cada 30 segundos, exibe estados de carregamento/erro e oferece som configurável com Web Audio API.
- **Consultas de produto entre filiais:** adicionado fluxo protegido por tenant para solicitar disponibilidade de produto a outra filial, responder, cancelar e acompanhar o estado da consulta.
- **Proteção reforçada do Owner:** rotas `/owner` e `/owner/tenants` passam a exigir explicitamente o middleware de Super Admin, preservando o fluxo de suporte/impersonation.
- **Módulo Restaurante — Mesas & Sala:** página Tailwind disponível para tenants restaurante com estados livre, ocupada, reservada e limpeza, e vínculo opcional entre encomendas e mesas (`docs/07_VERTICAL_MODULES.md`).

---

## [1.0.20] - 2026-09-14 - Clientes, Fornecedores, Fecho Cego de Caixa, IVA Modelo A, Backups e Identidade Visual Dinâmica
### Added & Improved
- **Gestão Integral de Clientes & Vínculo no POS (`CustomerController`, `/customers`, `pos/index.blade.php`):**
  - Módulo completo de clientes: cadastro de razão social, nome comercial, NUIT, telefone, email, endereço e limites de crédito.
  - Extrato detalhado de histórico de compras e saldo devedor em aberto.
  - Seleção e cadastro rápido de clientes diretamente no balcão de vendas do POS sem interromper o atendimento.
- **Gestão de Fornecedores & Vínculo nos Produtos (`SupplierController`, `/suppliers`, `products/`):**
  - Cadastro de fornecedores e distribuidores farmacêuticos com prazos de pagamento acordados e controle de ativação/desativação.
  - Vínculo direto de fornecedor em cada produto (`products.supplier_id`) nos formulários de criação, edição e monitorização de reposição de estoque.
- **Fecho Cego de Caixa Anti-Fraude com Calculadora de Meticais (`CashShiftController`, `/cash-shifts`, `/pos`):**
  - Implementação do conceito contábil de Fecho Cego: o operador de caixa encerra o turno declarando o valor físico em mãos sem que o sistema informe o saldo esperado previamente.
  - Calculadora rápida embutida para contagem de todas as cédulas e moedas de Meticais (MZN 1000, 500, 200, 100, 50, 20 e moedas).
  - Vínculo das vendas ao turno ativo (`sales.cash_shift_id`).
  - Apuramento instantâneo de quebra/sobra de caixa para auditoria gerencial e emissão de comprovativo térmico Fecho Z (80mm/58mm).
- **Fiscalidade Moçambicana: Mapa de IVA Modelo A e Alternância no POS (`TaxReportController`, `/reports/tax-iva`):**
  - Suporte à legislação moçambicana do Código do IVA (CIVA): taxa normal de 16% vs isenção nos termos do Artigo 9º do CIVA (produtos farmacêuticos e saúde).
  - Botão de alternância fiscal no Terminal POS (IVA Incluso, +16% ou Isento Art. 9º).
  - Mapa oficial de Apuramento de IVA no padrão do Modelo A da Autoridade Tributária com exportação em PDF timbrado de alta resolução.
- **Módulo de Backups & Segurança de Dados (`AdminController`, `/settings`):**
  - Criação sob demanda de dumps completos da base de dados (.sql) diretamente pela interface das Definições (`6. Backups & Base de Dados`).
  - Fallback automático e inteligente para geração segura de SQL caso utilitários de linha de comando não estejam acessíveis.
  - Gestão do histórico de backups com tamanho do arquivo, data/hora e opções de descarregar e eliminar com segurança.
- **Branding Dinâmico & Logótipo nos Recibos e Documentos (`Tenant.php`, `settings/index.blade.php`):**
  - Visualização de pré-visualização de logotipo com fundo neutro/branco limpo (`bg-white border-2 border-slate-200 shadow-sm`), eliminando o fundo verde incorreto.
  - Propagação dinâmica do logótipo em recibos térmicos de venda (80mm/58mm), talões de fecho de turno, cotações em PDF, faturas A4 e relatórios fiscais de IVA.
  - Emissão de recibo de amortização de dívida nos modelos A4 Oficial (`debts/payment-receipt-a4.blade.php`), download direto em PDF timbrado (`debts.payments.receipt.pdf`) e talão térmico 80mm (`debts/payment-receipt-thermal.blade.php`).
  - Emissão de Extrato Geral da Dívida em Modelo A4 (`debts/statement-a4.blade.php`) com histórico cronológico de amortizações e saldo remanescente.
- **Harmonização Visual da Landing Page (`resources/views/welcome.blade.php`):**
  - Correção de duplicações estruturais e aninhamentos de tags.
  - Atualização dos planos comerciais em Meticais (MT), links de pré-registo e credenciais padrão de demonstração.

---

## [1.0.19] - 2026-09-13 - Apresentação Executiva ZBIZ+ Pharmacy, Atualização da Arquitetura e Marca d'Água do Desenvolvedor
### Added & Improved
- **Apresentação Comercial & Operacional para Farmácias (`docs/APRESENTACAO_CLIENTE_FARMACIA.md`):**
  - Criação de documento executivo completo pronto para apresentação comercial a proprietários e directores técnicos de farmácias em Moçambique.
  - Explicação detalhada de todos os pilares: Prevenção de perdas por validade (Alertas a 90/60/30d), algoritmo FEFO, POS de alta velocidade, conformidade regulatória com a ANARME (DCI e psicotrópicos), venda integrada de serviços de saúde (tensão, injeções, curativos), fiados e operação offline sem internet.
- **Relatório Atualizado do Estado do Sistema (`docs/00_SYSTEM_STATUS_AND_ARCHITECTURE_2026.md`):**
  - Documentação consolidada da arquitetura atual (Laravel 12, MySQL/SQLite, Multi-Tenancy estrito, Livro-Razão imutável, módulos verticais e Control Center do Dono).
- **Atualização do Roadmap & Verticais (`docs/03_ROADMAP.md`, `docs/07_VERTICAL_MODULES.md`, `docs/09_PHARMACY_REGULATORY_GUIDE.md`):**
  - Alinhamento de todos os documentos com os módulos em produção (Restauração, Farmácia, Retalho, Serviços Universais).
- **Rodapé e Assinatura Oficial do Desenvolvedor (`resources/views/layouts/app.blade.php` e `docs/`):**
  - Adicionado rodapé permanente na aplicação web com versão do sistema (`v1.0.18`), crédito "Desenvolvido por Fdsmultiservices", WhatsApp direto (`(+258) 86 213 4230`) e email de assistência (`fdsmultiservices@gmail.com`).

---

## [1.0.18] - 2026-09-02 - Control Center SaaS Executivo, Criação Rápida de Tenants, Impersonate e Certificados de Licença
### Added & Improved
- **Visualização e Cópia Instantânea de Chaves de Licença de Software (`owner/tenants/index.blade.php` e `owner/tenants/show.blade.php`):**
  - O Dono da plataforma agora pode visualizar a chave serial ativa (`ZBIZ-XXXX-XXXX-XXXX-XXXX`) de cada empresa diretamente na tabela do Control Center com botão de cópia rápida em 1 clique.
  - Alertas interativos com feedback em tempo real e visualização expansível do certificado completo assinado para instalações offline.
- **Emissão e Impressão de Certificados Oficiais de Licença (`owner/tenants/certificate.blade.php`):**
  - Criada tela de Certificado de Licença Oficial em alta definição com selo de autenticidade, dados da empresa, NUIT, plano, modo de operação, chave serial em destaque e assinatura digital SHA-256 HMAC.
  - Suporte total a impressão direta e exportação em PDF via botão dedicado (`window.print()`).
- **Modal de Registo Rápido de Novas Empresas (`TenantControlCenterController::store`):**
  - O Dono pode registar instantaneamente novas empresas/tenants através de um modal interativo: dados comerciais, setor de atividade, plano, modo de instalação (Cloud/Offline), validade inicial e criação automática do utilizador gestor com emissão imediata da licença de software.
- **Modo Suporte / Impersonate (`TenantControlCenterController::impersonate`):**
  - Permite ao Super Admin aceder ao ambiente operacional de qualquer tenant com 1 clique para prestar assistência e suporte técnico em tempo real.
- **Métricas Executivas SaaS:**
  - Adicionado cálculo em tempo real de MRR (Receita Recorrente Mensal), ARR estimado, total de licenças ativas, filiais e utilizadores do ecossistema.

---

## [1.0.17] - 2026-09-02 - Reformulação do Painel do Dono (Owner), Chaves Seriais de Software e Correção de Temas Light/Dark
### Added & Improved
- **Menu Dedicado e Especializado para o Dono / Super Admin (`layouts/app.blade.php`):**
  - Removidos menus operacionais específicos de tenant (PDV, catálogo de produtos, vendas locais) da visão do Dono.
  - Estruturada a navegação exclusiva para gestão SaaS: **Tenants & Clientes**, **Validação & Ativação de Licenças**, **Todos os Utilizadores Globais**, **Auditoria & Atividades**, **Definições do Sistema** e **Perfil do Owner**.
- **Chaves de Licença em Formato Padrão de Software (`LicenseService.php`, `LicenseKey.php`, `license/activate.blade.php` e `owner/tenants/show.blade.php`):**
  - Implementada geração automática de Chaves Seriais legíveis no formato `ZBIZ-XXXX-XXXX-XXXX-XXXX` (ex: `ZBIZ-4F92-K81M-Q7P3-9A2E`).
  - Suporte de dupla ativação: tanto pelo código serial legível quanto pelo certificado token assinado criptograficamente.
- **Gestão Global de Utilizadores com Filtro por Empresa (`UserController.php` e `users/index.blade.php`):**
  - Para o Super Admin, a listagem de utilizadores agora exibe a coluna **Empresa / Tenant** com badge identificador e filtro seletivo por tenant.
- **Correção da Inconsistência de Cores nos Temas Light e Dark (`layouts/app.blade.php`):**
  - Eliminada sobreposição de `text-white` no tema claro e harmonizado o contraste tipográfico através de `var(--app-text)`.

---

## [1.0.16] - 2026-09-02 - Suporte Universal a Registo e Venda de Serviços para Todas as Empresas (Farmácias, Retalho, Gráfica)
### Added & Improved
- **Flexibilização do Módulo de Catálogo & Serviços (`ProductController.php`, `products/create.blade.php`, `products/edit.blade.php` e `products/index.blade.php`):**
  - Todas as empresas (Farmácias, Supermercados, Reprografia, Lojas de Conveniência, etc.) agora podem cadastrar tanto **Produtos Físicos** (com controlo de stock, estoque mínimo, lotes e validade) quanto **Serviços Prestados** (sem controlo de stock, permitindo faturação ilimitada).
  - Formulários de criação e edição adaptativos com Alpine.js (`x-model="itemType"`):
    - Ao selecionar **Serviço**, os campos de inventário e validade são ocultados automaticamente, exibindo caixa explicativa e orientações contextuais (ex: Teste de Glicemia, Medição de Tensão Arterial, Aplicação de Injectáveis, Curativos, Entregas, Consultoria, Estamparia, Encadernação).
    - Ao selecionar **Produto Físico**, os campos de contagem de unidades, stock mínimo de segurança e lotes ANARME/FEFO permanecem ativos.
  - Abas de filtragem rápida e botões no cabeçalho do catálogo atualizados para acomodar serviços em todos os setores.

---

## [1.0.15] - 2026-09-02 - Redesign Completo do Relatório Especializado de Vendas com Dark Theme & Chart.js
### Added & Improved
- **Modernização Visual do Relatório Especializado de Vendas (`reports/sales_specialized.blade.php`):**
  - Migração completa do antigo estilo Bootstrap para a linguagem de design Tailwind CSS com suporte total a dark mode e paleta de cores temática do tenant (`tenant_theme()`).
  - Top Action Bar com atalhos rápidos para a Central de Relatórios, exportação direta em Excel, PDF e impressão térmica/A4.
  - Filtros avançados com seleção de período, meios de pagamento (Dinheiro, M-Pesa, e-Mola, Cartão, Transferência e Crédito/Fiado) e busca rápida por cliente.
  - 6 cartões de KPIs executivos: Total de Vendas, Receita Bruta, Custo Total (CMV), Lucro Operacional, Ticket Médio e Margem Real %.
  - 2 gráficos interativos com Chart.js (Evolução Diária com curvas de receita/lucro e Gráfico Donut de distribuição por meio de pagamento).
  - Tabela analítica de Desempenho por Método de Pagamento com barras de progresso e classificação de performance comercial.
  - Top 10 Vendedores e Top 10 Artigos/Serviços mais rentáveis do período.
  - Extrato Detalhado de Vendas com badges estilizados, margens em tempo real e links diretos para exibição e impressão de comprovativos.
- **Escopo e Segurança de Dados (`ReportController.php`):**
  - Injetado isolamento rigoroso por `tenant_id` e filial ativa nas consultas analíticas de `ReportController::salesReport`.

---

## [Unreleased]
### Fixed
- **Isolamento de Produtos no POS (`POSController.php`):**
  - Removido o bypass de escopos globais nas consultas do POS e mantido filtro explícito por `tenant_id`.
  - Validado que filtros por categoria só aceitam categorias do tenant atual.
  - Restringida a finalização da venda para aceitar apenas `customer_id` e `product_id` pertencentes ao tenant atual.
  - Protegida a impressão de recibos contra acesso a vendas de outro tenant.
- **Cache e estado do catálogo POS (`POSController.php` & `pos/index.blade.php`):**
  - Desativado cache HTTP em `/pos` e `/pos/search`, evitando catálogo antigo ao alternar entre empresas.
  - Adicionado escopo de tenant/filial no estado Alpine do POS e nas filas offline locais.
  - Forçada busca sem cache no JavaScript, com validação do `tenant_id` retornado pela API.
- **Métricas do Dashboard (`DashboardController.php`):**
  - Corrigido cálculo de vendas mensais para considerar o mês completo e tenant atual.
  - Ajustado filtro por operador para que administradores e gerentes vejam vendas do tenant/filial, enquanto caixas continuam restritos às próprias vendas.
- **Definições e identidade visual (`AdminController.php`, `tenancy.php`, `layouts/app.blade.php` & `settings/index.blade.php`):**
  - Configurações comerciais e de marca passam a ser priorizadas por tenant via `tenants.settings`.
  - Cor principal definida pelo utilizador agora alimenta utilitários CSS reais usados em botões, bordas, badges, foco e gradientes.
  - Adicionados parâmetros profissionais para prefixos de fatura/recibo, formato do talão e política de stock baixo.

## [1.0.13] - 2026-09-01 - Correção das Movimentações de Stock Físico, Dashboard em Tempo Real e Cores Dinâmicas de Marca
### Fixed
- **Movimentações de Stock & Rastreabilidade de Vendas (`Product.php`, `StockMovementController.php` & `stock_movements/index.blade.php`):**
  - Corrigido `Product::updateStock` para reconhecer produtos com tipo `'physical'` e `'product'`, garantindo a baixa de inventário e geração imediata de `StockMovement`.
  - Injeção obrigatória de `tenant_id` e `branch_id` no registro de movimentações.
  - Atualizada a listagem de movimentações com barra de pesquisa rápida, filtros por tipo (Entrada, Saída, Ajuste) e dropdown dinâmico de artigos no modal.
- **Restauração e Métricas do Painel Principal (`DashboardController.php`, `layouts/app.blade.php` & `dashboard/index.blade.php`):**
  - Corrigido erro de verificação de `$errors` que impedia o carregamento do dashboard.
  - Exibição de KPIs em tempo real (Vendas de Hoje, Faturação do Mês, Lucro Real, Fiados a Receber e Lista de Vendas Recentes).
- **Identidade Visual & Cores Personalizadas em Tempo Real (`tenancy.php` & `layouts/app.blade.php`):**
  - Implementado cálculo dinâmico de `hex_to_rgba` e injeção do código hexadecimal escolhido nas variáveis CSS e botões primários.

---

## [1.0.12] - 2026-09-01 - Correção da Listagem de Dívidas & Ajuste do Layout Responsivo da Sidebar para Firefox
### Fixed
- **Listagem e Escopo de Fiados & Dívidas (`DebtController.php`, `SaleController.php` & `debts/index.blade.php`):**
  - Corrigido `createDebtFromCreditSale` para injetar `tenant_id`, `branch_id` e `customer_id` nos registros de `Debt` e `DebtItem`.
  - Atualizada a consulta `DebtController::index` com fallback para exibir todas as dívidas legítimas do tenant ativo e cálculo preciso de KPIs.
  - Adicionada barra de pesquisa rápida e 4 cartões de indicadores (Total Pendente, Vencidas, Contas Ativas e Liquidadas) na tela de Dívidas.
- **Sobreposição da Barra Lateral no Firefox & Desktop (`layouts/app.blade.php`):**
  - Ajustado o elemento `<aside>` para usar posicionamento relativo em telas desktop (`lg:relative lg:z-30`), eliminando qualquer sobreposição ou ocultação de conteúdo no Firefox e em monitores com escalonamento de DPI.

---

## [1.0.11] - 2026-09-01 - Redesign Moderno de Venda Manual & Motor de Descontos Promocionais Automáticos e Manuais
### Added
- **Design Moderno e Responsivo da Venda Manual (`sales/manual-create.blade.php`):**
  - Interface construída com Tailwind CSS + Alpine.js, alinhada ao visual dark-mode e branding setorial do ZBIZ+.
  - Seletor rápido de catálogo com busca, estoque em tempo real e detecção de promoções ativas.
  - Edição de linhas livres, preços customizados, descontos por linha e desconto global (% ou valor fixo em MT).
  - Suporte completo a múltiplos meios de pagamento (Dinheiro, M-Pesa, Cartão POS e Venda a Crédito/Fiado com validação).
- **Motor de Descontos Promocionais Automáticos (`Product.php`, `ProductController.php` & `POSController.php`):**
  - Adicionadas colunas `promotional_price`, `is_on_promotion`, `promotion_discount_percent` e `promotion_ends_at` na tabela `products`.
  - Novos métodos no Model `Product`: `isOnPromotion()`, `effective_price`, `automatic_unit_discount` e `automatic_discount_percent`.
  - Exibição de badge `PROMO -X%` e preço de tabela riscado nos cards do POS 2.0 e dropdown da Venda Manual.
  - Aplicação automática do desconto promocional no carrinho do POS e no formulário de Venda Manual, mantendo a flexibilidade de aplicar descontos adicionais manualmente.

---

## [1.0.10] - 2026-09-01 - Menu Lateral Dinâmico por Setor, Upload de Logotipo e Cor da Marca, Filtro de Serviços no Catálogo e Venda Manual
### Added
- **Menu Lateral Adaptativo por Setor (`layouts/app.blade.php` & `tenancy.php`):**
  - Rótulo de catálogo dinâmico conforme o setor do tenant (`Artigos & Serviços` na Reprografia/Serigrafia, `Medicamentos & Farmácia` na Farmácia, `Artigos & Produtos` no Retalho).
  - Suporte a exibição do Logótipo oficial da empresa na barra lateral e cabeçalho.
- **Identidade Visual & Configurações Comerciais (`settings/index.blade.php` & `AdminController.php`):**
  - Upload de logótipo da empresa (`company_logo`) com suporte a PNG, JPG, SVG e WebP.
  - Seletor de cor primária da marca (`primary_color`) com seletor hexadecimal e persistência no JSON de configurações do tenant.
  - Parâmetros para concessão de crédito/fiado e permissão de descontos comerciais.
- **Filtros por Tipo & Estatísticas na Gestão de Produtos (`products/index.blade.php` & `ProductController.php`):**
  - Barra de navegação rápida com abas: **Todos os Artigos**, **Produtos Físicos**, **Serviços Prestados** e **Stock Baixo**.
  - Mini-cards com contadores dedicados de artigos físicos vs serviços disponíveis.
- **Venda a Prazo (Dívidas) e Descontos Rápidos no POS 2.0 (`pos/index.blade.php`):**
  - Seção de desconto global expansível com presets (5%, 10%, 15%) e valor fixo em MT.
  - Validação de cliente obrigatório para pagamentos via Fiado/Dívida e campo de valor de entrada imediata.
- **Atalho de Venda Manual (`sales/index.blade.php`):**
  - Botão de acesso direto para o formulário de Venda Manual (`sales.manual-create`).

---

## [1.0.9] - 2026-09-01 - Integração de Features POS do ReproSys, Filtros Avançados por Tipo & Isolamento Multi-Tenant na Gestão de Utilizadores
### Added
- **Filtros Avançados por Tipo no POS 2.0 (Portado do ReproSys):**
  - Adicionados botões de filtro rápido por tipo de artigo: **Todos**, **Produtos Físicos**, **Serviços** e **Stock Baixo**.
  - Barra inferior de estatísticas em tempo real no catálogo do POS: Total de artigos listados, contagem de produtos físicos e contagem de serviços.
  - Botão de limpeza rápida da caixa de busca (`x-show="searchQuery"`).
  - Suporte ao parâmetro `type` (`all`, `physical`, `service`, `low-stock`) em `POSController::searchProducts` e `fetchProductsList`.

### Fixed
- **Isolamento de Utilizadores por Tenant (`UserController.php`):**
  - Corrigida a listagem `UserController::index` e contadores estatísticos para filtrar estritamente `tenant_id` da empresa do utilizador autenticado (não-superadmin).
  - Injeção automática de `tenant_id` e `branch_id` em `UserController::store` na criação de novos colaboradores.
  - Escopo de folha de pagamento (`UserController::payroll`) filtrado pelo `tenant_id` da empresa.

---

## [1.0.8] - 2026-09-01 - Isolamento Rigoroso de Tenants no POS 2.0, Tenant FDS Multiservices & Central de Configurações do Sistema
### Added
- **Central de Configurações Gerais do Sistema (`settings/index.blade.php`):**
  - Tela completa e moderna para parametrização dos dados comerciais da empresa (Nome Comercial, NUIT fiscal, Telefone, E-mail, Endereço da Sede).
  - Seletor de setor de atividade (`business_type`: Reprografia, Farmácia, Retalho, Restaurante, Serviços) com adaptação dinâmica de tema e regras de negócio.
  - Configurações fiscais e de moeda padrão (MZN / MT, Taxa de IVA).
  - Parâmetros operacionais para Frente de Caixa POS e talão térmico de 80mm (Mensagem de Rodapé, Limite de Alerta de Estoque Mínimo, Ativação de Notificações).
  - Atalhos diretos para Modelos de Documentos e Registos de Auditoria.
  - Rota nomeada `admin.settings` e action `AdminController::updateSettings` com sincronização no model `Tenant` e chave-valor `Setting`.
- **Tenant FDS Multiservices (Gráfica, Reprografia & Serigrafia em Quelimane):**
  - Registado e configurado no seeder mestre (`OperationalMultiBranchSeeder.php`):
    - **Empresa:** FDS Multiservices (`reprography`, NUIT: `0049983822`, Tel: `+258 84 724 0296`, Quelimane).
    - **Filiais:** Sede Quelimane (`FDS-QUE-01`) e Oficina de Serigrafia & Estamparia (`FDS-OFI-02`).
    - **Equipa:** Filipe Domingos dos Santos (`filipe.santos@fdsmultiservices.com`), Armando Mabote (Gerente), Sónia Mucavele (Caixa), Paulo Nhantumbo (Stock).
    - **Catálogo:** Serviços (Fotocópias A4 P&B, Impressão A4 Cores, Encadernação, Serigrafia em Camisetas) e Artigos Físicos com estoque controlado por loja (Camisetas Básicas Brancas/Pretas, Camisas Pólo Piquet, Canecas Resinadas para Sublimação, Resmas de Papel A4).

### Fixed
- **Isolamento de Tenants na Frente de Caixa POS 2.0:**
  - Inclusão das rotas `/pos/*` dentro da camada de middleware de tenant (`IdentifyTenant`), garantindo que `TenantContext` seja sempre resolvido para chamadas de API e navegação.
  - Aplicação de cláusula explícita `where('tenant_id', $tenantId)` e `withoutGlobalScopes` em `POSController::searchProducts`, `index` e `storeSale`, impedindo vazamento de artigos ou categorias entre diferentes empresas (ex: medicamentos de farmácia aparecendo em gráficas).
  - Sincronização e expurgo de sessão de filial anterior durante o login (`AuthenticatedSessionController::store` e `IdentifyTenant`), garantindo consistência no chaveamento de empresas.
  - Correção na inicialização do Alpine.js no POS 2.0 para registrar o componente `Alpine.data('posApp')` antes do carregamento da biblioteca, prevenindo atrasos de renderização de catálogo.

---

## [1.0.7] - 2026-09-01 - Controle de Acesso por Perfis (RBAC), Restrição de Filiais & Modernização Integral de Views
### Added
- **Controle de Acesso por Papéis (RBAC) & Filtragem de Menus:**
  - **Operador de Caixa (`cashier`):** Menu focado exclusivamente em Frente de Caixa POS 2.0, Vendas, Fiados, Pedidos e Consulta de Artigos. Seletor de filiais renderizado como badge estático.
  - **Gestor de Stock (`stock_manager`):** Menu focado em Artigos, Categorias, Movimentos de Stock e Despesas/Compras. Sem acesso a POS e sem relatórios financeiros confidenciais.
  - **Administrador & Gerente:** Visão consolidada de todas as lojas, relatórios DRE, salários, gestão de equipa e alternância de filial ativa.
- **Proteção na Troca de Filial (`BranchController::switchBranch` & `IdentifyTenant`):**
  - Restringida a troca de filial no backend exclusivamente para utilizadores com `canSwitchBranch()` (`isAdmin()`, `isSuperAdmin()`, `isManager()`).
- **Modernização e Interligação Integral de Views do Sistema:**
  - **Módulo de Produtos (`products/`):** Listagem com 3 mini-KPIs, busca em tempo real, filtro por categoria, atalho para o relatório analítico (`products.report`) e botões diretos para Ficha Técnica (`show`), Edição (`edit`) e Exclusão. Relatório migrado de Bootstrap para Tailwind Dark Mode.
  - **Módulo de Encomendas (`orders/`):** Modernização de `edit.blade.php` e `report.blade.php`, com resumo de adiantamentos, saldo pendente e tabela dinâmica de artigos. Listagem com atalhos para `show`, `edit` e `duplicate`.
  - **Módulo de Fiados & Devedores (`debts/`):** Listagem interligada com `debtors-report`, extrato e modal/página direta de quitação e amortização.
  - **Central de Relatórios (`reports/`):** Modernização de Vendas Diárias (`daily_sales`), Vendas Mensais (`monthly_sales`), DRE / Lucro & Prejuízo (`profit_loss`) e Inventário Geral (`inventory`).
  - **Compatibilidade Multi-Driver de Banco de Dados:** Tratamento de funções de data agnósticas (SQLite `strftime` e MySQL `DATE_FORMAT`) no `ReportController`.
- **Suite de Testes de Auditoria SaaS (`SaasOperationalAuditTest.php`):** Expandida para 7 testes automatizados com 39 asserções cobrindo isolamento de tenants, isolamento de filiais, restrições de RBAC e integridade de renderização de todas as views.

---

## [1.0.6] - 2026-09-01 - Segunda Auditoria Funcional, Isolamento de Filiais, Enriquecimento do Histórico de Vendas & Arquitetura SaaS Control Center
### Fixed
- **Precedência de Filial no Middleware `IdentifyTenant`:** Corrigida a lógica de resolução de filial para priorizar a sessão ativa (`session('current_branch_id')`), permitindo que administradores e gestores alternem dinamicamente entre filiais no Topbar Switcher sem conflito com o `user->branch_id`.
- **Injeção de `branch_id` e `tenant_id` nos Controllers CRUD:** Garantido que vendas manuais (`SaleController`), despesas (`ExpenseController`), dívidas (`DebtController`), encomendas (`OrderController`) e movimentações de estoque (`StockMovementController`) gravem explicitamente `branch_id = current_branch_id()` e `tenant_id = current_tenant_id()`.
- **Filtro de Filial nas Listagens Operacionais:** Aplicado escopo de filial em `SaleController::index`, `ExpenseController::index`, `DebtController::index`, `OrderController::index` e `StockMovementController::index` para assegurar isolamento operacional entre estabelecimentos.
- **Relacionamentos em Models:** Adicionadas relações `User->branch()` e `User->tenant()` no model `User.php`.
- **Layout Anti-Overlap no Firefox:** Reestruturado o container de `layouts/app.blade.php` para arquitetura `h-screen w-screen overflow-hidden` com cabeçalho fixo `flex-shrink-0` (64px) e `<main>` rolável independente.
- **Consultas & Cálculos em Relatórios:** Corrigida query de vendas diárias, MySQL `ONLY_FULL_GROUP_BY` na análise ABC e cálculo de desvio padrão nativo em relatórios comparativos.
- **Gráfico de Vendas no Dashboard:** Corrigido binding de dados para `chartData.salesData` e adicionada série de despesas (`expensesData`).

### Added
- **Enriquecimento do Histórico & Detalhes da Venda (`sales/show.blade.php`):**
  - **Identificação & Faturação:** Número da venda, data/hora exata, filial de emissão, operador e cliente completo.
  - **Artigos & Lotes:** Tabela com SKU/Barras, Lote ANARME e Validade, quantidade, unidade, preço unitário, desconto e subtotal líquido.
  - **Pagamento & Caixa:** Badge do método de pagamento (Dinheiro, M-Pesa, e-Mola, Cartão POS, Fiado), valor entregue e troco devolvido.
  - **Auditoria de Estoque:** Rastreamento visual de movimentações de saída associadas (`StockMovement`).
  - **Ações de Impressão:** Botões diretos para Recibo Térmico (80mm) e Fatura A4 / PDF.
- **Listagem de Vendas com Contexto (`sales/index.blade.php`):** Badges visuais de filial, badges de método de pagamento e atalho de visualização rápida da fatura.
- **Seeder Operacional Multi-Tenant & Multi-Filial (`OperationalMultiBranchSeeder.php`):**
  - Configuração de 2 Empresas (Farmácia Muzinga e Supermercado Zambézia).
  - 4 Filiais operacionais (Matriz Maputo, Filial Matola, Sede Quelimane, Filial Mocuba).
  - 6 Perfis com credenciais prontas (`super_admin`, `admin`, `manager`, `cashier`, `stock_manager`, `staff`).
  - Dados de estoque por filial (`ProductBranch`), vendas e lotes isolados para validação cruzada.
- **Documentação da Central de Controle SaaS (`docs/05_SAAS_CONTROL_CENTER.md`):**
  - Especificação detalhada da hierarquia **Plataforma ZBPOS+ (Control Plane) → Tenant / Empresa → Filial / Loja → Utilizador**.
  - Matriz de conceitos: **Plan**, **Subscription**, **License**, **Entitlement**, **Feature Flags** e **Branch Context**.
  - Especificação do futuro painel de gestão administrativa do SaaS.

## [1.0.5] - 2026-09-01 - Modernização Total de Relatórios, Stock, Encomendas, Detalhes Show e Bloqueio de Stock no POS
### Fixed
- **Fluxo e Sentido Financeiro no Livro-Razão:** Corrigida a condição de exibição em `finances/index.blade.php` para validar o campo `direction === 'in'` (Entrada verde com `+`), garantindo que vendas no POS constem sempre como receita e entrada de caixa.
- **Bloqueio Rigoroso de Stock no POS:** Implementado bloqueio visual e lógico no frontend (`pos/index.blade.php`), impedindo o clique e a adição de artigos com stock zero/esgotado ou quantidades superiores ao stock disponível (permitido apenas para serviços).

### Added
- **Modernização das Telas de Operação em TailwindCSS:**
  - **Relatórios & Analítica (`reports/index.blade.php`):** Painel unificado com acesso aos 6 hubs analíticos (Vendas, Fluxo de Caixa, DRE/Lucros, Curva ABC, Despesas, Ruptura de Stock).
  - **Movimentações de Stock (`stock_movements/index.blade.php`):** Tabela completa com badges de Entrada, Saída e Ajuste, além de modal para novos registos.
  - **Encomendas & Pedidos (`orders/index.blade.php`):** Gestão de estados de produção, prazos de entrega e especificações.
  - **Ficha do Artigo / Medicamento (`products/show.blade.php`):** Visualização completa com margem bruta, stock e tabela FEFO de lotes.
  - **Detalhes da Fatura / Venda (`sales/show.blade.php`):** Detalhes da venda, cliente, operador e atalho para reimpressão térmica.
  - **Extrato do Fiado (`debts/show.blade.php`):** Histórico de amortizações e modal de quitação parcial/total.
  - **Detalhes da Encomenda (`orders/show.blade.php`):** Acompanhamento técnico e comercial do pedido.

## [1.0.4] - 2026-08-31 - Gestão Integrada de Lotes & Validades (ANARME / FEFO)
### Added
- **Registo Especializado de Medicamentos:** Adicionados campos de Número de Lote (`batch_number`), Data de Validade (`expiry_date`), Data de Fabrico (`manufacture_date`), Dosagem (`dosage`) e Princípio Ativo (`active_ingredient`) ao formulário de cadastro de produtos.
- **Indicadores Visuais de Validade no Catálogo:** Exibição da data de expiração do lote mais próximo (FEFO) com badges coloridas de alerta (verde para seguro, âmbar para vencimento próximo < 60 dias e vermelho para expirado).
- **Migration `2026_08_31_000007_add_sku_and_dosage_to_products_table.php`:** Suporte a SKU, dosagem e princípio ativo na tabela `products`.

## [1.0.3] - 2026-08-31 - Correção de Coluna de Despesas & Categorias Setoriais Rigorosas
### Fixed
- **Coluna `receipt_number` na tabela `expenses`:** Adicionada migration `2026_08_31_000006_add_receipt_number_to_expenses_table.php` resolvendo a exceção SQLSTATE ao consultar despesas e relatórios.
- **Categorização Rigorosa por Setor (`TenantSectorService`):** Correção do seeding e vinculação de categorias especializadas para Farmácias (Antibióticos, Analgésicos, Vitaminas, Pediátricos, Psicotrópicos ANARME), eliminando categorias de mercearia/bebidas em tenants farmacêuticos.

### Added
- **Modernização Global de Telas em TailwindCSS:** Atualizadas as views de **Vendas (`sales/index.blade.php`)**, **Fiados & Dívidas (`debts/index.blade.php`)**, **Despesas (`expenses/index.blade.php`)**, **Finanças/Livro-Razão (`finances/index.blade.php`)** e **Cadastro de Produtos (`products/create.blade.php`)** com o design escuro e responsivo do ZBIZ POS 2.0.

## [1.0.2] - 2026-08-31 - Migração Total para TailwindCSS & Temas Setoriais Dinâmicos
### Fixed
- **Inconsistência de Coluna `status` vs `is_active`:** Corrigidas todas as consultas SQL em `Category`, `ProductController`, `OrderController`, `CategoryController` e `SearchController`, adicionando o scope `scopeActive()` no model `Category`.
- **Rotas e Parâmetros de Finanças:** Correção de chamadas de rota em `layouts/app.blade.php`.

### Added
- **Helper de Temas Setoriais (`tenant_theme`):** Suporte nativo a paletas de cores automáticas por ramo de atividade:
  - 🟢 **Farmácia & Saúde (`pharmacy`):** Verde Esmeralda & Teal (`emerald-500` / `teal-600`)
  - 🔵 **Retalho & Comércio (`retail`):** Azul Céu & Indigo (`sky-500` / `indigo-600`)
  - 🟠 **Restaurante & Bar (`restaurant`):** Laranja & Rosa Quente (`orange-500` / `rose-600`)
  - 🟣 **Gráfica & Reprografia (`reprography`):** Violeta & Púrpura (`violet-500` / `purple-600`)
  - 🔷 **Prestação de Serviços (`services`):** Ciano & Teal (`teal-500` / `cyan-600`)
- **Migração Completa de Layout para TailwindCSS + Alpine.js:** Substituição do Bootstrap no `layouts/app.blade.php`, `dashboard/index.blade.php`, `categories/index.blade.php` e `products/index.blade.php` no mesmo design moderno, escuro e responsivo do ZBIZ POS 2.0.

## [1.0.1] - 2026-08-31 - Modernização de Views & Onboarding SaaS Interativo
### Added
- **Landing Page Oficial (`welcome.blade.php`):** Design moderno com TailwindCSS e Alpine.js, seletor de setor interativo (Retalho, Farmácia, Gráfica, Serviços), planos em Meticais (MZN) e chamada para trial de 30 dias.
- **SaaS Onboarding Wizard (`register.blade.php`):** Assistente passo a passo em 3 etapas para criação autónoma de empresas (Tenant), filial inicial, contas de caixa/M-Pesa e categorias padrão por setor.
- **Identidade Visual ZBIZ+ no Painel:** Atualização de `layouts/app.blade.php` com badge de filial ativa (`Loja Principal`), indicador de subscrição (`Plano Trial 30 Dias`) e atalho direto em destaque para o **ZBIZ POS 2.0**.
- **Testes de Navegação & Onboarding:** Suite `tests/Feature/Auth/TenantOnboardingTest.php` validada e testada no browser com 100% de aprovação.

## [1.0.0] - 2026-08-30 - Lançamento Oficial do ZBIZ+
### Added
- **M-Pesa C2B Integration:** Driver `MpesaDriver` com normalização de números moçambicanos (prefixos 84/85 e DDI 258) e chamadas STK Push.
- **Webhooks & Idempotência:** Endpoint `/api/webhooks/mpesa` com validação de assinatura, atualização atómica de pagamentos de subscrição e prevenção contra processamento duplicado de transações.
- **Gateway Manager:** `PaymentGatewayManager` extensível para múltiplos provedores móveis de Moçambique.
- Suite de testes de integração financeira e pagamentos móveis (`tests/Feature/Payments/`).

## [0.6.0] - 2026-08-30 - Fase 6: Verticais Especializadas (Farmácia ANARME & Gráfica/Insumos)
### Added
- **ZBIZ Pharmacy:** Model `ProductBatch` com controlo rigoroso de lotes e datas de validade.
- **Algoritmo FEFO (First Expired, First Out):** `PharmacyBatchService` para dispensação prioritária automática dos lotes com vencimento mais próximo e quarentena de lotes expirados.
- **Alertas Regulatórios ANARME:** Consultas parametrizadas de risco de validade (30, 60 e 90 dias).
- **Receitas Médicas:** Model `Prescription` para rastreio de prescrições e psicotrópicos.
- **ZBIZ Repro / Gráfica:** Model `ProductInsumo` e `InsumoManagerService` para vinculação de matérias-primas e dedução automática de stock na venda de serviços de cópia/impressão.
- Suite de testes automatizados para farmácia e gráfica (`tests/Feature/Verticals/`).

## [0.5.0] - 2026-08-30 - Fase 5: ZBIZ POS 2.0 (Frente de Caixa Rápida)
### Added
- Módulo `POSController` com endpoints ultrarrápidos para busca por código de barras, SKU e categorização dinâmica.
- Interface moderna Blade + TailwindCSS + Alpine.js (`resources/views/pos/index.blade.php`) com suporte a atalhos de teclado (F2 Buscar, F4 Cliente, F9 Checkout, ESC Cancelar).
- Suporte a multi-pagamento no POS: Dinheiro com cálculo de troco, M-Pesa, Cartão POS e Fiado/Crédito com criação imediata de dívida.
- Suporte a modo Offline-First com enfileiramento em cache local e sincronização automática via `/pos/sync-offline`.
- Layout de Impressão Térmica 80mm/58mm (`resources/views/pos/receipt.blade.php`) com NUIT do cliente/empresa, operador e data.
- Testes automatizados de frente de caixa e checkout (`tests/Feature/POS/POSCheckoutTest.php`).

## [0.4.0] - 2026-08-30 - Fase 4: Motor de Licenciamento SaaS & Planos
### Added
- Modelos `Plan`, `Subscription` e `SubscriptionPayment` para monetização SaaS.
- Seeder `PlanSeeder` com planos comerciais para o mercado moçambicano (Starter, Pro, Business, Pharmacy+, Enterprise).
- `SubscriptionService` para gestão de períodos de avaliação (Trial 30 dias), subscrições, upgrades e validação de limites de utilizadores e filiais.
- Middleware `CheckSubscriptionStatus` com fallback seguro para modo somente-leitura em caso de expiração da subscrição.
- Testes automatizados de licenciamento e limites (`tests/Feature/Licensing/SubscriptionAndPlansTest.php`).

## [0.3.0] - 2026-08-30 - Fase 3: Core ERP & Multi-Branch
### Added
- Entidade `Customer` com validação de NUIT moçambicano, controlo de limite de crédito (`credit_limit`) e recálculo automático de saldo devedor.
- Entidade `Supplier` para gestão de fornecedores e contas a pagar.
- Gestão de stock multi-filial com `ProductBranch` (quantidades isoladas por loja e armazém).
- Módulo de transferência de stock entre filiais (`StockTransfer` e `StockManagerService`).
- Turnos e Fecho de Caixa com contagem cega (`CashShift`).
- `FinancialLedgerService` aprimorado para auditoria atómica, sincronização de vendas/despesas e métricas consolidadas ou por filial.
- Suite completa de testes automatizados (`tests/Feature/Core/`).

## [0.2.0] - 2026-08-30 - Fase 2: Multi-Tenancy & Segurança
### Added
- Model `Tenant` para gestão de empresas clientes e subscrições.
- Model `Branch` para suporte nativo a múltiplas filiais por empresa.
- Trait `BelongsToTenant` com `TenantScope` automático.
- Middleware `IdentifyTenant` para resolução de tenant via subdomínio, sessão e headers de API.
- Testes de isolamento estrito entre tenants (`TenantIsolationTest`).

---

## [0.1.0] - 2026-08-30 - Fase 0 & 1: Discovery, Audit & Setup Base
### Added
- Inicialização do repositório oficial `ZBIZ_PLUS` (git@github.com:filipeive/ZBIZ_PLUS.git).
- Branches `main` e `develop` configuradas e sincronizadas remotamente.
- Constituição Técnica de Engenharia em `docs/00_ENGINEERING_GUIDE.md`.
- Documentação completa de visão, mercado moçambicano, roadmap, arquitetura, multi-tenancy, esquema de dados, POS, farmácia (ANARME), fiscalidade e pagamentos M-Pesa (`docs/01_...` a `docs/12_...`).
- ADRs 0001, 0002 e 0003 em `docs/adr/`.
- Diretrizes para Agentes de IA em `agents/AGENT_GUIDELINES.md` e `agents/PROJECT_CONTEXT.md`.
- Relatório completo de auditoria e descoberta arquivado em `docs/00_DISCOVERY_AUDIT_REPORT.md`.

### Fixed
- Correção de queries incompatíveis de `SHOW INDEX` e `information_schema` nas migrações legadas, viabilizando execução sem falhas em SQLite e MySQL.
- Consolidação da migração inicial do core business (`0001_01_01_000003_create_core_business_tables.php`).
