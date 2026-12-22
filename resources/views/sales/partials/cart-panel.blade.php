@php
    $isManual = $isManual ?? false;
@endphp

{{-- Barra Flutuante Inferior (Apenas Mobile / Tablet < 1024px — posicionada acima da barra PWA inferior) --}}
<div class="lg:hidden fixed bottom-[76px] left-3 right-3 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-emerald-500/40 dark:border-emerald-500/30 rounded-2xl px-4 py-3 shadow-2xl flex items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <div class="relative w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center font-bold text-sm">
            <i class="fa-solid fa-cart-shopping"></i>
            <span id="mobile-cart-count" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center shadow-xs">
                0
            </span>
        </div>
        <div>
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('sales.create.cart.total_pay') }}</span>
            <strong id="mobile-cart-total" class="text-base font-black text-emerald-600 dark:text-emerald-400 tabular-nums">
                0,00 MT
            </strong>
        </div>
    </div>

    <button type="button"
            id="open-mobile-cart-btn"
            data-open-mobile-cart
            class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition flex items-center gap-2 shadow-md shadow-emerald-600/20 cursor-pointer">
        <i class="fa-solid fa-cash-register text-xs"></i>
        <span>{{ __('sales.create.cart_finalize') }}</span>
        <i class="fa-solid fa-arrow-right text-[11px]"></i>
    </button>
</div>

{{-- Coluna Direita (Desktop) / Sider Drawer (Mobile & Tablet < 1024px) --}}
<div id="mobile-cart-sider"
     class="sales-cart-col hidden lg:block lg:col-span-5 min-w-0 max-lg:fixed max-lg:inset-x-0 max-lg:top-0 max-lg:bottom-[68px] max-lg:z-50"
     x-data="{ showCustomDate: {{ $isManual ? 'true' : 'false' }} }">
    
    <div id="mobile-cart-sider-panel"
         class="sales-cart-panel w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 lg:rounded-2xl shadow-sm p-4 sm:p-5 transition flex flex-col justify-between max-lg:max-w-md max-lg:ml-auto max-lg:h-full max-lg:overflow-y-auto max-lg:border-y-0 max-lg:border-r-0 max-lg:rounded-none">
        
        {{-- Cabeçalho do Carrinho / Sider --}}
        <div class="flex items-center justify-between pb-3.5 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
                            {{ __('sales.create.cart.summary_billing') }}
                        </h2>
                        <span id="cart-items-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900/60">
                            0 {{ __('sales.create.cart.items') }}
                        </span>
                    </div>
                    @if(current_branch())
                        <span class="text-[11px] text-slate-400 dark:text-slate-500 flex items-center gap-1 mt-0.5">
                            <i class="fa-solid fa-store text-emerald-500 text-[10px]"></i>
                            {{ current_branch()->name }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                @if(!$isManual)
                    <button type="button"
                            @click="showCustomDate = !showCustomDate"
                            title="{{ __('sales.create.cart.retro_date_title') }}"
                            class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white bg-slate-100 dark:bg-slate-800 rounded-lg transition cursor-pointer">
                        <i class="fa-regular fa-calendar-days"></i>
                    </button>
                @endif
                <button type="button" 
                        id="clear-cart"
                        class="px-2.5 py-1 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                    <span>{{ __('sales.create.cart.clear') }}</span>
                </button>
                {{-- Botão Fechar Sider (Apenas Mobile/Tablet) --}}
                <button type="button"
                        id="close-mobile-cart-btn"
                        title="{{ __('sales.create.cart.close_cart_title') }}"
                        class="lg:hidden w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white flex items-center justify-center text-sm cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        {{-- Formulário Principal de Venda --}}
        <form id="sale-form" action="{{ route('sales.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf

            {{-- Bloco 1: Identificação do Cliente e Data --}}
            <div class="p-3.5 bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 rounded-xl space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="customer_name" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                            {{ __('sales.create.cart.customer') }}
                        </label>
                        <input type="text" 
                               id="customer_name" 
                               name="customer_name"
                               list="existing-customers"
                               placeholder="{{ __('sales.create.cart.customer_ph') }}"
                               class="w-full px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                        <datalist id="existing-customers">
                            @if(isset($customers))
                                @foreach($customers as $c)
                                    <option value="{{ $c->name }}">{{ $c->phone ? '('.$c->phone.')' : '' }}</option>
                                @endforeach
                            @endif
                        </datalist>
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                            {{ __('sales.create.cart.contact') }}
                        </label>
                        <input type="text" 
                               id="customer_phone" 
                               name="customer_phone" 
                               placeholder="+258 84 000 0000"
                               class="w-full px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                    </div>
                </div>

                {{-- Data da Transação --}}
                <div x-show="showCustomDate" x-cloak class="pt-2 border-t border-slate-200/60 dark:border-slate-700/60">
                    <label for="sale_date" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('sales.create.cart.datetime') }}
                    </label>
                    <input type="datetime-local" 
                           id="sale_date" 
                           name="sale_date" 
                           value="{{ now()->format('Y-m-d\TH:i') }}"
                           class="w-full px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                </div>
            </div>

            {{-- Bloco 2: Lista de Itens Adicionados & Ferramentas Rápidas --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        {{ __('sales.create.cart.items_in_cart') }}
                    </span>
                    <div class="flex items-center gap-1.5">
                        @if(auth()->user()?->hasPermission('apply_discount'))
                        <button type="button" 
                                id="toggle-discount"
                                class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-900/50 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/70 rounded-lg text-[11px] font-bold transition flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-percent text-[10px]"></i>
                            <span>{{ __('sales.create.cart.discount_f3') }}</span>
                        </button>
                        @endif
                        @if(auth()->user()?->hasPermission('override_price'))
                        <button type="button" 
                                id="edit-prices"
                                class="px-2.5 py-1 bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/40 dark:hover:bg-sky-900/50 text-sky-700 dark:text-sky-300 border border-sky-200/80 dark:border-sky-800/70 rounded-lg text-[11px] font-bold transition flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                            <span>{{ __('sales.create.cart.edit_prices') }}</span>
                        </button>
                        @endif
                    </div>
                </div>

                <div id="cart-items-list" class="space-y-2 overflow-y-auto pr-1" style="max-height: 230px;">
                    {{-- Estado Vazio do Carrinho --}}
                    <div class="text-center py-7 px-4 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/20" id="empty-cart-message">
                        <i class="fa-solid fa-cart-plus text-xl text-slate-300 dark:text-slate-600 mb-1.5 block"></i>
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-400">{{ __('sales.create.cart.empty_title') }}</p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{{ __('sales.create.cart.empty_desc') }}</p>
                    </div>
                </div>
            </div>

            {{-- Gaveta Retrátil de Desconto Global --}}
            <div class="discount-section" id="discount-section" style="display: none;">
                <div class="p-3 bg-amber-50/90 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-xl space-y-2.5">
                    <div class="flex items-center justify-between text-xs font-bold text-amber-900 dark:text-amber-200">
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-tag text-amber-600"></i> {{ __('sales.create.cart.general_discount') }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-300 mb-1">{{ __('sales.create.cart.value') }}</label>
                            <input type="number" step="0.01" min="0" id="quick-discount-value" placeholder="0.00"
                                   class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-800 rounded-lg text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-300 mb-1">{{ __('sales.create.cart.modality') }}</label>
                            <select id="quick-discount-type" 
                                    class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-800 rounded-lg text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
                                <option value="fixed">{{ __('sales.create.cart.fixed_value') }}</option>
                                <option value="percentage">{{ __('sales.create.cart.percentage') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="apply-quick-discount" 
                                class="flex-1 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                            <i class="fa-solid fa-check text-[10px]"></i>
                            <span>{{ __('sales.create.cart.apply_discount') }}</span>
                        </button>
                        <button type="button" id="clear-discount" 
                                class="px-3 py-1.5 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-bold transition cursor-pointer">
                            <span>{{ __('sales.create.cart.reset') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Bloco 3: Resumo Financeiro --}}
            <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 space-y-1.5">
                <div class="flex justify-between items-center text-xs text-slate-500 dark:text-slate-400" id="subtotal-row" style="display: none;">
                    <span>{{ __('sales.create.cart.subtotal_gross') }}</span>
                    <span id="display-subtotal" class="font-bold text-slate-700 dark:text-slate-300 tabular-nums">0,00 MT</span>
                </div>
                <div class="flex justify-between items-center text-xs text-amber-600 dark:text-amber-400" id="item-discount-row" style="display: none;">
                    <span>{{ __('sales.create.cart.item_discount') }}</span>
                    <span id="display-item-discount" class="font-bold tabular-nums">-0,00 MT</span>
                </div>
                <div class="flex justify-between items-center text-xs text-rose-600 dark:text-rose-400" id="general-discount-row" style="display: none;">
                    <span>{{ __('sales.create.cart.general_discount_row') }}</span>
                    <span id="display-general-discount" class="font-bold tabular-nums">-0,00 MT</span>
                </div>
                <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-300">
                    <span>{{ __('sales.create.cart.total_volume') }}</span>
                    <span id="total-items" class="font-bold tabular-nums">0 un</span>
                </div>
                
                <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex justify-between items-baseline">
                    <span class="text-xs font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">{{ __('sales.create.cart.net_total') }}</span>
                    <span class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight tabular-nums" id="total-amount">
                        0,00 <span class="text-xs font-bold text-slate-400">MT</span>
                    </span>
                </div>
            </div>

            {{-- Bloco 4: Pagamento, Troco & Observações --}}
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="payment_method" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">
                            {{ __('sales.create.cart.payment_means') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="payment_method" name="payment_method" required
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                            <option value="cash" selected>{{ __('sales.create.cart.pm_cash') }}</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="emola">e-Mola</option>
                            <option value="card">{{ __('sales.create.cart.pm_card') }}</option>
                            <option value="transfer">{{ __('sales.create.cart.pm_transfer') }}</option>
                            <option value="credit">{{ __('sales.create.cart.pm_credit') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="notes" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">
                            {{ __('sales.create.cart.notes') }}
                        </label>
                        <input type="text" id="notes" name="notes" placeholder="{{ __('sales.create.cart.notes_ph') }}"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                    </div>
                </div>

                {{-- Linha Dinâmica de Valor Entregue & Troco (Apenas em Dinheiro) --}}
                <div id="cash-tendered-row" class="grid grid-cols-2 gap-2.5 p-2.5 bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-900/50 rounded-xl items-center">
                    <div>
                        <label for="amount_paid" class="block text-[10px] font-bold uppercase text-emerald-800 dark:text-emerald-300 mb-0.5">
                            {{ __('sales.create.cart.amount_received') }}
                        </label>
                        <input type="number" step="0.01" min="0" id="amount_paid" name="amount_paid" placeholder="0.00"
                               class="w-full px-2.5 py-1 bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-800 rounded-lg text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div class="text-right pr-1">
                        <span class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">{{ __('sales.create.cart.change_due') }}</span>
                        <strong id="change-display" class="text-sm font-black text-emerald-600 dark:text-emerald-400 tabular-nums">0,00 MT</strong>
                    </div>
                </div>
            </div>

            {{-- Campos Ocultos para Submissão --}}
            <input type="hidden" name="general_discount" id="hidden-general-discount">
            <input type="hidden" name="general_discount_type" id="hidden-general-discount-type">
            <input type="hidden" name="general_discount_reason" id="hidden-general-discount-reason">

            {{-- Rodapé Fixo no Mobile Sider: Botão Principal de Conclusão + Operações Secundárias --}}
            <div id="cart-actions-footer" class="sales-cart-actions bg-white dark:bg-slate-900 pt-3 pb-1 border-t border-slate-200/80 dark:border-slate-800 space-y-2 max-lg:sticky max-lg:bottom-0 max-lg:z-10">
                <button type="submit" 
                        id="finalize-sale" 
                        disabled
                        class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 dark:disabled:bg-slate-800 disabled:text-slate-400 dark:disabled:text-slate-500 disabled:cursor-not-allowed text-white font-extrabold text-sm rounded-xl transition flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                    <i class="fa-solid fa-check-circle text-base"></i>
                    <span>{{ __('sales.create.cart.finalize_sale') }}</span>
                </button>

                {{-- Operações Secundárias: Converter em Encomenda ou Crédito --}}
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" 
                            id="save-as-order"
                            class="py-2 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-900/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/80 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-clipboard-list text-[11px]"></i>
                        <span>{{ __('sales.create.cart.create_order') }}</span>
                    </button>
                    <button type="button" 
                            id="save-as-debt"
                            class="py-2 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/80 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-hand-holding-dollar text-[11px]"></i>
                        <span>{{ __('sales.create.cart.register_credit') }}</span>
                    </button>
                </div>
            </div>

        </form>

    </div>
</div>
