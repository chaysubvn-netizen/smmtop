<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class ProductOrder extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'product_id',
        'product_item_id',
        'quantity',
        'total_price',
        'contact_info',
        'delivery_note',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'total_price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the order
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product for this order
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the product item for this order (if auto delivery)
     */
    public function productItem()
    {
        return $this->belongsTo(ProductItem::class);
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClassAttribute()
    {
        return match ($this->status) {
            'pending' => 'bg-light-warning text-warning',
            'completed' => 'bg-light-success text-success',
            'cancelled' => 'bg-light-danger text-danger',
            default => 'bg-light-secondary text-secondary',
        };
    }

    /**
     * Get status text in Vietnamese
     */
    public function getStatusTextAttribute()
    {
        return match ($this->status) {
            'pending' => 'Đang chờ',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
            default => 'Không xác định',
        };
    }
}
