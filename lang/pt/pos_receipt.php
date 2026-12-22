<?php

/*
|--------------------------------------------------------------------------
| Recibos impressos do POS (PT)
|--------------------------------------------------------------------------
| Emitidos sempre na língua do tenant (tenant_document_locale), não na da UI
| do operador — ver resources/views/pos/receipt.blade.php e shift-receipt.blade.php.
*/

return [

    'sale' => [
        'page_title'        => 'Recibo #:id',
        'print_btn'         => 'IMPRIMIR RECIBO (80mm)',
        'branch_fallback'   => 'Loja Principal',
        'logo_alt'          => 'Logo',
        'doc'               => 'Doc:',
        'number'            => 'Nº:',
        'date'              => 'Data:',
        'operator'          => 'Operador:',
        'operator_fallback' => 'Caixa',
        'customer'          => 'Cliente:',
        'customer_nuit'     => 'NUIT Cliente:',
        'table'             => 'Mesa:',
        'col_item'          => 'Item',
        'col_qty'           => 'Qtd',
        'col_total'         => 'Total',
        'item_fallback'     => 'Artigo',
        'subtotal'          => 'Subtotal:',
        'discount'          => 'Desconto:',
        'vat'               => 'IVA (:rate%):',
        'vat_regime'        => 'Regime IVA:',
        'vat_exempt'        => 'Isento (Art. 9º CIVA)',
        'total'             => 'TOTAL:',
        'payment'           => 'Pagamento (:method):',
        'debt_balance'      => 'Saldo Devedor:',
        'change'            => 'Troco:',
        'thanks'            => 'Obrigado pela preferência!',
        'processed_by'      => 'Documento processado por',
        'close_btn'         => 'FECHAR',
    ],

    'shift' => [
        'page_title'         => 'Fecho de Caixa #:id',
        'print_btn'          => '🖨️ IMPRIMIR FECHO DE CAIXA (80mm)',
        'close_btn'          => '✖ FECHAR JANELA',
        'branch_fallback'    => 'Balcão de Atendimento',
        'report_title'       => 'RELATÓRIO DE FECHO DE CAIXA',
        'report_sub'         => '(FECHO Z / TURNO DE OPERADOR)',
        'shift_no'           => 'Turno Nº:',
        'operator'           => 'Operador:',
        'operator_fallback'  => 'Caixa',
        'opened'             => 'Abertura:',
        'closed'             => 'Fecho:',
        'still_open'         => 'Ainda Aberto',
        'duration'           => 'Duração:',
        'sales_count'        => 'Qtd Vendas:',
        'transactions'       => 'transações',
        'sales_summary'      => 'RESUMO DE VENDAS DO TURNO',
        'cash_line'          => '(+) Numerário (Dinheiro):',
        'mpesa_line'         => '(+) Carteira M-Pesa:',
        'emola_line'         => '(+) Carteira e-Mola:',
        'card_line'          => '(+) Cartão / POS:',
        'credit_line'        => '(+) Crédito / Fiado:',
        'total_billed'       => '(=) TOTAL FATURADO:',
        'cash_audit'         => 'AUDITORIA DE NUMERÁRIO (GAVETA)',
        'opening_float'      => 'Fundo de Maneio Inicial:',
        'cash_sales'         => '(+) Vendas em Dinheiro:',
        'expected_system'    => '(=) Saldo Esperado Sistema:',
        'physical_count'     => 'Contagem Física Real (Cega):',
        'status_exact'       => '✓ SITUAÇÃO: CAIXA CERTO (0,00 MT)',
        'status_short'       => '⚠ QUEBRA DE CAIXA: :amount MT',
        'status_short_note'  => '(Falta de numerário apurada no turno)',
        'status_over'        => '⚠ SOBRA DE CAIXA: +:amount MT',
        'status_over_note'   => '(Excesso de numerário apurado no turno)',
        'notes_label'        => 'Observações / Justificação:',
        'operator_sign_fallback' => 'Operador de Caixa',
        'operator_sign'      => 'Assinatura do Operador',
        'supervisor'         => 'Supervisor / Gerente de Loja',
        'supervisor_sign'    => 'Visto de Auditoria & Conferência',
        'footer'             => 'Processado por ZBIZ+ ERP • :datetime',
    ],

];
