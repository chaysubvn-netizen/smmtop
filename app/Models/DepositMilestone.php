<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class DepositMilestone extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'min_amount',
        'bonus_percent',
        'bonus_time',
        'order',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'min_amount' => 'integer',
        'bonus_percent' => 'decimal:2',
        'bonus_time' => 'integer',
        'order' => 'integer',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    /**
     * Format min_amount to currency
     */
    public function getMinAmountFormattedAttribute()
    {
        return number_format($this->min_amount, 0, ',', '.') . ' VND';
    }

    /**
     * Format bonus_percent
     */
    public function getBonusPercentFormattedAttribute()
    {
        return number_format((float)$this->bonus_percent, 2, ',', '.') . '%';
    }

    /**
     * Display bonus percent for view: "+10%" or "+10.5%" (no trailing zeros)
     */
    public function getDisplayBonusPercentAttribute(): string
    {
        $percent = (float) $this->bonus_percent;
        $isWhole = ($percent == (int) $percent);
        if ($isWhole) {
            return '+' . number_format($percent, 0, ',', '.') . '%';
        }
        $formatted = number_format($percent, 2, '.', ',');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return '+' . $formatted . '%';
    }

    /**
     * Check if milestone is expired
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
