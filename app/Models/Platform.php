<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Platform extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'icon',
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

    /** Quan hệ: danh sách danh mục */
    public function categories()
    {
        return $this->hasMany(Category::class)->orderBy('order');
    }

    /**
     * Get active categories for this platform
     */
    public function activeCategories()
    {
        return $this->hasMany(Category::class)->where('is_active', true)->orderBy('order');
    }
}
