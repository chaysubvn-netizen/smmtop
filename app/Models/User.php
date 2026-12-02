<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

use App\Traits\HasSiteScope;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasSiteScope;

    protected static function booted(): void
    {
        static::saving(function (self $user) {
            if ($user->isDirty('role') && $user->role === 'admin') {
                if (app()->runningInConsole() || request()->is('install*')) {
                    return;
                }
                $actor = \Illuminate\Support\Facades\Auth::user();
                $site = Site::getCurrentSite();
                if (
                    !$actor ||
                    $actor->role !== 'admin' ||
                    !$site ||
                    (int) $actor->site_id !== (int) $site->id ||
                    ($user->site_id && (int) $user->site_id !== (int) $site->id)
                ) {
                    $user->role = $user->exists ? ($user->getOriginal('role') ?: 'user') : 'user';
                }
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'site_id',
        'name',
        'username',
        'email',
        'avatar',
        'phone',
        'birthday',
        'zalo_id',
        'telegram_chat_id',
        'telegram_username',
        'telegram_link_token',
        'telegram_link_expires_at',
        'password',
        'role',
        'level',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_method',
        'balance',
        'total_deposit',
        'is_banned',
        'referral_code',
        'api_key',
        'api_whitelist',
        'referred_by_id',
        'affiliate_balance',
        'total_affiliate_earned',
        'total_affiliate_withdrawn',
        'affiliate_clicks',
        'terms_accepted_at',
        'payment_pin',
        'telegram_link_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'payment_pin',
        'two_factor_secret',
        'telegram_link_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'birthday' => 'date',
            'password' => 'hashed',
            'payment_pin' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'telegram_link_expires_at' => 'datetime',
            'balance' => 'integer',
            'total_deposit' => 'integer',
            'is_banned' => 'boolean',
            'affiliate_balance' => 'integer',
            'total_affiliate_earned' => 'integer',
            'total_affiliate_withdrawn' => 'integer',
            'affiliate_clicks' => 'integer',
        ];
    }

    /**
     * Get registration source (Web, Google, Zalo)
     */
    public function getRegistrationSourceAttribute()
    {
        // Kiểm tra Zalo: có zalo_id hoặc email có pattern @zalo.local
        if ($this->zalo_id || (str_contains($this->email ?? '', '@zalo.local'))) {
            return 'zalo';
        }

        // Kiểm tra Google: 
        // - Username có pattern: phần trước dấu gạch dưới + dấu gạch dưới + 4-5 ký tự random (ví dụ: huynhphamnhathuy12_nmEu, minhhoan299_L3pW)
        // - Email không phải @zalo.local
        // - Không có zalo_id
        $username = $this->username ?? '';
        $email = $this->email ?? '';

        if (
            !$this->zalo_id &&
            !str_contains($email, '@zalo.local') &&
            preg_match('/^[^_]+_[a-zA-Z0-9]{4,5}$/', $username)
        ) {
            // Username có dạng: text_xxxx hoặc text_xxxxx (có một dấu gạch dưới và 4-5 ký tự chữ/số ở cuối)
            // Pattern này đặc trưng cho Google users
            return 'google';
        }

        // Web là mặc định cho các user còn lại
        return 'web';
    }

    /**
     * Get registration source display name
     */
    public function getRegistrationSourceNameAttribute()
    {
        return match ($this->registration_source) {
            'zalo' => 'Zalo',
            'google' => 'Google',
            'web' => 'Web',
            default => 'Web'
        };
    }

    /**
     * Get the user level
     */
    public function userLevel()
    {
        return $this->belongsTo(UserLevel::class, 'level', 'name');
    }

    /**
     * Get the child panels owned by the user
     */
    public function childPanels()
    {
        return $this->hasMany(ChildPanel::class);
    }

    /**
     * Get the primary child panel owned by the user
     */
    public function childPanel()
    {
        return $this->hasOne(ChildPanel::class);
    }

    public function passkeys()
    {
        return $this->hasMany(Passkey::class);
    }

    /**
     * Update user level based on total deposit
     */
    public function updateLevel()
    {
        $level = UserLevel::getLevelByDeposit($this->total_deposit);
        if ($level && $this->level !== $level->name) {
            $this->level = $level->name;
            $this->save();
        }
    }

    /**
     * Get display name of user level
     */
    public function getLevelDisplayNameAttribute()
    {
        $level = UserLevel::getByName($this->level);
        return $level ? $level->display_name : 'Bronze';
    }

    /**
     * Relationship với ActivityLog
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class)->orderBy('created_at', 'desc');
    }

    /**
     * User who referred this user
     */
    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    /**
     * Users referred by this user
     */
    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by_id');
    }

    /**
     * Affiliate commissions earned
     */
    public function affiliateCommissions()
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    /**
     * Affiliate withdrawals
     */
    public function affiliateWithdrawals()
    {
        return $this->hasMany(AffiliateWithdrawal::class);
    }

    /**
     * Generate unique referral code
     */
    public function generateReferralCode()
    {
        if (!$this->referral_code) {
            do {
                $code = 'aff_' . strtolower(Str::random(12));
            } while (User::where('referral_code', $code)->exists());

            $this->referral_code = $code;
            $this->save();
        }
        return $this->referral_code;
    }

    /**
     * Determine if the user has verified their email address.
     */
    public function hasVerifiedEmail()
    {
        return !is_null($this->email_verified_at);
    }

    /**
     * Mark the given user's email as verified.
     */
    public function markEmailAsVerified()
    {
        return $this->forceFill([
            'email_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    /**
     * Check if user has accepted terms
     */
    public function hasAcceptedTerms()
    {
        return !is_null($this->terms_accepted_at);
    }

    /**
     * Terms acceptances
     */
    public function termsAcceptances()
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    /**
     * Check if user has set payment PIN
     */
    public function hasPaymentPin()
    {
        return !is_null($this->payment_pin);
    }

    /**
     * Verify payment PIN
     */
    public function verifyPaymentPin($pin)
    {
        if (!$this->hasPaymentPin()) {
            return false;
        }
        return \Hash::check($pin, $this->payment_pin);
    }

    /**
     * Set payment PIN
     */
    public function setPaymentPin($pin)
    {
        $this->payment_pin = \Hash::make($pin);
        return $this->save();
    }
}
