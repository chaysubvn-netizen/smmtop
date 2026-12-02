<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Traits\HasSiteScope;

class ProductCategory extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'slug',
        'description',
        'icon',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });

        static::updating(function ($category) {
            if ($category->isDirty('name') && empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    /** Sắp xếp: order=0 (mới thêm) lên trước theo created_at DESC, order>0 theo order ASC */
    public function scopeOrderedByDisplayOrder($query)
    {
        return $query
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC');
    }

    /** Sắp xếp danh mục: order ASC, name ASC (dùng cho dropdown) */
    public function scopeOrderedForSelect($query)
    {
        return $query->orderBy('order')->orderBy('name');
    }

    /** Quan hệ: sản phẩm */
    public function products()
    {
        return $this->hasMany(Product::class)->orderBy('order')->orderBy('created_at', 'desc');
    }

    /**
     * Get active products for this category
     */
    public function activeProducts()
    {
        return $this->hasMany(Product::class)->where('is_active', true)->orderBy('order')->orderBy('created_at', 'desc');
    }
}
