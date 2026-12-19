# ESPECIFICAÇÃO DO ZBIZ POS 2.0
## `docs/08_POS_SPECIFICATION.md`

---

## 1. PRINCÍPIOS DE UX DO POS
* **Velocidade de Caixa:** Todo o fluxo de venda pode ser operado via teclado numérico ou ecrã táctil.
* **Atalhos Rápidos (verificado em 2026-12-19):** F2 (pesquisa), F4 (cliente), F7 (mesas, só restaurante), F9 (abrir checkout), Esc (fechar janelas). F8 não está implementado.
* **Impressão Térmica:** Suporte a talões de 80mm e 58mm via ESC/POS e impressão direta no navegador.

## 2. ARQUITETURA OFFLINE-FIRST
* **Estado verificado (2026-12-19):** se a conexão cair, o POS guarda a venda numa fila em `localStorage` (não IndexedDB) por tenant e filial.
* A sincronização é feita pelo próprio script do POS ao detectar a ligação (não por Service Worker), através de `/pos/sync-offline`.
* Idempotência: cada checkout tem um `offline_id` único, reutilizado em novas tentativas quando o resultado é incerto; o índice único `(tenant_id, offline_id)` impede vendas duplicadas.
* Melhorias propostas em `docs/MATURITY-AUDIT-2026-12.md`, secção G.

## 3. CONTROLO DE TURNO ANTES DA VENDA
* O operador não administrador deve possuir um turno de caixa aberto na data atual para finalizar uma venda.
* O botão de finalização e o atalho F9 abrem o modal de abertura quando não existe turno válido.
* O endpoint de venda repete a validação no servidor, incluindo vendas offline sincronizadas.
* Administradores podem registar vendas sem turno; quando possuem um turno aberto, as vendas continuam vinculadas a ele.
* Um turno aberto de data anterior não é reutilizado como turno do dia atual.

## 4. FECHO E COMPROVATIVOS DO TURNO
* O fecho normal é cego: o operador informa a contagem física sem ver previamente o saldo esperado.
* Depois do fecho, o POS disponibiliza o Talão Fecho Z térmico e o Relatório de Fecho A4.
* O Relatório A4 contém identificação da empresa/filial, operador, período do turno, totais por método de pagamento, auditoria de numerário, diferença, observações e assinaturas.
* Turnos antigos devem ser resolvidos por fecho administrativo, com contagem física e justificação obrigatórias. O sistema não deve fechar turnos automaticamente com saldo presumido.
