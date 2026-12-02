<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class LevelPriceDefault extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'level',
        'price_increase_percent',
        'is_active',
    ];

    protected $casts = [
        'price_increase_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get price increase percent for a level
     */
    public static function getPriceIncreasePercent($level)
    {
        // Normalize level to lowercase for consistency
        $level = strtolower($level);
        
        $default = static::whereRaw('LOWER(level) = ?', [$level])
            ->where('is_active', true)
            ->first();
        
        return $default ? $default->price_increase_percent : 0;
    }

    /**
     * Get all active level price defaults
     */
    public static function getActiveDefaults()
    {
        return static::where('is_active', true)->get()->keyBy('level');
    }
}
