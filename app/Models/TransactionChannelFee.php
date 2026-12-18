<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionChannelFee extends Model
{
    protected $fillable = [
        'channel_code',
        'channel_name',
        'category',
        'fixed_amount',
        'percentage_rate',
        'published_rate',
        'is_supported_by_gateway',
    ];

    protected function casts(): array
    {
        return [
            'fixed_amount' => 'integer',
            'percentage_rate' => 'float',
            'is_supported_by_gateway' => 'boolean',
        ];
    }

    public function calculateFee(int $baseAmount): int
    {
        return $this->fixed_amount + (int) round($baseAmount * ($this->percentage_rate / 100));
    }
}
