{{-- C4: vendas offline rejeitadas pelo servidor. Ficam guardadas neste dispositivo até serem
     reenviadas; a revisão (preço praticado offline) exige override_price e motivo. --}}
<div x-cloak
     x-show="showOfflineReviewModal"
     class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4"
     @keydown.escape.window="showOfflineReviewModal = false"
     @click.self="showOfflineReviewModal = false">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl w-full max-w-lg p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <div>
                <h3 class="text-sm font-black text-slate-900 dark:text-white font-heading">Vendas offline por rever</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Rejeitadas pelo servidor. Continuam guardadas neste dispositivo e não foram registadas.</p>
            </div>
            <button type="button" @click="showOfflineReviewModal = false" aria-label="Fechar"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="space-y-2 max-h-[60vh] overflow-y-auto">
            <template x-for="entry in offlineReviewItems" :key="entry.offline_id">
                <div class="rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/60 dark:bg-rose-950/30 p-3 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono font-bold text-slate-700 dark:text-slate-200" x-text="entry.offline_id"></span>
                        <span class="font-mono font-black text-slate-900 dark:text-white" x-text="formatCurrency(offlineSaleTotal(entry))"></span>
                    </div>
                    <p class="text-xs text-rose-700 dark:text-rose-300" x-text="entry._sync?.error"></p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="retryOfflineSale(entry.offline_id)"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer">
                            Tentar de novo
                        </button>
                        <button type="button" x-show="canOverridePrice" @click="reviewOfflineSale(entry.offline_id)"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-tenant text-tenant-contrast hover:bg-tenant-hover cursor-pointer">
                            Rever e reenviar (autorizado)
                        </button>
                        <span x-show="!canOverridePrice" class="text-[11px] text-slate-500 dark:text-slate-400 self-center">
                            Peça a um utilizador autorizado (gerente) para rever esta venda neste dispositivo.
                        </span>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
