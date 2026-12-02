<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class ProductItem extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'product_id',
        'username',
        'password',
        'two_factor',
        'is_sold',
        'live_status',
        'last_checked_at',
        'sold_at',
        'sold_to_user_id',
    ];

    protected $casts = [
        'is_sold' => 'boolean',
        'sold_at' => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    /**
     * Get the product that owns this item
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who bought this item
     */
    public function soldToUser()
    {
        return $this->belongsTo(User::class, 'sold_to_user_id');
    }

    /**
     * Check if item is duplicate (same username, password, two_factor for same product)
     */
    public static function isDuplicate($productId, $username, $password, $twoFactor = null)
    {
        $query = static::where('product_id', $productId)
            ->where('username', $username)
            ->where('password', $password);

        if ($twoFactor !== null) {
            $query->where('two_factor', $twoFactor);
        } else {
            $query->whereNull('two_factor');
        }

        return $query->exists();
    }
}
