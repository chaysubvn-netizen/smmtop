<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Order extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'service_id',
        'provider_id',
        'service_name', // Backup tên dịch vụ
        'service_api_id', // Backup service ID từ API
        'order_id',
        'api_order_id',
        'link',
        'comments',
        'status',
        'cancel_note', // Lý do hủy đơn từ API
        'charge',
        'base_rate', // Giá gốc của dịch vụ tại thời điểm tạo đơn (để tính lợi nhuận chính xác)
        'quantity',
        'start_count',
        'remains',
        'api_data',
        'api_response',
        'completed_at',
        'started_at',
        'scheduled_time',
        'is_scheduled',
        'is_dripfeed',
        'dripfeed_runs',
        'dripfeed_interval',
        'dripfeed_current_run',
        'dripfeed_next_run',
        'is_repeat',
        'repeat_count',
        'repeat_interval',
        'repeat_current_count',
        'repeat_parent_order_id',
    ];

    protected $hidden = [
        'api_data',
        'api_response',
    ];

    protected $casts = [
        'charge' => 'decimal:2',
        'base_rate' => 'decimal:2',
        'quantity' => 'integer',
        'start_count' => 'integer',
        'remains' => 'integer',
        'api_data' => 'array',
        'api_response' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'completed_at' => 'datetime',
        'started_at' => 'datetime',
        'scheduled_time' => 'datetime',
        'is_scheduled' => 'boolean',
        'is_dripfeed' => 'boolean',
        'dripfeed_runs' => 'integer',
        'dripfeed_interval' => 'integer',
        'dripfeed_current_run' => 'integer',
        'dripfeed_next_run' => 'datetime',
        'is_repeat' => 'boolean',
        'repeat_count' => 'integer',
        'repeat_interval' => 'integer',
        'repeat_current_count' => 'integer',
        'repeat_parent_order_id' => 'integer',
    ];

    /**
     * Get the user that owns the order
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the service that owns the order
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the provider that owns the order
     */
    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Get refills for this order
     */
    public function refills()
    {
        return $this->hasMany(Refill::class);
    }

    /**
     * Boot method to auto-backup service info when loading order
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-backup service info when loading order if not already backed up
        static::retrieved(function ($order) {
            // Only backup if service_id exists but backup fields are null
            if ($order->service_id && (!$order->service_name || !$order->service_api_id)) {
                // Try to load service relationship
                if ($order->relationLoaded('service') && $order->service) {
                    // Service exists, backup the info
                    $order->service_name = $order->service->name;
                    $order->service_api_id = $order->service->service_id;
                    $order->saveQuietly(); // Save without triggering events
                }
            }
        });

        static::updating(function ($order) {
            $runningStatuses = ['Processing', 'In progress'];
            if ($order->isDirty('status') && in_array($order->status, $runningStatuses, true) && !$order->started_at) {
                $order->started_at = now();
            }
            if ($order->isDirty('status') && in_array($order->status, ['Completed', 'Partial'], true) && !$order->started_at) {
                $order->started_at = $order->created_at ?: now();
            }
        });
    }

    /**
     * Get service name - use backup if service is deleted
     */
    public function getServiceNameDisplayAttribute()
    {
        if ($this->service) {
            return $this->service->name;
        }
        return $this->attributes['service_name'] ?? '-';
    }

    /**
     * Get service ID (database ID) - use backup if service is deleted
     */
    public function getServiceIdDisplayAttribute()
    {
        if ($this->service) {
            return $this->service->id;
        }
        // Return service_api_id as fallback (this is the API service ID)
        return $this->attributes['service_api_id'] ?? '-';
    }

    /**
     * Get service API ID - use backup if service is deleted
     */
    public function getServiceApiIdDisplayAttribute()
    {
        if ($this->service) {
            return $this->service->service_id;
        }
        return $this->attributes['service_api_id'] ?? null;
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayNameAttribute()
    {
        $statusMap = [
            'Pending' => 'Đang chờ',
            'Processing' => 'Đang xử lý',
            'In progress' => 'Đang chạy',
            'Completed' => 'Hoàn thành',
            'Partial' => 'Một phần',
            'Canceled' => 'Đã hủy',
        ];

        if ($this->is_scheduled && $this->status === 'Pending') {
            return 'Đặt lịch';
        }

        return $statusMap[$this->status] ?? $this->status;
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColorAttribute()
    {
        $colorMap = [
            'Pending' => 'warning',
            'Processing' => 'info',
            'In progress' => 'primary',
            'Completed' => 'success',
            'Partial' => 'warning',
            'Canceled' => 'danger',
        ];

        if ($this->is_scheduled && $this->status === 'Pending') {
            return 'info';
        }

        return $colorMap[$this->status] ?? 'secondary';
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        if ($status && $status !== 'all') {
            if ($status === 'Scheduled') {
                return $query->where('is_scheduled', true)->where('status', 'Pending');
            }
            return $query->where('status', $status);
        }
        return $query;
    }

    /**
     * Scope to filter by date range
     */
    public function scopeByDateRange($query, $startDate = null, $endDate = null)
    {
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }
        return $query;
    }

    /**
     * Generate unique website order code (7 digits)
     */
    public static function generateOrderCode()
    {
        do {
            // Generate 7-digit random number
            $code = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        } while (static::where('order_id', $code)->exists());

        return $code;
    }

    /**
     * Get completion time in seconds (completed_at - created_at)
     * @return int|null
     */
    public function getCompletionTimeAttribute()
    {
        if (!$this->completed_at || !$this->created_at) {
            return null;
        }

        return $this->completed_at->diffInSeconds($this->created_at);
    }

    /**
     * Format completion time to human readable format
     * @return string
     */
    public function getFormattedCompletionTimeAttribute()
    {
        $seconds = $this->completion_time;

        if ($seconds === null) {
            return '-';
        }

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
}
