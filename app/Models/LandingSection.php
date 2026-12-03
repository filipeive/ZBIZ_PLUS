<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingSection extends Model
{
    protected $fillable = [
        'section_key',
        'title',
        'description',
        'content',
        'is_visible',
        'sort_order',
        'updated_by',
    ];

    protected $casts = [
        'content' => 'array',
        'is_visible' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
