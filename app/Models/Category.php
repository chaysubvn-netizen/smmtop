<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Category extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'platform_id',
        'name',
        'api_category_name',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /** Sắp xếp: order=0 (mới thêm) lên trước theo created_at DESC, order>0 theo order ASC */
    public function scopeOrderedByDisplayOrder($query)
    {
        return $query
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC');
    }

    /** Quan hệ: nền tảng */
    public function platform()
    {
        return $this->belongsTo(Platform::class);
    }

    /**
     * Get all services for this category
     */
    public function services()
    {
        return $this->hasMany(Service::class)->orderBy('name');
    }

    /**
     * Get active services for this category
     */
    public function activeServices()
    {
        return $this->hasMany(Service::class)->where('is_active', true)->orderBy('name');
    }
}
