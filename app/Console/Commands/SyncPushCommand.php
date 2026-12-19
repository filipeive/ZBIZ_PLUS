<?php

namespace App\Console\Commands;

use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncPushCommand extends Command
{
    protected $signature = 'zbiz:sync-push
                            {--tenant= : ID do Tenant específico para sincronizar}
                            {--limit=50 : Quantidade máxima de registos por lote}
                            {--auto : Execução automática agendada (respeita SYNC_MODE e verifica internet antes de enviar)}
                            {--if-online : Só envia se o servidor na nuvem responder}
                            {--dry-run : Apenas simula o envio sem contactar o servidor ou alterar registos}';

    protected $description = 'Sincroniza vendas e movimentações de stock locais para o servidor central na nuvem de forma assíncrona e idempotente';

    public function handle(): int
    {
        $this->info("==============================================================================");
        $this->info("   ZBIZ+ — SINCRONIZAÇÃO ASSÍNCRONA LOCAL -> NUVEM");
        $this->info("==============================================================================");

        $cloudUrl = config('services.sync.cloud_url', 'https://zbizplus.online/api/sync/ingest');
        $limit = (int)$this->option('limit');
        $dryRun = (bool)$this->option('dry-run');
        $isAuto = (bool)$this->option('auto');
        $checkOnline = $isAuto || (bool)$this->option('if-online');

        if ($isAuto && strtolower((string) config('services.sync.mode', 'auto')) === 'manual') {
            $this->line('   -> SYNC_MODE=manual ativo. Sincronização automática ignorada.');
            return Command::SUCCESS;
        }

        // Determinar Tenants a sincronizar
        $tenantIdOption = $this->option('tenant');
        if ($tenantIdOption) {
            $tenants = Tenant::withoutGlobalScopes()->where('id', $tenantIdOption)->get();
        } else {
            $tenants = Tenant::withoutGlobalScopes()->whereIn('status', ['active', 'trial'])->get();
        }

        if ($tenants->isEmpty()) {
            $this->warn("Nenhum tenant ativo encontrado para sincronização.");
            return Command::SUCCESS;
        }

        $totalSyncedSales = 0;
        $hadCredentialError = false;
        /** @var array<int, \App\Support\Sync\SyncPushOutcome> $outcomes */
        $outcomes = [];
        $totalSyncedMovements = 0;

        foreach ($tenants as $tenant) {
            $this->line("A verificar registos pendentes para: <comment>{$tenant->name}</comment> (ID: {$tenant->id})...");

            // 1. Buscar Vendas Pendentes
            // 1. Buscar Categorias Locais
            $localCategories = \App\Models\Category::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->get()
                ->map(fn($c) => [
                    'name'        => $c->name,
                    'description' => $c->description,
                    'type'        => $c->type ?? 'product',
                    'color'       => $c->color,
                    'icon'        => $c->icon,
                    'is_active'   => (bool)$c->is_active,
                ])->toArray();

            // 2. Buscar Produtos Locais
            $localProducts = \App\Models\Product::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->with('category')
                ->get()
                ->map(fn($p) => [
                    'name'              => $p->name,
                    'barcode'           => $p->barcode,
                    'sku'               => $p->sku,
                    'category_name'     => $p->category?->name,
                    'type'              => $p->type ?? 'product',
                    'purchase_price'    => (float)($p->purchase_price ?? 0),
                    'selling_price'     => (float)($p->selling_price ?? 0),
                    'promotional_price' => $p->promotional_price ? (float)$p->promotional_price : null,
                    'stock_quantity'    => (int)($p->stock_quantity ?? 0),
                    'min_stock_level'   => (int)($p->min_stock_level ?? 5),
                    'unit'              => $p->unit ?? 'unidade',
                    'is_active'         => (bool)$p->is_active,
                    'is_tax_exempt'     => (bool)$p->is_tax_exempt,
                    'tax_rate'          => (float)($p->tax_rate ?? 16),
                ])->toArray();

            // 3. Buscar Vendas Pendentes
            $pendingSales = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereNull('synced_at')
                ->with(['items.product', 'branch', 'user'])
                ->limit($limit)
                ->get();

            // 2. Buscar Movimentos de Stock Pendentes
            // 4. Buscar Movimentos de Stock Pendentes
            $pendingMovements = StockMovement::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereNull('synced_at')
                ->with(['product', 'branch', 'user'])
                ->limit($limit)
                ->get();

            $this->line("   -> Catálogo Local: <info>" . count($localCategories) . " categorias</info>, <info>" . count($localProducts) . " produtos</info>.");

            if ($pendingSales->isEmpty() && $pendingMovements->isEmpty()) {
                $this->line("   -> Sem transações comerciais pendentes. Enviando pacote de alinhamento de catálogo e status...");
            } else {
                $this->line("   -> Pendentes: <info>{$pendingSales->count()} vendas</info>, <info>{$pendingMovements->count()} movimentos de stock</info>.");
            }

            // 3. Montar Carga Útil Idempotente
            // 5. Montar Carga Útil Idempotente
            $salesPayload = [];
            foreach ($pendingSales as $sale) {
                $offlineId = $sale->offline_id ?: ('OFF-' . $sale->id . '-' . $sale->created_at->timestamp);
                
                // Garantir que a venda local tenha offline_id persistido
                if (!$sale->offline_id) {
                    $sale->updateQuietly(['offline_id' => $offlineId]);
                }

                $salesPayload[] = [
                    'offline_id'           => $offlineId,
                    'branch_id'            => $sale->branch_id,
                    'branch_name'          => $sale->branch?->name,
                    'user_id'              => $sale->user_id,
                    'user_name'            => $sale->user?->name,
                    'customer_id'          => $sale->customer_id,
                    'customer_name'        => $sale->customer_name,
                    'customer_phone'       => $sale->customer_phone,
                    'customer_nuit'        => $sale->customer_nuit,
                    'customer_address'     => $sale->customer_address,
                    'subtotal'             => (float)$sale->subtotal,
                    'discount_amount'      => (float)$sale->discount_amount,
                    'discount_percentage'  => (float)($sale->discount_percentage ?? 0),
                    'discount_type'        => $sale->discount_type,
                    'discount_reason'      => $sale->discount_reason,
                    'total_amount'         => (float)$sale->total_amount,
                    'amount_paid'          => (float)$sale->amount_paid,
                    'change_amount'        => (float)$sale->change_amount,
                    'tax_regime'           => $sale->tax_regime,
                    'tax_rate'             => (float)$sale->tax_rate,
                    'tax_amount'           => (float)$sale->tax_amount,
                    'tax_exemption_reason' => $sale->tax_exemption_reason,
                    'prices_include_tax'   => (bool)$sale->prices_include_tax,
                    'invoice_type'         => $sale->invoice_type,
                    'invoice_number'       => $sale->invoice_number,
                    'payment_method'       => $sale->payment_method,
                    'notes'                => $sale->notes,
                    'sale_date'            => $sale->sale_date ? $sale->sale_date->toDateTimeString() : $sale->created_at->toDateTimeString(),
                    'items'                => $sale->items->map(fn($item) => [
                        'product_id'          => $item->product_id,
                        'product_name'        => $item->product?->name,
                        'product_barcode'     => $item->product?->barcode,
                        'product_sku'         => $item->product?->sku,
                        'quantity'            => $item->quantity,
                        'original_unit_price' => (float)($item->original_unit_price ?? $item->unit_price),
                        'unit_price'          => (float)$item->unit_price,
                        'total_price'         => (float)($item->total_price ?? ($item->quantity * $item->unit_price)),
                        'discount_amount'     => (float)($item->discount_amount ?? 0),
                        'discount_percentage' => (float)($item->discount_percentage ?? 0),
                        'discount_type'       => $item->discount_type,
                        'discount_reason'     => $item->discount_reason,
                    ])->toArray(),
                ];
            }

            $movementsPayload = [];
            foreach ($pendingMovements as $mov) {
                $offlineId = $mov->offline_id ?: ('SM-' . $mov->id . '-' . $mov->created_at->timestamp);

                if (!$mov->offline_id) {
                    $mov->updateQuietly(['offline_id' => $offlineId]);
                }

                $movementsPayload[] = [
                    'offline_id'      => $offlineId,
                    'branch_id'       => $mov->branch_id,
                    'branch_name'     => $mov->branch?->name,
                    'product_id'      => $mov->product_id,
                    'product_name'    => $mov->product?->name,
                    'product_barcode' => $mov->product?->barcode,
                    'product_sku'     => $mov->product?->sku,
                    'user_id'         => $mov->user_id,
                    'user_name'       => $mov->user?->name,
                    'movement_type'   => $mov->movement_type,
                    'quantity'        => (int)$mov->quantity,
                    'reason'          => $mov->reason,
                    'reference_id'    => $mov->reference_id,
                    'movement_date'   => $mov->movement_date ? $mov->movement_date->toDateString() : $mov->created_at->toDateString(),
                ];
            }

            $requestData = [
                'tenant_id'       => $tenant->id,
                'tenant_slug'     => $tenant->slug,
                'source_instance' => gethostname() ?: 'local-machine',
                'categories'      => $localCategories,
                'products'        => $localProducts,
                'sales'           => $salesPayload,
                'stock_movements' => $movementsPayload,
            ];

            // Permitir override por definições do próprio Tenant
            $tenantCloudUrl = \App\Models\Setting::where('tenant_id', $tenant->id)->where('key', 'cloud_sync_url')->value('value');
            $tenantSyncMode = \App\Models\Setting::where('tenant_id', $tenant->id)->where('key', 'sync_mode')->value('value');
            $effectiveCloudUrl = !empty($tenantCloudUrl) ? trim((string) $tenantCloudUrl) : (string) $cloudUrl;

            if ($isAuto && strtolower((string) $tenantSyncMode) === 'manual') {
                $this->line("   -> Sync do tenant definido como manual; envio automático ignorado.");
                continue;
            }

            // C9.3: destino validado (HTTPS, host autorizado pelo operador, IP público fixado).
            try {
                $target = app(\App\Support\Sync\SyncTargetPolicy::class)->resolve($effectiveCloudUrl);
            } catch (\App\Support\Sync\UnsafeSyncTargetException $e) {
                if ($e->unresolvable && $checkOnline) {
                    $this->line("   -> Sem ligação à internet — a operar em modo offline. Sincronização adiada.");
                    continue;
                }
                $this->error("   -> Destino de sincronização recusado: {$e->getMessage()}");
                $hadCredentialError = true;
                continue;
            }
            $effectiveSyncToken = \App\Support\Sync\SyncCredentials::outboundTokenFor($tenant->id, $target);

            if ($effectiveSyncToken === null) {
                $this->error("   -> Token de sincronização não configurado para este tenant nem no ambiente (CLOUD_SYNC_TOKEN). Envio ignorado.");
                $hadCredentialError = true;
                continue;
            }

            if ($dryRun) {
                $this->warn("   [SIMULAÇÃO / DRY-RUN] Lote preparado com sucesso para {$effectiveCloudUrl}. Nada foi enviado.");
                continue;
            }

            if ($checkOnline) {
                $probeUrl = $this->resolveHealthProbeUrl($effectiveCloudUrl);
                try {
                    $probeTarget = $target->withPath((string) parse_url($probeUrl, PHP_URL_PATH));
                    $probe = \App\Support\Sync\SyncHttp::for($probeTarget, 3)->get($probeTarget->url);
                    if ($probe->status() >= 500) {
                        $this->line("   -> Nuvem temporariamente indisponível (HTTP {$probe->status()}) — a operar em modo offline. Sincronização adiada.");
                        continue;
                    }
                } catch (\Throwable $e) {
                    $this->line("   -> Sem ligação à internet — a operar em modo offline. Sincronização adiada.");
                    continue;
                }
            }

            // 4. Envio HTTP para o Servidor Central
            $this->line("   A enviar pacote para a nuvem: <comment>{$effectiveCloudUrl}</comment>...");

            // C11.7 (C10-F04): só os registos confirmados individualmente pela nuvem saem de pendentes.
            $sentSaleIds = array_column($salesPayload, 'offline_id');
            $sentMovementIds = array_column($movementsPayload, 'offline_id');
            try {
                $response = \App\Support\Sync\SyncHttp::for($target, 15, $effectiveSyncToken)
                    ->post($target->url, $requestData);
                $outcome = \App\Support\Sync\SyncPushOutcome::fromResponse($response, $sentSaleIds, $sentMovementIds);
            } catch (\Throwable $e) {
                $outcome = \App\Support\Sync\SyncPushOutcome::fromException($e, count($sentSaleIds), count($sentMovementIds));
            }

            $syncedAt = now();
            if ($outcome->confirmedSales !== []) {
                Sale::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('synced_at')
                    ->whereIn('offline_id', $outcome->confirmedSales)->update(['synced_at' => $syncedAt]);
            }
            if ($outcome->confirmedMovements !== []) {
                StockMovement::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('synced_at')
                    ->whereIn('offline_id', $outcome->confirmedMovements)->update(['synced_at' => $syncedAt]);
            }
            $totalSyncedSales += count($outcome->confirmedSales);
            $totalSyncedMovements += count($outcome->confirmedMovements);
            $outcomes[$tenant->id] = $outcome;

            $summary = sprintf(
                'vendas %d/%d, movimentos %d/%d confirmados; %d pendente(s)',
                count($outcome->confirmedSales), $outcome->sentSales,
                count($outcome->confirmedMovements), $outcome->sentMovements,
                $outcome->pendingCount()
            );

            if ($outcome->isSuccess()) {
                $this->info("   ✓ Sincronização concluída: {$summary}.");
            } elseif ($outcome->isPartial()) {
                $this->warn("   ! Sincronização PARCIAL: {$summary}.");
            } else {
                $this->error("   ✗ Sincronização falhou ({$outcome->label()}): {$outcome->message}");
                $this->line("     {$summary}.");
            }
            foreach ($outcome->errorSamples as $sample) {
                $this->line("     - {$sample}");
            }

            // Metadados de licença só de um lote válido da nuvem.
            $resJson = $outcome->isValidBatch() ? ($outcome->json ?? []) : [];
            $licenseMeta = $resJson['license_meta'] ?? null;
            if ($licenseMeta) {
                $remoteLicStatus = $licenseMeta['remote_license_status'] ?? null;
                $remoteLicExpires = $licenseMeta['remote_license_expires_at'] ?? null;
                $remoteTenantStatus = $licenseMeta['remote_tenant_status'] ?? null;

                if ($remoteLicStatus === 'revoked' || $remoteTenantStatus === 'suspended') {
                    $tenant->updateQuietly([
                        'license_status' => $remoteLicStatus ?? 'revoked',
                        'status'         => $remoteTenantStatus ?? $tenant->status,
                    ]);
                    \App\Models\LicenseKey::withoutGlobalScopes()
                        ->where('tenant_id', $tenant->id)
                        ->where('status', 'active')
                        ->update(['status' => 'revoked', 'revoked_at' => now()]);

                    $this->warn("     ! Alerta: Licença foi revogada/suspensa remotamente pelo servidor central.");
                } elseif ($remoteLicExpires && !\App\Support\Licensing\LicenseMetaSignature::verify($licenseMeta, $tenant->slug)) {
                    // C11 §7 (C10-E1): renovação só com metadados assinados por chave confiável.
                    $this->warn('     ! Renovação de licença recebida sem assinatura válida: ignorada.');
                    Log::warning('[SyncPush] license_meta sem assinatura válida; renovação ignorada.', ['tenant_id' => $tenant->id]);
                } elseif ($remoteLicExpires) {
                    $newExpiry = \Carbon\Carbon::parse($remoteLicExpires);
                    if (!$tenant->license_expires_at || $newExpiry->greaterThan($tenant->license_expires_at)) {
                        $tenant->updateQuietly([
                            'license_expires_at'   => $newExpiry,
                            'subscription_ends_at' => $newExpiry,
                            'license_status'       => 'active',
                        ]);
                        $this->info("     ✓ Licença renovada pela nuvem até: {$newExpiry->format('d/m/Y')}.");
                    }
                }
            }

            \Illuminate\Support\Facades\Cache::put(self::outcomeCacheKey($tenant->id), $outcome->toArray() + ['at' => now()->toIso8601String()], now()->addDays(30));
            if ($outcome->isSuccess()) {
                \Illuminate\Support\Facades\Cache::put('tenant_' . $tenant->id . '_last_sync_push', now()->format('d/m/Y H:i:s'), now()->addDays(30));
            }

            // Sem corpo da resposta no log: só estado e contagens.
            Log::log($outcome->isSuccess() ? 'info' : 'warning', '[SyncPush] Resultado do lote: ' . $outcome->status, [
                'tenant_id'   => $tenant->id,
                'http_status' => $outcome->httpStatus,
                'sent'        => $outcome->sentSales + $outcome->sentMovements,
                'confirmed'   => count($outcome->confirmedSales) + count($outcome->confirmedMovements),
            ]);
        }

        $this->info("==============================================================================");
        $this->info("   FIM DO PROCESSO: {$totalSyncedSales} vendas e {$totalSyncedMovements} movimentos sincronizados.");
        $this->info("==============================================================================");

        // C11.7: 0 = tudo confirmado (ou nada a enviar / adiado offline); 1 = falha; 2 = parcial.
        $failed = $hadCredentialError || collect($outcomes)->contains(fn ($o) => !$o->isValidBatch());
        if ($failed) {
            return Command::FAILURE;
        }
        if (collect($outcomes)->contains(fn ($o) => $o->isPartial())) {
            return Command::INVALID;
        }

        return Command::SUCCESS;
    }

    public static function outcomeCacheKey(int $tenantId): string
    {
        return 'tenant_' . $tenantId . '_last_sync_outcome';
    }

    private function resolveHealthProbeUrl(string $ingestUrl): string
    {
        if (str_contains($ingestUrl, '/api/sync/ingest')) {
            return str_replace('/api/sync/ingest', '/up', $ingestUrl);
        }

        $parts = parse_url($ingestUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? 'zbizplus.online';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return "{$scheme}://{$host}{$port}/up";
    }
}
