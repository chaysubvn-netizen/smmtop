<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Cashflow extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'reference_id',
        'reference_type',
    ];

    protected $casts = [
        'amount' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
    ];

    const TYPE_INITIAL = 'initial';
    const TYPE_DEPOSIT = 'deposit';
    const TYPE_REFUND = 'refund';
    const TYPE_ORDER = 'order';
    const TYPE_PRODUCT_ORDER = 'product_order';
    const TYPE_PRODUCT_REFUND = 'product_refund';
    const TYPE_BIRTHDAY_GIFT = 'birthday_gift';
    const TYPE_MANUAL = 'manual';

    /**
     * Relationship with user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get type text
     */
    public function getTypeTextAttribute()
    {
        return match ($this->type) {
            self::TYPE_INITIAL => 'Tạo tài khoản',
            self::TYPE_DEPOSIT => 'Nạp tiền',
            self::TYPE_REFUND => 'Hoàn tiền đơn hàng',
            self::TYPE_ORDER => 'Đặt hàng',
            self::TYPE_PRODUCT_ORDER => 'Mua sản phẩm',
            self::TYPE_PRODUCT_REFUND => 'Hoàn tiền sản phẩm',
            self::TYPE_BIRTHDAY_GIFT => 'Quà sinh nhật',
            self::TYPE_MANUAL => 'Điều chỉnh thủ công',
            default => 'Không xác định',
        };
    }

    /**
     * Get type badge color
     */
    public function getTypeBadgeAttribute()
    {
        return match ($this->type) {
            self::TYPE_INITIAL => 'bg-info',
            self::TYPE_DEPOSIT => 'bg-success',
            self::TYPE_REFUND => 'bg-warning',
            self::TYPE_ORDER => 'bg-danger',
            self::TYPE_PRODUCT_ORDER => 'bg-danger',
            self::TYPE_PRODUCT_REFUND => 'bg-warning',
            self::TYPE_BIRTHDAY_GIFT => 'bg-primary',
            self::TYPE_MANUAL => 'bg-purple',
            default => 'bg-secondary',
        };
    }

    /**
     * Get amount with sign
     */
    public function getFormattedAmountAttribute()
    {
        $sign = $this->amount >= 0 ? '+' : '';
        return $sign . number_format($this->amount, 0, ',', '.') . '₫';
    }

    /**
     * Create a cashflow record
     * 
     * @param \App\Models\User $user User model
     * @param string $type Transaction type
     * @param int $amount Transaction amount (can be negative)
     * @param string|null $description Description
     * @param int|null $referenceId Reference ID
     * @param string|null $referenceType Reference type
     * @param int|null $balanceBefore Balance before transaction (if null, will use user->balance)
     */
    public static function createRecord($user, $type, $amount, $description = null, $referenceId = null, $referenceType = null, $balanceBefore = null)
    {
        // If balance_before is not provided, use user's current balance
        // But refresh user first to get latest balance from database
        if ($balanceBefore === null) {
            $user->refresh();
            $balanceBefore = $user->balance;
        }

        $balanceAfter = $balanceBefore + $amount;

        return self::create([
            'site_id' => $user->site_id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'description' => $description,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
        ]);
    }
}
