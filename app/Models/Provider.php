<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Provider extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'domain',
        'api_key',
        'currency',
        'exchange_rate',
        'pricing_type',
        'sync_categories',
        'sync_services',
        'sync_prices',
        'update_names',
        'sanitize_html',
        'sync_advanced',
        'profit_percentage',
        'cron_order_limit',
        'low_balance_threshold',
        'is_active',
        'balance',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sync_categories' => 'boolean',
        'sync_services' => 'boolean',
        'sync_prices' => 'boolean',
        'update_names' => 'boolean',
        'sanitize_html' => 'boolean',
        'sync_advanced' => 'boolean',
        'profit_percentage' => 'decimal:2',
        'cron_order_limit' => 'integer',
        'low_balance_threshold' => 'decimal:2',
        'exchange_rate' => 'decimal:2',
        'balance' => 'decimal:2', // Will be rounded based on currency in accessor
    ];

    /**
     * Get balance attribute - round based on currency
     */
    public function getBalanceAttribute($value)
    {
        if ($value === null) {
            return 0;
        }

        // For VND, return as integer (no decimals)
        if ($this->currency === 'VND') {
            return round((float) $value, 0);
        }

        // For USD, return with 2 decimal places
        return round((float) $value, 2);
    }

    /**
     * Set balance attribute - ensure proper format
     */
    public function setBalanceAttribute($value)
    {
        // Convert to float
        $floatValue = (float) $value;

        // Get currency from attributes or existing value
        $currency = $this->attributes['currency'] ?? $this->currency ?? 'VND';

        // For VND, round to integer (no decimals)
        if ($currency === 'VND') {
            $this->attributes['balance'] = round($floatValue, 0);
        } else {
            // For USD, round to 2 decimal places
            $this->attributes['balance'] = round($floatValue, 2);
        }
    }

    /**
     * Get formatted API URL
     */
    public function getApiUrlAttribute()
    {
        return rtrim($this->domain, '/');
    }

    /**
     * Domain host for favicon (e.g. tuongtacsale.com)
     */
    public function getDomainHostAttribute()
    {
        $host = parse_url($this->domain, PHP_URL_HOST);
        if ($host) {
            return $host;
        }
        $cleaned = preg_replace('#^https?://#', '', $this->domain);
        return trim(explode('/', $cleaned)[0] ?? '');
    }

    /**
     * Google Favicon API URL for this provider's domain
     */
    public function getFaviconUrlAttribute()
    {
        $host = $this->domain_host;
        if (!$host) {
            return null;
        }
        return 'https://www.google.com/s2/favicons?domain=' . urlencode($host) . '&sz=32';
    }

    /**
     * Convert price from provider currency to VND
     */
    public function convertToVnd($amount)
    {
        if ($this->currency === 'VND') {
            return $amount;
        }

        if ($this->currency === 'USD' && $this->exchange_rate) {
            return $amount * $this->exchange_rate;
        }

        return $amount; // Fallback
    }

    /**
     * Convert price from VND to provider currency
     */
    public function convertFromVnd($amount)
    {
        if ($this->currency === 'VND') {
            return $amount;
        }

        if ($this->currency === 'USD' && $this->exchange_rate) {
            return $amount / $this->exchange_rate;
        }

        return $amount; // Fallback
    }
}
