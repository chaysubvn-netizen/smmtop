<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Traits\HasSiteScope;

class Ticket extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'ticket_number',
        'user_id',
        'name',
        'email',
        'phone',
        'title',
        'support_department_id',
        'support_issue_id',
        'support_service_id',
        'priority',
        'status',
        'content',
        'admin_id',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    // Constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    const STATUS_OPEN = 'open';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = 'TKT-' . strtoupper(Str::random(8));
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function department()
    {
        return $this->belongsTo(SupportDepartment::class, 'support_department_id');
    }

    public function issue()
    {
        return $this->belongsTo(SupportIssue::class, 'support_issue_id');
    }

    public function service()
    {
        return $this->belongsTo(SupportService::class, 'support_service_id');
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class)->orderBy('created_at', 'asc');
    }

    public function getPriorityBadgeColorAttribute()
    {
        return match ($this->priority) {
            'low' => 'info',
            'normal' => 'warning',
            'high' => 'danger',
            'urgent' => 'dark',
            default => 'secondary',
        };
    }

    public function getPriorityDisplayNameAttribute()
    {
        return match ($this->priority) {
            'low' => 'Thấp',
            'normal' => 'Bình thường',
            'high' => 'Cao',
            'urgent' => 'Khẩn cấp',
            default => $this->priority,
        };
    }

    public function getStatusBadgeColorAttribute()
    {
        return match ($this->status) {
            'open' => 'primary',
            'in_progress' => 'info',
            'resolved' => 'success',
            'closed' => 'secondary',
            default => 'secondary',
        };
    }

    public function getStatusDisplayNameAttribute()
    {
        return match ($this->status) {
            'open' => 'Mở',
            'in_progress' => 'Đang xử lý',
            'resolved' => 'Đã giải quyết',
            'closed' => 'Đã đóng',
            default => $this->status,
        };
    }
}
