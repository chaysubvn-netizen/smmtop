<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasSiteScope;

class ActivityLog extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'user_id',
        'activity_type',
        'action',
        'description',
        'ip_address',
        'user_agent',
        'url',
        'device',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship với User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get activity type label in Vietnamese
     */
    public function getActivityTypeLabelAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'Đăng nhập',
            'logout' => 'Đăng xuất',
            'register' => 'Đăng ký tài khoản',
            'update_info' => 'Cập nhật thông tin',
            'change_password' => 'Đổi mật khẩu',
            'enable_2fa' => 'Bật xác thực 2 yếu tố',
            'disable_2fa' => 'Tắt xác thực 2 yếu tố',
            'generate_2fa' => 'Tạo mã QR 2FA',
            'admin_access' => 'Truy cập Admin Panel',
            default => $this->activity_type,
        };
    }

    /**
     * Get activity icon
     */
    public function getActivityIconAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'ti ti-login',
            'logout' => 'ti ti-logout',
            'register' => 'ti ti-user-plus',
            'update_info' => 'ti ti-edit',
            'change_password' => 'ti ti-lock',
            'enable_2fa' => 'ti ti-shield-check',
            'disable_2fa' => 'ti ti-shield-off',
            'generate_2fa' => 'ti ti-qrcode',
            'admin_access' => 'ti ti-shield',
            default => 'ti ti-activity',
        };
    }

    /**
     * Get activity color
     */
    public function getActivityColorAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'success',
            'logout' => 'secondary',
            'register' => 'primary',
            'update_info' => 'info',
            'change_password' => 'warning',
            'enable_2fa' => 'success',
            'disable_2fa' => 'danger',
            'generate_2fa' => 'primary',
            'admin_access' => 'primary',
            default => 'secondary',
        };
    }

    /**
     * Get device icon
     */
    public function getDeviceIconAttribute(): string
    {
        return match (strtolower($this->device ?? 'unknown')) {
            'mobile' => 'ti ti-device-mobile',
            'tablet' => 'ti ti-device-tablet',
            'desktop' => 'ti ti-device-desktop',
            default => 'ti ti-device-unknown',
        };
    }

    /**
     * Get device label in Vietnamese
     */
    public function getDeviceLabelAttribute(): string
    {
        return match (strtolower($this->device ?? 'unknown')) {
            'mobile' => 'Điện thoại',
            'tablet' => 'Máy tính bảng',
            'desktop' => 'Máy tính',
            default => 'Không xác định',
        };
    }
}
