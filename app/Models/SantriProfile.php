<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SantriProfile extends Model
{
    public const EWALLET_PROVIDERS = ['DANA', 'GOPAY', 'SHOPEEPAY'];

    protected $fillable = [
        'user_id',
        'wali_user_id',
        'nis',
        'full_name',
        'class_room',
        'card_barcode',
        'ewallet_provider',
        'ewallet_number',
        'ewallet_account_name',
        'balance',
        'held_balance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'held_balance' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(WalletLedger::class, 'santri_id');
    }

    public function disbursementRequests(): HasMany
    {
        return $this->hasMany(DisbursementRequest::class, 'santri_id');
    }

    public function posTransactions(): HasMany
    {
        return $this->hasMany(PosTransaction::class, 'santri_id');
    }

    public function getAvailableBalanceAttribute(): int
    {
        return max(0, $this->balance - $this->held_balance);
    }

    public function hasEwalletConfigured(): bool
    {
        return ! empty($this->ewallet_provider) && ! empty($this->ewallet_number);
    }
}
