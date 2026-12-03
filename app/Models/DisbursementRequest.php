<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisbursementRequest extends Model
{
    public const TYPE_SCHEDULED = 'scheduled';
    public const TYPE_ON_DEMAND = 'on_demand';

    public const SOURCE_SANTRI = 'santri_balance';
    public const SOURCE_COMMON = 'common_pool';

    public const STATUS_PENDING = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FAILED = 'failed';

    public const METHOD_FLIP = 'flip_api';
    public const METHOD_MANUAL = 'manual';

    protected $fillable = [
        'reference_code',
        'santri_id',
        'schedule_id',
        'request_type',
        'funding_source',
        'ewallet_provider',
        'ewallet_number',
        'amount',
        'status',
        'execution_method',
        'requested_by',
        'approved_by',
        'approved_at',
        'processed_by',
        'processed_at',
        'flip_disbursement_id',
        'manual_proof_path',
        'reason',
        'rejection_or_failure_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'approved_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(SantriProfile::class, 'santri_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DisbursementSchedule::class, 'schedule_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
