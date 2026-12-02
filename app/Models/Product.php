<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Traits\HasSiteScope;

class Product extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'product_category_id',
        'name',
        'slug',
        'description',
        'content',
        'image',
        'price',
        'sale_price',
        'stock',
        'sku',
        'attributes',
        'is_active',
        'is_featured',
        'order',
        'views',
        'sales_count',
        'delivery_type',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'stock' => 'integer',
        'attributes' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'order' => 'integer',
        'views' => 'integer',
        'sales_count' => 'integer',
    ];

    /** Sắp xếp: order=0 (mới thêm) lên trước theo created_at DESC, order>0 theo order ASC */
    public function scopeOrderedByDisplayOrder($query)
    {
        return $query
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC');
    }

    /** Boot the model. */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            $siteId = $product->site_id ?? \App\Models\Site::getCurrentSite()?->id;
            if (empty($product->slug)) {
                $baseSlug = Str::slug($product->name);
                if (empty($baseSlug)) {
                    $baseSlug = 'product-' . time();
                }
                $slug = $baseSlug;
                $counter = 1;
                $query = static::withoutGlobalScopes();
                if ($siteId) {
                    $query->where('site_id', $siteId);
                }
                while ((clone $query)->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $product->slug = $slug;
            }
        });

        static::updating(function ($product) {
            $siteId = $product->site_id ?? \App\Models\Site::getCurrentSite()?->id;
            if ($product->isDirty('name') && empty($product->slug)) {
                $baseSlug = Str::slug($product->name);
                if (empty($baseSlug)) {
                    $baseSlug = 'product-' . $product->id;
                }
                $slug = $baseSlug;
                $counter = 1;
                $query = static::withoutGlobalScopes()->where('id', '!=', $product->id);
                if ($siteId) {
                    $query->where('site_id', $siteId);
                }
                while ((clone $query)->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $product->slug = $slug;
            }
        });
    }

    /**
     * Get the category that owns the product
     */
    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * Get all items for this product
     */
    public function items()
    {
        return $this->hasMany(ProductItem::class);
    }

    /**
     * Get available (not sold) items for this product
     */
    public function availableItems()
    {
        return $this->hasMany(ProductItem::class)->where('is_sold', false);
    }

    /**
     * Get sold items for this product
     */
    public function soldItems()
    {
        return $this->hasMany(ProductItem::class)->where('is_sold', true);
    }

    /**
     * Get the final price (sale_price if available, otherwise price)
     */
    public function getFinalPriceAttribute()
    {
        return $this->sale_price ?? $this->price;
    }

    /**
     * Check if product is on sale
     */
    public function getIsOnSaleAttribute()
    {
        return $this->sale_price !== null && $this->sale_price < $this->price;
    }

    /**
     * Check if product is in stock
     */
    public function getIsInStockAttribute()
    {
        // Stock is now calculated from items count
        $availableCount = $this->availableItems()->count();
        return $availableCount > 0;
    }

    /**
     * Get available stock count (from items)
     */
    public function getAvailableStockAttribute()
    {
        return $this->availableItems()->count();
    }

    /**
     * Get total items count
     */
    public function getTotalItemsCountAttribute()
    {
        return $this->items()->count();
    }

    /**
     * Get sold items count
     */
    public function getSoldItemsCountAttribute()
    {
        return $this->soldItems()->count();
    }
}
