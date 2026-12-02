<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class AffiliateConfig extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'is_enabled',
        'deposit_commission_percent',
        'first_deposit_commission_percent',
        'first_deposit_max',
        'min_withdraw_amount',
        'withdraw_methods',
        'note',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'deposit_commission_percent' => 'decimal:2',
        'first_deposit_commission_percent' => 'decimal:2',
        'first_deposit_max' => 'integer',
        'min_withdraw_amount' => 'integer',
        'withdraw_methods' => 'array',
    ];

    /**
     * Get current affiliate config (singleton)
     */
    public static function getConfig()
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'is_enabled' => true,
                'deposit_commission_percent' => 2,
                'first_deposit_commission_percent' => 1,
                'first_deposit_max' => 1000000,
                'min_withdraw_amount' => 10000,
                'withdraw_methods' => ['Vietcombank', 'MBBank', 'Techcombank'],
            ]
        );
    }
}
