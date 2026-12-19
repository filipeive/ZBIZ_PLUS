# Benchmark Competitivo — POS e Gestão

**Data da pesquisa:** 2026-12-19. Fontes: centros de ajuda e documentação oficiais.
Cada linha separa o **facto observado** da **recomendação para o ZBIZ+**. Algumas páginas de ajuda têm vários anos; nomes de permissões podem ter mudado.

## 1. Permissões de preço e desconto no POS

| Produto | Facto observado | Fonte |
| :-- | :-- | :-- |
| Lightspeed (O-Series) | Permissões separadas "Apply Discounts" e "Change Price" (sobrepor preço de um artigo no POS). | [Managing user permissions](https://o-series-support.lightspeedhq.com/hc/en-us/articles/31329418175003-Managing-user-permissions) |
| Lightspeed (X-Series) | Cada papel tem uma percentagem máxima de desconto, por artigo e por venda. | [Setting user roles and permissions](https://x-series-support.lightspeedhq.com/hc/en-us/articles/25534171377819-Setting-user-roles-and-permissions) |
| Odoo POS | Definição "Price Control": só gestores do POS alteram preços. | [Odoo 20 — Workflow](https://www.odoo.com/documentation/20.0/applications/sales/point_of_sale/use.html), [Multi-employee management](https://www.odoo.com/documentation/20.0/applications/sales/point_of_sale/extra/employee_login.html) |
| Square | Descontos manuais exigem permissão; sem ela, é pedido o código de um gestor. | [Apply discounts](https://squareup.com/help/us/en/article/5362-apply-discounts) |
| Loyverse | Papéis com direito "aplicar descontos de acesso restrito"; papéis predefinidos Owner, Administrator, Manager, Cashier. | [Access rights](https://help.loyverse.com/help/how-manage-access-rights-employees) |

**Porque funciona:** o preço é a principal superfície de fraude no balcão. Todos separam "vender" de "alterar preço/desconto".
**Aplicabilidade:** alta. O ZBIZ+ aceita qualquer preço do browser.
**Complexidade:** média (permissão nova, validação no servidor, PIN de gestor opcional).
**Recomendação:** preço do servidor por omissão; permissão `override_price`; limite de desconto por papel; autorização por PIN de gestor numa fase posterior. **Requer aprovação** (altera cálculo financeiro).

## 2. Operação offline

| Produto | Facto observado | Fonte |
| :-- | :-- | :-- |
| Shopify POS | Checkout offline para dinheiro e métodos manuais; activado no POS, pode exigir PIN de gestor. Não terminar sessão nem desligar o dispositivo com vendas offline pendentes, sob risco de perda. Descontos automáticos e devoluções não funcionam offline. | [Offline checkout](https://help.shopify.com/en/manual/sell-in-person/shopify-pos/selling-offline/offline-checkout), [Offline features](https://help.shopify.com/en/manual/sell-in-person/shopify-pos/selling-offline/offline-features) |
| Square | Pagamentos offline com limite de tempo para envio; activação exige permissão de configuração. | [Process offline payments](https://my.squareup.com/help/gb/en/article/7777-process-card-payments-with-offline-mode) |
| Odoo POS | Facturas pedidas offline são geradas ao recuperar a ligação; terminais de pagamento ligados não funcionam offline. | [Odoo 20 — Workflow](https://www.odoo.com/documentation/20.0/applications/sales/point_of_sale/use.html) |

**Aplicabilidade:** alta para Moçambique (cortes de energia e rede).
**Estado ZBIZ+:** fila offline existe em `localStorage`, com sincronização idempotente.
**Recomendação:**
1. Aviso visível de vendas pendentes e bloqueio de "Sair do POS" enquanto houver fila (padrão Shopify). Complexidade baixa.
2. Fila em IndexedDB (mais robusta que `localStorage`). Complexidade média.
3. Limitar offline a dinheiro e meios manuais; M-Pesa/e-Mola confirmados só online. Complexidade baixa.

## 3. Papéis

**Facto:** Loyverse usa Owner/Administrator/Manager/Cashier; Odoo usa Supervised/Restrictive/Cashier/Manager.
**ZBIZ+:** super_admin, admin, manager, cashier, stock_manager, staff, com permissões por tenant em `settings.role_permissions`. Comparável e adequado; não são necessários papéis novos.

## 4. O que não copiar

- Pagamentos com cartão offline (Shopify/Square) dependem de leitores certificados e assumem risco de recusa posterior. Não se aplica sem um parceiro de pagamentos local.
- Descontos acessíveis por botão a todos os utilizadores, independentemente de permissões (comportamento documentado na Lightspeed K-Series), é um contra-exemplo.

## 5. Por pesquisar

Ainda não foram estudados com fontes oficiais: dashboards, onboarding, temas por cliente e relatórios. Ficam como próxima iteração deste documento.
