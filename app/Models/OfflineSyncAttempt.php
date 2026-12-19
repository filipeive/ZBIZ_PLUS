<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Tentativa de sincronização de uma venda offline (Workstream C4).
 */
class OfflineSyncAttempt extends Model
{
    use BelongsToTenant;

    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'tenant_id', 'branch_id', 'user_id', 'offline_id', 'status', 'http_status',
        'reviewed', 'review_reason', 'errors', 'sale_id',
    ];

    protected $casts = [
        'reviewed' => 'boolean',
        'errors' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}
