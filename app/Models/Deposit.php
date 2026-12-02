<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Deposit extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'bank_id',
        'invoice_code',
        'invoice_content',
        'amount',
        'milestone_id',
        'bonus_percent',
        'bonus_amount',
        'received_amount',
        'status',
        'expires_at',
        'transaction_id',
        'transaction_data',
        'completed_at',
        'telco',
        'serial',
        'pin',
        'card_source_id',
        'trc20_wallet_id',
        'fee_percent',
    ];

    protected $casts = [
        'amount' => 'integer',
        'milestone_id' => 'integer',
        'bonus_percent' => 'decimal:2',
        'bonus_amount' => 'integer',
        'received_amount' => 'integer',
        'status' => 'integer',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
        'transaction_data' => 'array',
    ];

    const STATUS_PENDING = 0;
    const STATUS_COMPLETED = 1;
    const STATUS_CANCELLED = 2;

    /**
     * Relationship with user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship with bank
     */
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Relationship with CardSource (Binance Pay)
     */
    public function cardSource()
    {
        return $this->belongsTo(CardSource::class, 'card_source_id');
    }

    /**
     * Relationship with Trc20Wallet
     */
    public function trc20Wallet()
    {
        return $this->belongsTo(Trc20Wallet::class, 'trc20_wallet_id');
    }

    /**
     * Relationship with deposit milestone
     */
    public function milestone()
    {
        return $this->belongsTo(DepositMilestone::class, 'milestone_id');
    }

    /**
     * Check if deposit is expired
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if deposit is pending
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Get status text
     */
    public function getStatusTextAttribute()
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Chờ xử lý',
            self::STATUS_COMPLETED => 'Đã nạp',
            self::STATUS_CANCELLED => 'Hủy',
            default => 'Không xác định',
        };
    }

    /**
     * Display bonus percent for view: "+10%" or "+10.5%" (no trailing zeros)
     */
    public function getDisplayBonusPercentAttribute(): string
    {
        $percent = (float) $this->bonus_percent;
        $isWhole = ($percent == (int) $percent);
        if ($isWhole) {
            return number_format($percent, 0, ',', '.') . '%';
        }
        $formatted = number_format($percent, 2, '.', ',');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted . '%';
    }

    /**
     * Amount to display as "received" (received_amount if completed, else 0)
     */
    public function getDisplayReceivedAmountAttribute(): int
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return $this->received_amount > 0 ? $this->received_amount : $this->amount;
        }

        return 0;
    }

    /**
     * Formatted display received amount: "1.000.000đ"
     */
    public function getDisplayReceivedAmountFormattedAttribute(): string
    {
        return number_format($this->display_received_amount, 0, ',', '.') . 'đ';
    }

    /**
     * Formatted amount for view: "1.000.000đ"
     */
    public function getAmountFormattedAttribute(): string
    {
        return number_format($this->amount, 0, ',', '.') . 'đ';
    }

    /**
     * Formatted bonus amount for view: "+1.000đ" or empty when 0
     */
    public function getBonusAmountFormattedAttribute(): string
    {
        return $this->bonus_amount > 0 ? '+' . number_format($this->bonus_amount, 0, ',', '.') . 'đ' : '';
    }

    /**
     * Effective received amount: received_amount if set, else fall back to amount.
     * Used for display regardless of status.
     */
    public function getEffectiveReceivedAmountAttribute(): int
    {
        return $this->received_amount > 0 ? (int) $this->received_amount : (int) $this->amount;
    }
}
