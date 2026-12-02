<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Service extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'category_id',
        'provider_id',
        'service_id',
        'custom_id',
        'name',
        'icon',
        'api_service_name',
        'desc',
        'attributes',
        'type',
        'rate',
        'min',
        'max',
        'refill',
        'cancel',
        'dripfeed',
        'is_active',
        'average_completion_time',
    ];

    protected $casts = [
        'refill' => 'boolean',
        'cancel' => 'boolean',
        'dripfeed' => 'boolean',
        'is_active' => 'boolean',
        'rate' => 'integer',
        'min' => 'integer',
        'service_id' => 'integer',
        'average_completion_time' => 'integer',
    ];

    public function getDescAttribute($value)
    {
        return is_string($value) && $value !== ''
            ? \App\Helpers\HtmlSanitizer::sanitizeForDisplay($value)
            : $value;
    }

    /**
     * Normalize admin-defined service attributes for all client/admin views.
     */
    public function getAttributesArrayAttribute(): array
    {
        $raw = $this->attributes['attributes'] ?? null;
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (!is_array($raw)) {
            return [];
        }

        return collect($raw)->values()->map(function ($tag, $index) {
            if (!is_array($tag)) {
                return null;
            }

            $name = trim((string) ($tag['name'] ?? ''));
            if ($name === '') {
                return null;
            }

            $style = (string) ($tag['style'] ?? 'secondary');
            $style = in_array($style, ['primary', 'success', 'warning', 'danger', 'secondary', 'purple', 'pink', 'cyan', 'orange', 'custom'], true)
                ? $style
                : 'secondary';
            $styleType = (string) ($tag['styleType'] ?? $tag['style_type'] ?? 'solid');
            $styleType = in_array($styleType, ['solid', 'outline'], true) ? $styleType : 'solid';
            $iconType = (string) ($tag['iconType'] ?? $tag['icon_type'] ?? 'iconify');
            $iconType = in_array($iconType, ['iconify', 'image'], true) ? $iconType : 'iconify';
            $icon = trim((string) ($tag['icon'] ?? ''));
            $customColor = trim((string) ($tag['customColor'] ?? $tag['custom_color'] ?? ''));
            $customColor = ($style === 'custom' && preg_match('/^#[0-9a-f]{3,8}$/i', $customColor)) ? $customColor : null;

            return [
                'name' => $name,
                'icon' => $icon,
                'icon_type' => $iconType,
                'style' => $style,
                'style_type' => $styleType,
                'custom_color' => $customColor,
                'style_class' => 'service-card__tag--' . $style . ' service-card__tag--' . $styleType,
                'inline_style' => $customColor
                    ? 'background:' . ($styleType === 'solid' ? $customColor : '#fff') . '; border:1px ' . ($styleType === 'outline' ? 'dashed' : 'solid') . ' ' . $customColor . '; color:' . ($styleType === 'solid' ? '#fff' : $customColor) . ';'
                    : '',
                'index' => $index,
            ];
        })->filter()->values()->all();
    }

    /**
     * Get the category that owns the service
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the provider that owns the service
     */
    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Get the platform through category
     */
    public function getPlatformAttribute()
    {
        return $this->category->platform ?? null;
    }

    /**
     * Get level prices for this service
     */
    public function levelPrices()
    {
        return $this->hasMany(ServiceLevelPrice::class);
    }

    /**
     * Get price increase percent for a specific level, falling back to defaults if needed
     */
    public function getPriceIncreasePercent($level, $defaultLevelPrices = null)
    {
        // Try to get service-specific price increase
        $levelPrice = $this->levelPrices->where('level', $level)->first();
        if ($levelPrice) {
            return $levelPrice->price_increase_percent;
        }

        // Fallback to default level prices if provided
        if ($defaultLevelPrices && isset($defaultLevelPrices[$level])) {
            return $defaultLevelPrices[$level]->price_increase_percent;
        }

        // Otherwise check database for default
        return LevelPriceDefault::getPriceIncreasePercent($level);
    }

    /**
     * Get the final price for a specific level
     */
    public function getPriceByLevel($level, $defaultLevelPrices = null)
    {
        $increasePercent = $this->getPriceIncreasePercent($level, $defaultLevelPrices);
        return round($this->rate * (1 + ($increasePercent / 100)));
    }

    /**
     * Format average completion time to human readable format
     * @return string
     */
    public function getFormattedAverageCompletionTimeAttribute()
    {
        if (!$this->average_completion_time) {
            return '-';
        }

        $seconds = $this->average_completion_time;

        // Convert to hours, minutes, seconds
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . 'm';
        }
        if ($secs > 0 || empty($parts)) {
            $parts[] = $secs . 's';
        }

        return implode(' ', $parts);
    }

    /**
     * Update average completion time based on completed orders
     * Calculates average time from created_at to completed_at
     */
    public function updateAverageCompletionTime()
    {
        // Get all completed orders for this service that have completed_at
        // Use fresh query to ensure we get the latest data from database
        $completedOrders = Order::where('service_id', $this->id)
            ->where('status', 'Completed')
            ->whereNotNull('completed_at')
            ->whereNotNull('created_at')
            ->get();

        if ($completedOrders->isEmpty()) {
            $this->average_completion_time = null;
            $this->save();
            return;
        }

        // Calculate total completion time in seconds
        $totalSeconds = 0;
        $validOrders = 0;

        foreach ($completedOrders as $order) {
            // Ensure both are Carbon instances
            if (!$order->completed_at || !$order->created_at) {
                continue;
            }

            // Convert to Carbon if they're strings
            if (is_string($order->completed_at)) {
                $completedAt = \Carbon\Carbon::parse($order->completed_at);
            } else {
                $completedAt = $order->completed_at;
            }

            if (is_string($order->created_at)) {
                $createdAt = \Carbon\Carbon::parse($order->created_at);
            } else {
                $createdAt = $order->created_at;
            }

            // Ensure both are in the same timezone
            $completedAt = $completedAt->setTimezone(config('app.timezone'));
            $createdAt = $createdAt->setTimezone(config('app.timezone'));

            // Calculate completion time: completed_at - created_at
            // Use timestamp difference to ensure correct calculation
            $completionTime = $completedAt->timestamp - $createdAt->timestamp;

            // Only count reasonable completion times:
            // - Must be positive (completed_at > created_at)
            // - Must not be too large (max 30 days = 2592000 seconds)
            // - Must not be too small (min 1 second to avoid division issues)
            if ($completionTime > 0 && $completionTime <= 2592000) {
                $totalSeconds += $completionTime;
                $validOrders++;
            }
        }

        if ($validOrders === 0) {
            $this->average_completion_time = null;
            $this->save();
            return;
        }

        // Calculate average and round to nearest integer
        $averageSeconds = round($totalSeconds / $validOrders);

        // Ensure we have a valid value
        if ($averageSeconds > 0) {
            $this->average_completion_time = (int) $averageSeconds;
            $this->save();
        } else {
            $this->average_completion_time = null;
            $this->save();
        }
    }
}
