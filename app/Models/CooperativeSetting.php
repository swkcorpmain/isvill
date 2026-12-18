<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CooperativeSetting extends Model
{
    public const FEE_FIXED = 'fixed';
    public const FEE_PERCENTAGE = 'percentage';

    public const BEARER_SENDER = 'sender';
    public const BEARER_DEDUCT = 'deduct_from_amount';

    public const DISBURSE_MANUAL = 'manual';
    public const DISBURSE_FLIP = 'flip_api';

    protected $fillable = [
        'foundation_name',
        'admin_fee_type',
        'admin_fee_value',
        'admin_fee_bearer',
        'disbursement_mode',
        'flip_environment',
        'common_pool_balance',
        'admin_fee_revenue',
    ];

    protected function casts(): array
    {
        return [
            'admin_fee_value' => 'float',
            'common_pool_balance' => 'integer',
            'admin_fee_revenue' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'foundation_name' => 'Pondok Pesantren Modern Islamic Village',
                'admin_fee_type' => self::FEE_FIXED,
                'admin_fee_value' => 2500,
                'admin_fee_bearer' => self::BEARER_SENDER,
                'disbursement_mode' => self::DISBURSE_MANUAL,
                'flip_environment' => 'sandbox',
                'common_pool_balance' => 0,
                'admin_fee_revenue' => 0,
            ]
        );
    }

    /**
     * Return the configured foundation name without failing if migrations have not run yet.
     */
    public static function foundationName(): string
    {
        try {
            if (Schema::hasTable('cooperative_settings')) {
                return static::current()->foundation_name;
            }
        } catch (\Throwable) {
            // Fall back when the settings table is unavailable (e.g. unmigrated test DB).
        }

        return 'Pondok Pesantren Modern Islamic Village';
    }

    /**
     * Compute admin fee, total paid by sender, and net amount credited.
     *
     * @return array{base_amount:int,admin_fee:int,total_paid_amount:int,net_credited_amount:int,admin_fee_bearer:string}
     */
    public function calculateAdminFee(int $baseAmount): array
    {
        $adminFee = $this->admin_fee_type === self::FEE_PERCENTAGE
            ? (int) round($baseAmount * ($this->admin_fee_value / 100))
            : (int) round($this->admin_fee_value);

        $adminFee = max(0, $adminFee);

        if ($this->admin_fee_bearer === self::BEARER_DEDUCT) {
            $netCredited = max(0, $baseAmount - $adminFee);
            $totalPaid = $baseAmount;
        } else {
            $netCredited = $baseAmount;
            $totalPaid = $baseAmount + $adminFee;
        }

        return [
            'base_amount' => $baseAmount,
            'admin_fee' => $adminFee,
            'total_paid_amount' => $totalPaid,
            'net_credited_amount' => $netCredited,
            'admin_fee_bearer' => $this->admin_fee_bearer,
        ];
    }
}
