<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisbursementSchedule extends Model
{
    public const SOURCE_SANTRI = 'santri_balance';
    public const SOURCE_COMMON = 'common_pool';

    protected $fillable = [
        'title',
        'funding_source',
        'amount_per_santri',
        'schedule_days',
        'is_active',
        'last_run_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_per_santri' => 'integer',
            'schedule_days' => 'array',
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(DisbursementRequest::class, 'schedule_id');
    }
}
