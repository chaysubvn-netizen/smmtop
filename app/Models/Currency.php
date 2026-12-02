<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'symbol_left',
        'symbol_right',
        'rate_to_vnd',
        'decimal_places',
        'thousand_separator',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'rate_to_vnd' => 'decimal:4',
        'decimal_places' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get default currency
     */
    public static function getDefault()
    {
        return static::where('is_default', true)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get selected currency from session
     */
    public static function getSelectedCurrency()
    {
        $selectedCurrencyId = session('selected_currency_id');
        if ($selectedCurrencyId) {
            $currency = static::find($selectedCurrencyId);
            if ($currency && $currency->is_active) {
                return $currency;
            }
        }
        return static::getDefault();
    }

    /**
     * Get active currencies
     */
    public static function getActive()
    {
        return static::where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Convert amount from VND to this currency
     */
    public function convertFromVnd($amount)
    {
        if ($this->rate_to_vnd <= 0) {
            return $amount;
        }
        return $amount / $this->rate_to_vnd;
    }

    /**
     * Convert amount from this currency to VND
     */
    public function convertToVnd($amount)
    {
        return $amount * $this->rate_to_vnd;
    }

    /**
     * Convert amount from another currency to this currency
     * @param float $amount Amount in source currency
     * @param Currency $fromCurrency Source currency
     * @return float Converted amount
     */
    public function convertFrom($amount, Currency $fromCurrency)
    {
        // If same currency, return as is
        if ($this->id === $fromCurrency->id) {
            return $amount;
        }

        // If source is VND, use convertFromVnd
        if ($fromCurrency->code === 'VND' || $fromCurrency->rate_to_vnd == 1) {
            return $this->convertFromVnd($amount);
        }

        // If target is VND, convert to VND first
        if ($this->code === 'VND' || $this->rate_to_vnd == 1) {
            return $fromCurrency->convertToVnd($amount);
        }

        // Convert: fromCurrency -> VND -> this currency
        $amountInVnd = $fromCurrency->convertToVnd($amount);
        return $this->convertFromVnd($amountInVnd);
    }

    /**
     * Get conversion rate from another currency to this currency
     * @param Currency $fromCurrency Source currency
     * @return float Conversion rate
     */
    public function getRateFrom(Currency $fromCurrency): float
    {
        // If same currency, return 1
        if ($this->id === $fromCurrency->id) {
            return 1.0;
        }

        // If source is VND
        if ($fromCurrency->code === 'VND' || floatval($fromCurrency->rate_to_vnd) == 1) {
            return floatval(1 / floatval($this->rate_to_vnd));
        }

        // If target is VND
        if ($this->code === 'VND' || floatval($this->rate_to_vnd) == 1) {
            return floatval($fromCurrency->rate_to_vnd);
        }

        // Rate = (fromCurrency.rate_to_vnd) / (this.rate_to_vnd)
        return floatval($fromCurrency->rate_to_vnd) / floatval($this->rate_to_vnd);
    }

    /**
     * Format amount with currency symbol
     */
    public function format($amount, $decimals = null)
    {
        $decimals = $decimals !== null ? $decimals : $this->decimal_places;
        
        // VND luôn dùng dấu chấm (.) làm phân cách hàng nghìn
        if ($this->code === 'VND' || floatval($this->rate_to_vnd) == 1) {
            $separator = '.';
            $decimalPoint = ',';
        } else {
            $separator = $this->thousand_separator === ',' ? ',' : '.';
            $decimalPoint = $this->thousand_separator === ',' ? '.' : ',';
        }
        
        $formatted = number_format($amount, $decimals, $decimalPoint, $separator);
        
        // Sử dụng symbol từ database
        $symbolLeft = $this->symbol_left ?? '';
        $symbolRight = $this->symbol_right ?? '';
        
        return $symbolLeft . $formatted . $symbolRight;
    }
}
