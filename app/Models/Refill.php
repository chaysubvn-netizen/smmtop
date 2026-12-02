<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Refill extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'order_id',
        'refill_id',
        'status',
        'api_response',
    ];

    protected $casts = [
        'api_response' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the refill
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order that owns the refill
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Status constants
    const STATUS_PENDING = 'Pending';
    const STATUS_IN_PROGRESS = 'In progress';
    const STATUS_COMPLETED = 'Completed';
    const STATUS_REJECTED = 'Rejected';

    /**
     * Get all valid statuses
     */
    public static function getValidStatuses()
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_REJECTED,
        ];
    }

    /**
     * Check if status is final (cannot be changed)
     */
    public function isFinalStatus()
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_REJECTED]);
    }

    /**
     * Check if status needs to be checked by cron
     */
    public function needsStatusCheck()
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_PROGRESS]);
    }

    /**
     * Normalize status from API response
     */
    public static function normalizeStatus($status)
    {
        if (empty($status)) {
            return self::STATUS_PENDING;
        }

        $status = trim($status);

        // Normalize common variations
        $normalizedMap = [
            'pending' => self::STATUS_PENDING,
            'Pending' => self::STATUS_PENDING,
            'PENDING' => self::STATUS_PENDING,
            'in_progress' => self::STATUS_IN_PROGRESS,
            'In progress' => self::STATUS_IN_PROGRESS,
            'In Progress' => self::STATUS_IN_PROGRESS,
            'IN_PROGRESS' => self::STATUS_IN_PROGRESS,
            'processing' => self::STATUS_IN_PROGRESS,
            'Processing' => self::STATUS_IN_PROGRESS,
            'completed' => self::STATUS_COMPLETED,
            'Completed' => self::STATUS_COMPLETED,
            'COMPLETED' => self::STATUS_COMPLETED,
            'success' => self::STATUS_COMPLETED,
            'Success' => self::STATUS_COMPLETED,
            'SUCCESS' => self::STATUS_COMPLETED,
            'rejected' => self::STATUS_REJECTED,
            'Rejected' => self::STATUS_REJECTED,
            'REJECTED' => self::STATUS_REJECTED,
            'cancelled' => self::STATUS_REJECTED,
            'Cancelled' => self::STATUS_REJECTED,
            'canceled' => self::STATUS_REJECTED,
            'Canceled' => self::STATUS_REJECTED,
            'failed' => self::STATUS_REJECTED,
            'Failed' => self::STATUS_REJECTED,
            'partial' => self::STATUS_COMPLETED, // Refill partial is usually considered done
            'Partial' => self::STATUS_COMPLETED,
        ];

        return $normalizedMap[$status] ?? self::STATUS_PENDING;
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayNameAttribute()
    {
        $statusMap = [
            self::STATUS_PENDING => 'Đang chờ',
            self::STATUS_IN_PROGRESS => 'Đang xử lý',
            self::STATUS_COMPLETED => 'Hoàn thành',
            self::STATUS_REJECTED => 'Từ chối',
        ];

        return $statusMap[$this->status] ?? $this->status;
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColorAttribute()
    {
        $colorMap = [
            self::STATUS_PENDING => 'warning',
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REJECTED => 'danger',
        ];

        return $colorMap[$this->status] ?? 'secondary';
    }

    /**
     * Get status badge class for Bootstrap
     */
    public function getStatusBadgeClassAttribute()
    {
        $classMap = [
            self::STATUS_PENDING => 'bg-light-warning text-warning',
            self::STATUS_IN_PROGRESS => 'bg-light-info text-info',
            self::STATUS_COMPLETED => 'bg-light-success text-success',
            self::STATUS_REJECTED => 'bg-light-danger text-danger',
        ];

        return $classMap[$this->status] ?? 'bg-light-secondary text-secondary';
    }

    /**
     * Get status text for display
     */
    public function getStatusTextAttribute()
    {
        return $this->status_display_name;
    }
}
