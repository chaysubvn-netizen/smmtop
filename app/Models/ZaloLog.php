<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class ZaloLog extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'type',
        'message',
        'variables',
        'status',
        'response',
        'error_message',
    ];

    protected $casts = [
        'variables' => 'array',
        'status' => 'boolean',
        'response' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get type label in Vietnamese
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'login' => 'Đăng nhập',
            'register' => 'Đăng ký',
            'deposit' => 'Nạp tiền',
            'order_api' => 'Đơn hàng API',
            'refund' => 'Hoàn tiền',
            'refill' => 'Bảo hành',
            'affiliate_withdraw' => 'Rút hoa hồng',
            'ticket_new' => 'Ticket mới',
            'ticket_user_reply' => 'User trả lời ticket',
            default => $this->type,
        };
    }

    /**
     * Get status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        return $this->status ? 'bg-light-success' : 'bg-light-danger';
    }

    /**
     * Get status text
     */
    public function getStatusTextAttribute(): string
    {
        return $this->status ? 'Thành công' : 'Thất bại';
    }
}
