<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

use App\Traits\HasSiteScope;

class ChildPanel extends Model
{
    use HasFactory, HasSiteScope;

    protected $appends = [];

    protected $fillable = [
        'site_id',
        'user_id',
        'created_site_id',
        'domain',
        'admin_username',
        'admin_password',
        'admin_email',
        'admin_phone',
        'status',
        'cloudflare_status',
        'expires_at',
        'monthly_price',
        'nameserver1',
        'nameserver2',
        'notes',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'monthly_price' => 'integer',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_ACTIVE = 'active';
    const STATUS_EXPIRED = 'expired';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the user that owns the child panel
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the site record created for this child panel
     */
    public function createdSite()
    {
        return $this->belongsTo(Site::class, 'created_site_id');
    }

    /**
     * Get the site that spawned (purchased) this child panel — the direct parent context
     */
    public function parentSite()
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    /**
     * Domain of the site this panel was purchased from
     */
    public function getParentDomainAttribute(): string
    {
        $site = $this->relationLoaded('parentSite') ? $this->parentSite : Site::find($this->site_id);
        return $site?->domain ?? 'N/A';
    }

    /**
     * Compute hierarchy level:
     *   Level 1 = created directly from main site
     *   Level 2 = created from a Level-1 site
     *   Level N = …
     */
    public function getHierarchyLevelAttribute(): int
    {
        $site = $this->relationLoaded('parentSite') ? $this->parentSite : Site::find($this->site_id);
        if (!$site || $site->main_site) return 1;

        $level = 2;
        $current = $site;
        for ($i = 0; $i < 8; $i++) {
            if (!$current->parent_site_id) break;
            $parent = Site::find($current->parent_site_id);
            if (!$parent) break;
            if ($parent->main_site) break;
            $level++;
            $current = $parent;
        }
        return $level;
    }

    public function getHierarchyLabelAttribute(): string
    {
        return match ($this->hierarchy_level) {
            1 => 'Web Con (Cấp 1)',
            2 => 'Web Cháu (Cấp 2)',
            3 => 'Web Chắt (Cấp 3)',
            default => 'Cấp ' . $this->hierarchy_level,
        };
    }

    public function getHierarchyColorAttribute(): string
    {
        return match ($this->hierarchy_level) {
            1 => 'primary',
            2 => 'success',
            3 => 'warning',
            default => 'secondary',
        };
    }

    public function getHierarchyIconAttribute(): string
    {
        return match ($this->hierarchy_level) {
            1 => 'ti-building-store',
            2 => 'ti-building',
            3 => 'ti-building-warehouse',
            default => 'ti-building-community',
        };
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayNameAttribute()
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Đang chờ',
            self::STATUS_ACTIVE => 'Đang hoạt động',
            self::STATUS_EXPIRED => 'Hết hạn',
            self::STATUS_CANCELLED => 'Đã hủy',
            default => $this->status,
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColorAttribute()
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_ACTIVE => 'success',
            self::STATUS_EXPIRED => 'danger',
            self::STATUS_CANCELLED => 'secondary',
            default => 'secondary',
        };
    }

    /**
     * Check if panel is expired
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if panel is active
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE && !$this->isExpired();
    }

    /**
     * Get days remaining until expiration
     */
    public function getDaysRemainingAttribute()
    {
        if (!$this->expires_at) {
            return null;
        }

        $now = Carbon::now()->startOfDay();
        $expiresAt = Carbon::parse($this->expires_at)->startOfDay();

        // If already past, return 0
        if ($expiresAt->isPast()) {
            return 0;
        }

        // Calculate days remaining
        // diffInDays returns absolute difference in days
        // Since we already check isPast, expiresAt is definitely in the future
        $days = $now->diffInDays($expiresAt, false);

        // If negative (shouldn't happen after isPast check, but safety check), return 0
        if ($days < 0) {
            return 0;
        }

        return $days;
    }
}
