<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundingTransaction extends Model
{
    public const TARGET_SANTRI = 'santri_deposit';
    public const TARGET_COMMON = 'common_donation';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';

    public const CHANNELS = [
        'qris' => 'QRIS',
        'va_bca' => 'Virtual Account BCA',
        'va_bni' => 'Virtual Account BNI',
        'va_bri' => 'Virtual Account BRI',
        'va_mandiri' => 'Virtual Account Mandiri',
    ];

    public const CHANNEL_FEE_CODES = [
        'qris' => 'qris',
        'va_bca' => 'virtual_account',
        'va_bni' => 'virtual_account',
        'va_bri' => 'virtual_account',
        'va_mandiri' => 'virtual_account',
    ];

    protected $fillable = [
        'reference_code',
        'donor_user_id',
        'donor_name',
        'donor_email',
        'donor_phone',
        'target_type',
        'santri_id',
        'payment_channel',
        'base_amount',
        'admin_fee',
        'gateway_fee',
        'platform_fee',
        'net_credited_amount',
        'total_paid_amount',
        'admin_fee_bearer',
        'status',
        'flip_bill_id',
        'flip_bill_link',
        'payment_code_or_qr',
        'paid_at',
        'webhook_payload',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'integer',
            'admin_fee' => 'integer',
            'gateway_fee' => 'integer',
            'platform_fee' => 'integer',
            'net_credited_amount' => 'integer',
            'total_paid_amount' => 'integer',
            'paid_at' => 'datetime',
            'webhook_payload' => 'array',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_user_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(SantriProfile::class, 'santri_id');
    }
}
