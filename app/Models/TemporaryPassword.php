<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class TemporaryPassword extends Model
{
    use HasFactory;

    /**
     * S9: alinhado com o esquema real (`password`, sem `token` nem `tenant_id`/`branch_id`).
     * `password_hash` mantém-se como alias de leitura para os consumidores existentes.
     */
    protected $fillable = [
        'user_id',
        'password',
        'expires_at',
        'is_used',
        'used_at',
        'created_by',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'is_used' => 'boolean',
    ];

    public function getPasswordHashAttribute(): ?string
    {
        return $this->attributes['password'] ?? null;
    }

    // ===== RELACIONAMENTOS =====
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ===== SCOPES =====
    public function scopeActive($query)
    {
        return $query->where('is_used', false)
                    ->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function scopeUsed($query)
    {
        return $query->where('is_used', true);
    }

    // ===== MÉTODOS ESTÁTICOS =====
    public static function createForUser(User $user, string $plainPassword, int $expirationHours = 24): self
    {
        // Invalidar senhas temporárias anteriores
        self::where('user_id', $user->id)
            ->where('is_used', false)
            ->update(self::hasUsedAtColumn() ? ['is_used' => true, 'used_at' => now()] : ['is_used' => true]);

        return self::create([
            'user_id' => $user->id,
            'password' => Hash::make($plainPassword),
            'expires_at' => now()->addHours($expirationHours),
            'created_by' => auth()->id(),
        ]);
    }

    // ===== MÉTODOS DE INSTÂNCIA =====
    public function isValid(): bool
    {
        return !$this->is_used && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function markAsUsed(): void
    {
        $this->update(array_filter([
            'is_used' => true,
            'used_at' => self::hasUsedAtColumn() ? now() : null,
        ], fn ($v) => $v !== null));
    }

    private static function hasUsedAtColumn(): bool
    {
        static $has = null;

        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('temporary_passwords', 'used_at');
    }

    /**
     * Coluna com o momento em que a senha foi usada. Em instalações já migradas é `used_at`;
     * nas que ainda não têm essa coluna recorre-se a `updated_at` como aproximação, para que
     * consultas (ex.: a limpeza agendada) nunca refiram uma coluna inexistente.
     */
    public static function usedTimestampColumn(): string
    {
        return self::hasUsedAtColumn() ? 'used_at' : 'updated_at';
    }

    public function getExpirationStatusAttribute(): string
    {
        if ($this->is_used) {
            return $this->used_at ? 'Usada em ' . $this->used_at->format('d/m/Y H:i') : 'Usada';
        }

        if ($this->isExpired()) {
            return 'Expirou em ' . $this->expires_at->format('d/m/Y H:i');
        }

        return 'Expira em ' . $this->expires_at->diffForHumans();
    }

    // ===== LIMPEZA AUTOMÁTICA =====
    public static function cleanupExpired(): int
    {
        return self::where('expires_at', '<', now()->subDays(7))->delete();
    }
}