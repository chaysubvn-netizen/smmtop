<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceLevelPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'level',
        'price_increase_percent',
    ];

    protected $casts = [
        'price_increase_percent' => 'decimal:2',
    ];

    /**
     * Get the service that owns the level price
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get price increase percent for a service and level
     * Falls back to LevelPriceDefault if not found in service_level_prices
     */
    public static function getPriceIncreasePercent($serviceId, $level)
    {
        // Normalize level to lowercase for consistency
        $level = strtolower($level);
        
        // First, try to get from service_level_prices (service-specific price)
        $levelPrice = static::where('service_id', $serviceId)
            ->whereRaw('LOWER(level) = ?', [$level])
            ->first();
        
        if ($levelPrice) {
            return $levelPrice->price_increase_percent;
        }
        
        // If not found, fallback to LevelPriceDefault (default price for this level)
        return LevelPriceDefault::getPriceIncreasePercent($level);
    }

    /**
     * Calculate price with level increase
     */
    public static function calculatePriceWithLevel($basePrice, $serviceId, $level)
    {
        $increasePercent = static::getPriceIncreasePercent($serviceId, $level);
        if ($increasePercent > 0) {
            return $basePrice * (1 + ($increasePercent / 100));
        }
        return $basePrice;
    }
}
