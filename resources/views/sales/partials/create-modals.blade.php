{{-- MODAL: Edição de Preços dos Itens (Tailwind Fixed Overlay) --}}
<div id="editPricesModal" class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" aria-hidden="true">
    <div class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/40">
            <h5 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-sky-500"></i>
                <span>{{ __('sales.create.modals.edit_prices_title') }}</span>
            </h5>
            <button aria-label="{{ __('layout.a11y.close') }}" type="button" data-close-modal="editPricesModal" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 text-sm cursor-pointer transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-4 max-h-[65vh] overflow-y-auto">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="price-edit-table">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                            <th class="py-2.5 px-3">{{ __('sales.create.modals.th_article') }}</th>
                            <th class="py-2.5 px-3 text-center">{{ __('sales.create.modals.th_qty') }}</th>
                            <th class="py-2.5 px-3">{{ __('sales.create.modals.th_base_price') }}</th>
                            <th class="py-2.5 px-3">{{ __('sales.create.modals.th_final_price') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('sales.create.modals.th_unit_discount') }}</th>
                        </tr>
                    </thead>
                    <tbody id="price-edit-tbody" class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Preenchido via JS --}}
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex justify-end gap-2">
            <button type="button" data-close-modal="editPricesModal" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold transition cursor-pointer">
                {{ __('sales.create.modals.cancel') }}
            </button>
            <button type="button" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-bold transition cursor-pointer" id="save-price-changes">
                {{ __('sales.create.modals.save_changes') }}
            </button>
        </div>
    </div>
</div>

{{-- SIDER / DRAWER: Converter Carrinho em Encomenda --}}
<div id="orderCreationOffcanvas" class="hidden fixed inset-0 z-50 justify-end bg-slate-950/60 backdrop-blur-xs" tabindex="-1" aria-hidden="true">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border-l border-slate-200 dark:border-slate-800 h-full flex flex-col justify-between shadow-2xl">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-amber-500 text-slate-950 font-bold shrink-0">
            <h5 class="text-sm font-bold flex items-center gap-2">
                <i class="fa-solid fa-clipboard-list"></i>
                <span>{{ __('sales.create.modals.convert_order_title') }}</span>
            </h5>
            <button aria-label="{{ __('layout.a11y.close') }}" type="button" data-close-modal="orderCreationOffcanvas" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-950 hover:bg-amber-600/40 text-sm cursor-pointer transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4 flex-1">
            <form id="order-form" action="{{ route('orders.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="order_customer_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.customer_name') }}</label>
                    <input type="text" id="order_customer_name" name="customer_name" required
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="order_customer_phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.phone') }}</label>
                    <input type="text" id="order_customer_phone" name="customer_phone"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="order_description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.description_instructions') }}</label>
                    <textarea id="order_description" name="description" rows="3" required
                              class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="delivery_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.delivery_date') }}</label>
                        <input type="date" id="delivery_date" name="delivery_date"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label for="priority" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.priority') }}</label>
                        <select id="priority" name="priority" required
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="low">{{ __('sales.create.modals.prio_low') }}</option>
                            <option value="medium" selected>{{ __('sales.create.modals.prio_medium') }}</option>
                            <option value="high">{{ __('sales.create.modals.prio_high') }}</option>
                            <option value="urgent">{{ __('sales.create.modals.prio_urgent') }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="estimated_amount" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.estimated_amount') }}</label>
                        <input type="number" id="estimated_amount" name="estimated_amount" step="0.01" readonly
                               class="w-full px-3 py-2 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-300 cursor-not-allowed">
                    </div>
                    <div>
                        <label for="advance_payment" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.advance') }}</label>
                        <input type="number" id="advance_payment" name="advance_payment" step="0.01" value="0"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>
                <input type="hidden" name="items" id="order-items-input">
            </form>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 flex gap-2 shrink-0">
            <button type="button" data-close-modal="orderCreationOffcanvas" class="flex-1 py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition cursor-pointer">
                {{ __('sales.create.modals.cancel') }}
            </button>
            <button type="button" class="flex-1 py-2.5 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer" id="submit-order-form">
                <i class="fa-solid fa-save"></i>
                <span>{{ __('sales.create.modals.confirm_order') }}</span>
            </button>
        </div>
    </div>
</div>

{{-- SIDER / DRAWER: Criar Dívida / Crédito --}}
<div id="debtCreationOffcanvas" class="hidden fixed inset-0 z-50 justify-end bg-slate-950/60 backdrop-blur-xs" tabindex="-1" aria-hidden="true">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border-l border-slate-200 dark:border-slate-800 h-full flex flex-col justify-between shadow-2xl">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-rose-600 text-white font-bold shrink-0">
            <h5 class="text-sm font-bold flex items-center gap-2">
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span>{{ __('sales.create.modals.debt_title') }}</span>
            </h5>
            <button aria-label="{{ __('layout.a11y.close') }}" type="button" data-close-modal="debtCreationOffcanvas" class="w-8 h-8 rounded-lg flex items-center justify-center text-white hover:bg-rose-700 text-sm cursor-pointer transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4 flex-1">
            <div class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-xl flex items-start gap-2.5 text-xs text-amber-900 dark:text-amber-200">
                <i class="fa-solid fa-circle-exclamation text-amber-600 mt-0.5 text-sm"></i>
                <div>
                    <strong>{{ __('sales.create.modals.warning_label') }}</strong> {{ __('sales.create.modals.warning_text') }}
                </div>
            </div>

            <form id="debt-form" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="debt_customer_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.customer_name') }}</label>
                        <input type="text" id="debt_customer_name" required
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label for="debt_customer_phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.phone') }}</label>
                        <input type="text" id="debt_customer_phone"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                </div>

                <div>
                    <label for="debt_description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.debt_desc') }}</label>
                    <input type="text" id="debt_description" value="Venda a crédito" required maxlength="255"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="debt_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.sale_date') }}</label>
                        <input type="date" id="debt_date" value="{{ now()->format('Y-m-d') }}" required
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label for="due_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.due_30d') }}</label>
                        <input type="date" id="due_date"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                </div>

                <div>
                    <label for="debt_notes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('sales.create.modals.debt_notes') }}</label>
                    <textarea id="debt_notes" rows="2" maxlength="500" placeholder="{{ __('sales.create.modals.debt_notes_ph') }}"
                              class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>

                <input type="hidden" id="debt-items-input">
            </form>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 flex gap-2 shrink-0">
            <button type="button" data-close-modal="debtCreationOffcanvas" class="flex-1 py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition cursor-pointer">
                {{ __('sales.create.modals.cancel') }}
            </button>
            <button type="button" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer" id="submit-debt-form">
                <i class="fa-solid fa-save"></i>
                <span>{{ __('sales.create.modals.confirm_credit') }}</span>
            </button>
        </div>
    </div>
</div>
