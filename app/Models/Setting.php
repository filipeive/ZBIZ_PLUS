<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'tenant_id', 'branch_id','key', 'value', 'group', 'type'];

    /** C11.2: nenhuma definição sensível é gravada ou apagada fora do caminho autorizado. */
    protected static function booted(): void
    {
        static::saving(function (Setting $setting) {
            \App\Support\Settings\SensitiveSettings::assertSettingWritable(
                (string) $setting->key,
                !$setting->exists || $setting->isDirty('value') || $setting->isDirty('key')
            );
        });

        static::deleting(function (Setting $setting) {
            \App\Support\Settings\SensitiveSettings::assertSettingWritable((string) $setting->key, true);
        });
    }

    /**
     * Get a setting value by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        $tenantId = self::currentTenantId();

        // Definição do tenant actual tem precedência; depois a global (tenant_id nulo).
        // Nunca devolve a definição de outro tenant.
        $setting = self::where('key', $key)
            ->where(function ($query) use ($tenantId) {
                $query->whereNull('tenant_id');
                if ($tenantId !== null) {
                    $query->orWhere('tenant_id', $tenantId);
                }
            })
            ->orderByRaw('CASE WHEN tenant_id IS NULL THEN 1 ELSE 0 END')
            ->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Set a setting value by key.
     *
     * @param string $key
     * @param mixed $value
     * @param string $group
     * @param string $type
     * @return Setting
     */
    public static function set($key, $value, $group = 'general', $type = 'string')
    {
        return self::updateOrCreate(
            ['tenant_id' => self::currentTenantId(), 'key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type]
        );
    }

    protected static function currentTenantId(): ?int
    {
        return app(\App\Services\TenantContext::class)->getTenantId()
            ?? (auth()->check() ? auth()->user()->tenant_id : null);
    }
}
