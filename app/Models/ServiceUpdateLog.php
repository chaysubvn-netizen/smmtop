<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class ServiceUpdateLog extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'log_type',
        'provider_id',
        'category_id',
        'service_id',
        'product_category_id',
        'product_id',
        'action',
        'old_data',
        'new_data',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
    ];

    /**
     * Get the provider that owns the log
     */
    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Get the category that owns the log
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the service that owns the log
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the product category that owns the log
     */
    public function productCategory()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /**
     * Get the product that owns the log
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
