<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AffiliateCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'referred_user_id',
        'deposit_id',
        'amount',
        'type',
        'note',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    /**
     * User who earned the commission
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * User who was referred
     */
    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    /**
     * Deposit that generated the commission
     */
    public function deposit()
    {
        return $this->belongsTo(Deposit::class);
    }
}
