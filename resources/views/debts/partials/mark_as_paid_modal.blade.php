<div class="modal fade" id="markAsPaidModal" tabindex="-1" aria-labelledby="markAsPaidModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-slate-900 border border-slate-800 text-white rounded-3xl p-2 shadow-2xl">
            <div class="modal-header border-b border-slate-800 pb-3">
                <h5 class="modal-title text-sm font-black text-white flex items-center gap-2" id="markAsPaidModalLabel">
                    <i class="fa-solid fa-circle-check text-emerald-400"></i> {{ __('debts.partials.settle_full_title') }}
                </h5>
                <button type="button" class="text-slate-400 hover:text-white" data-bs-dismiss="modal" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('debts.add-payment', $debt) }}" method="POST">
                @csrf
                <div class="modal-body space-y-4 py-4 text-xs text-slate-300">
                    <p>{{ __('debts.partials.settle_prose_1') }} <strong class="text-white">#{{ $debt->id }}</strong> {{ __('debts.partials.settle_prose_2') }} <strong class="text-white">{{ $debt->debtor_name }}</strong> {{ __('debts.partials.settle_prose_3') }}</p>
                    <p>{{ __('debts.partials.settle_prose_4') }} <strong class="text-rose-400 font-mono font-bold">MT {{ number_format($debt->remaining_amount, 2, ',', '.') }}</strong> {{ __('debts.partials.settle_prose_5') }}</p>
                    
                    <div>
                        <label for="paid_payment_method" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('debts.partials.balance_payment_method') }}</label>
                        <select name="payment_method" id="paid_payment_method" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-white text-xs" required>
                            <option value="cash">{{ __('debts.pay.method_cash_register') }}</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="emola">e-Mola</option>
                            <option value="card">{{ __('debts.partials.method_pos_card') }}</option>
                            <option value="transfer">{{ __('debts.pay.method_bank_transfer') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="paid_payment_date" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('debts.payment.label_payment_date') }}</label>
                        <input type="date" name="payment_date" id="paid_payment_date" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-white text-xs" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    </div>

                    <div>
                        <label for="paid_notes" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('debts.partials.final_notes') }}</label>
                        <textarea name="notes" id="paid_notes" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-white text-xs" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-t border-slate-800 pt-3 flex justify-end gap-2">
                    <input type="hidden" name="amount" value="{{ number_format((float) $debt->remaining_amount, 2, '.', '') }}">
                    <button type="button" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl text-xs font-bold" data-bs-dismiss="modal">{{ __('debts.pay.cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md">{{ __('debts.partials.confirm_settlement') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
