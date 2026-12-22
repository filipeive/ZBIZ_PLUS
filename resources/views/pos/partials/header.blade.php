<header class="bg-slate-900 border-b border-slate-800 text-white px-3 sm:px-4 py-2 flex items-center justify-between gap-2 shadow-md shrink-0 select-none z-30">
    {{-- Left: Brand & Operator Context --}}
    <div class="flex items-center gap-2 sm:gap-3 flex-wrap min-w-0">
        <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2 group transition shrink-0" title="{{ __('pos.header.go_dashboard') }}">
            <x-brand.tenant-logo
                :src="$theme['logo_url'] ?? current_tenant()?->logo_url"
                :name="current_tenant()?->name"
                size="sm"
                :show-name="true"
                subtitle="POS"
            />
        </a>

        <div class="hidden md:flex items-center gap-2 text-xs">
            <span class="bg-slate-800/90 text-slate-300 px-2.5 py-1 rounded-lg border border-slate-700/80 flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-store text-tenant-ink"></i>
                <span class="font-medium truncate max-w-[120px] lg:max-w-[180px]">{{ current_branch()?->name ?? __('pos.header.main_counter') }}</span>
            </span>
            <span class="bg-slate-800/90 text-slate-300 px-2.5 py-1 rounded-lg border border-slate-700/80 flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-user-tie text-sky-400"></i>
                <span class="font-medium truncate max-w-[110px] lg:max-w-[150px]">{{ auth()->user()?->name ?? __('pos.header.operator') }}</span>
            </span>
        </div>

        {{-- Turno de Caixa Badge & Ações --}}
        <template x-if="shift">
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 text-xs px-2.5 py-1 rounded-lg font-bold flex items-center gap-1.5 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>{{ __('pos.header.shift') }} #<span x-text="shift.id"></span> (<span x-text="shift.opened_at"></span>)</span>
                </span>
                <button @click.stop="openCloseShiftModal()"
                        type="button"
                        aria-label="{{ __('pos.header.close_shift_aria') }}"
                        class="bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black px-2.5 py-1 rounded-lg transition flex items-center gap-1.5 shadow active:scale-95 cursor-pointer min-h-[32px]">
                    <i class="fa-solid fa-lock"></i>
                    <span>{{ __('pos.header.close_drawer') }}</span>
                </button>
            </div>
        </template>
        <template x-if="!shift">
            <button @click.stop="openOpenShiftModal()"
                    type="button"
                    aria-label="{{ __('pos.header.open_shift_aria') }}"
                    class="bg-tenant hover:bg-tenant-hover text-tenant-contrast text-xs font-black px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 shadow-md shadow-tenant/20 active:scale-95 cursor-pointer min-h-[32px] shrink-0">
                <i class="fa-solid fa-door-open"></i>
                <span>{{ __('pos.header.open_drawer') }}</span>
            </button>
        </template>

        {{-- Mesas / Sala (Restaurante) --}}
        @if(!empty($isRestaurant))
            <button @click.stop="openTableModal()"
                    type="button"
                    aria-label="{{ __('pos.header.tables_aria') }}"
                    class="bg-slate-800 hover:bg-slate-700 text-amber-300 border border-amber-500/30 text-xs font-bold px-2.5 py-1.5 rounded-lg transition flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer min-h-[32px] shrink-0"
                    title="{{ __('pos.header.tables_title') }}">
                <i class="fa-solid fa-chair text-amber-400"></i>
                <span class="hidden sm:inline">{{ __('pos.header.tables_label') }}</span>
                <span class="bg-amber-500/20 text-amber-300 px-1.5 py-0.5 rounded text-[10px] font-black"
                      x-text="occupiedTablesCount + ' {{ __('pos.header.occupied_suffix') }}'"></span>
            </button>
        @endif
    </div>

    {{-- Right: Status Indicators & Sair do POS --}}
    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        {{-- Network Status & Offline Queue Pill --}}
        <div class="flex items-center gap-1.5 text-xs">
            <span class="px-2.5 py-1 rounded-lg font-bold flex items-center gap-1.5 border shadow-sm transition"
                  :class="isOnline ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border-rose-500/40 animate-pulse'">
                <i class="fa-solid fa-wifi text-xs" :class="isOnline ? 'text-emerald-400' : 'text-rose-400'"></i>
                <span class="hidden sm:inline" x-text="isOnline ? '{{ __('pos.header.online') }}' : '{{ __('pos.header.offline_cache') }}'"></span>
            </span>

            <template x-if="offlineQueue.length > 0">
                <button @click="syncOffline()"
                        type="button"
                        class="bg-amber-500 hover:bg-amber-400 text-slate-950 px-2.5 py-1 rounded-lg font-black text-xs flex items-center gap-1.5 shadow cursor-pointer active:scale-95 min-h-[32px]">
                    <i class="fa-solid fa-rotate" :class="isSyncing ? 'animate-spin' : ''"></i>
                    <span>{{ __('pos.header.sync') }} (<span x-text="offlineQueue.length"></span>)</span>
                </button>
            </template>

            {{-- C4: vendas offline rejeitadas aguardam revisão (nunca são apagadas) --}}
            <template x-if="offlineReviewItems.length > 0">
                <button @click="showOfflineReviewModal = true"
                        type="button"
                        class="bg-rose-500 hover:bg-rose-400 text-white px-2.5 py-1 rounded-lg font-black text-xs flex items-center gap-1.5 shadow cursor-pointer active:scale-95 min-h-[32px]">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>{{ __('pos.header.review') }} (<span x-text="offlineReviewItems.length"></span>)</span>
                </button>
            </template>
        </div>

        {{-- Fechar POS & Voltar --}}
        <a href="{{ route('dashboard.index') }}"
           class="text-xs bg-rose-600/90 hover:bg-rose-600 text-white font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 shadow shadow-rose-950/30 active:scale-95 min-h-[32px]"
           title="{{ __('pos.header.exit_title') }}">
            <i class="fa-solid fa-power-off text-xs"></i>
            <span class="hidden sm:inline">{{ __('pos.header.exit') }}</span>
        </a>
    </div>
</header>
