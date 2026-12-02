<?php

namespace App\Models;

use App\Support\DomainResolver;
use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    protected $fillable = [
        'main_site',
        'parent_site_id',
        'mother_api_key',
        'admin_api_key',
        'domain',
        'is_active',
        'site_name',
        'site_description',
        'site_keywords',
        'site_author',
        'seo_title',
        'logo',
        'banner',
        'favicon',
        'og_title',
        'og_description',
        'og_image',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'admin_name',
        'admin_email',
        'admin_phone',
        'admin_facebook',
        'admin_zalo',
        'admin_telegram',
        'telegram_announcement_channel',
        'telegram_announcement_embed_url',
        'recaptcha_enabled',
        'recaptcha_site_key',
        'recaptcha_secret_key',
        'smtp_enabled',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
        'smtp_from_address',
        'smtp_from_name',
        'resend_enabled',
        'resend_api_key',
        'resend_webhook_secret',
        'google_login_enabled',
        'google_client_id',
        'google_client_secret',
        'zalo_login_enabled',
        'zalo_app_id',
        'zalo_secret_key',
        'custom_script_header',
        'custom_script_body',
        'custom_script_footer',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_enabled',
        'openai_enabled',
        'openai_api_key',
        'openai_model',
        'zalo_bot_token',
        'zalo_chat_id',
        'zalo_webhook_url',
        'zalo_webhook_secret_token',
        'zalo_enabled',
        'child_panel_enabled',
        'child_panel_monthly_price',
        'child_panel_nameserver1',
        'child_panel_nameserver2',
        'support_popup_enabled',
        'usd_exchange_rate',
        'alert_notification',
        'modal_notification',
        'alert_notification_enabled',
        'modal_notification_enabled',
        'max_login_attempts_ip',
        'max_login_attempts_account',
        'max_api_key_attempts_ip',
        'max_2fa_attempts_ip',
        'max_otp_attempts_ip',
        'max_deposit_attempts_ip',
        'max_password_reset_attempts_ip',
        'max_api_whitelist_attempts_ip',
        'max_admin_panel_attempts_ip',
        'max_register_accounts_per_ip',
        'cron_job_secret',
        'admin_single_ip',
        'admin_single_device',
        'client_single_device',
        'terms_of_service',
        'custom_auth_template',
        'maintenance_enabled',
        'max_maintenance_login_attempts_ip',
        'payment_pin_required',
        'email_verification_required',
        'landing_page_theme',
        'enable_landing_page',
        'landing_hero_badge',
        'landing_hero_title',
        'landing_hero_subtitle',
        'cloudflare_email',
        'cloudflare_global_key',
        'cloudflare_account_id',
        'cloudflare_token',
        'cloudflare_ip_host',
        'cpanel_host',
        'cpanel_user',
        'cpanel_pass',
        'master_login_token',
        'master_login_token_expires',
        'mobile_footer_enabled',
        'paypal_enabled',
        'paypal_client_id',
        'paypal_client_secret',
        'paypal_mode',
        'paypal_usd_vnd_rate',
        'paypal_min_usd',
        'cryptomus_enabled', 'cryptomus_merchant_id', 'cryptomus_api_key', 'cryptomus_usd_vnd_rate', 'cryptomus_min_usd',
    ];

    protected $hidden = [
        'mother_api_key',
        'admin_api_key',
        'recaptcha_secret_key',
        'smtp_password',
        'resend_api_key',
        'resend_webhook_secret',
        'google_client_secret',
        'zalo_secret_key',
        'telegram_bot_token',
        'telegram_chat_id',
        'openai_api_key',
        'zalo_bot_token',
        'zalo_chat_id',
        'zalo_webhook_secret_token',
        'cron_job_secret',
        'cloudflare_email',
        'cloudflare_global_key',
        'cloudflare_account_id',
        'cloudflare_token',
        'cloudflare_ip_host',
        'cpanel_host',
        'cpanel_user',
        'cpanel_pass',
        'master_login_token',
        'master_login_token_expires',
        'paypal_client_secret',
        'cryptomus_api_key',
    ];

    protected $casts = [
        'main_site' => 'boolean',
        'is_active' => 'boolean',
        'recaptcha_enabled' => 'boolean',
        'smtp_enabled' => 'boolean',
        'resend_enabled' => 'boolean',
        'google_login_enabled' => 'boolean',
        'zalo_login_enabled' => 'boolean',
        'telegram_enabled' => 'boolean',
        'openai_enabled' => 'boolean',
        'zalo_enabled' => 'boolean',
        'child_panel_enabled' => 'boolean',
        'support_popup_enabled' => 'boolean',
        'alert_notification_enabled' => 'boolean',
        'modal_notification_enabled' => 'boolean',
        'smtp_port' => 'integer',
        'child_panel_monthly_price' => 'integer',
        'usd_exchange_rate' => 'decimal:4',
        'max_login_attempts_ip' => 'integer',
        'max_login_attempts_account' => 'integer',
        'max_api_key_attempts_ip' => 'integer',
        'max_2fa_attempts_ip' => 'integer',
        'max_otp_attempts_ip' => 'integer',
        'max_deposit_attempts_ip' => 'integer',
        'max_password_reset_attempts_ip' => 'integer',
        'max_api_whitelist_attempts_ip' => 'integer',
        'max_admin_panel_attempts_ip' => 'integer',
        'max_register_accounts_per_ip' => 'integer',
        'admin_single_ip' => 'boolean',
        'admin_single_device' => 'boolean',
        'client_single_device' => 'boolean',
        'maintenance_enabled' => 'boolean',
        'max_maintenance_login_attempts_ip' => 'integer',
        'payment_pin_required' => 'boolean',
        'email_verification_required' => 'boolean',
        'enable_landing_page' => 'boolean',
        'mobile_footer_enabled' => 'boolean',
        'paypal_enabled' => 'boolean',
        'paypal_usd_vnd_rate' => 'integer',
        'paypal_min_usd' => 'decimal:2',
        'cryptomus_enabled' => 'boolean', 'cryptomus_usd_vnd_rate' => 'integer', 'cryptomus_min_usd' => 'decimal:2',
        'master_login_token_expires' => 'datetime',
    ];

    /**
     * Check if current site is a child site (không phải main site)
     */
    public function isChildSite()
    {
        return !$this->main_site;
    }

    /**
     * Check if current site is a grandchild site (có parent_site_id trỏ về một child site, không phải main)
     */
    public function isGrandchildSite()
    {
        if (!$this->parent_site_id)
            return false;
        $parent = self::find($this->parent_site_id);
        return $parent && !$parent->main_site;
    }

    /**
     * Lấy parent site (site cha trực tiếp)
     */
    public function parentSite()
    {
        return $this->belongsTo(self::class, 'parent_site_id');
    }

    /**
     * Lấy các child sites trực tiếp
     */
    public function childSites()
    {
        return $this->hasMany(self::class, 'parent_site_id');
    }

    /**
     * Lấy main site (leo lên đỉnh phân cấp)
     * main site → trả về chính nó
     * child site → trả về main site
     * grandchild site → leo qua child → lấy main site
     */
    public function getEffectiveMainSite()
    {
        if ($this->main_site)
            return $this;

        // Truy ngược lên tối đa 5 cấp để tránh vòng lặp vô hạn
        $current = $this;
        for ($i = 0; $i < 5; $i++) {
            if (!$current->parent_site_id)
                break;
            $parent = self::find($current->parent_site_id);
            if (!$parent)
                break;
            if ($parent->main_site)
                return $parent;
            $current = $parent;
        }

        // Fallback: lấy main site từ DB
        return self::getMainSite() ?? $this;
    }

    /**
     * Lấy cấu hình Cloudflare/cPanel hiệu quả (luôn từ main site)
     */
    public function getInfrastructureConfig()
    {
        $mainSite = $this->getEffectiveMainSite();
        return [
            'cloudflare_email' => $mainSite->cloudflare_email,
            'cloudflare_global_key' => $mainSite->cloudflare_global_key,
            'cloudflare_account_id' => $mainSite->cloudflare_account_id,
            'cloudflare_token' => $mainSite->cloudflare_token,
            'cloudflare_ip_host' => $mainSite->cloudflare_ip_host,
            'cpanel_host' => $mainSite->cpanel_host,
            'cpanel_user' => $mainSite->cpanel_user,
            'cpanel_pass' => $mainSite->cpanel_pass,
        ];
    }

    /**
     * Lấy API URL của site cha (để grandchild đẩy đơn lên child,
     * child đẩy đơn lên main)
     */
    public function getParentApiUrl()
    {
        if (!$this->parent_site_id)
            return null;
        $parent = self::find($this->parent_site_id);
        if (!$parent)
            return null;
        return 'https://' . $parent->domain . '/api/v2';
    }

    /**
     * Get site by current request domain (hỗ trợ multi-tenant: main site + child sites)
     */
    /**
     * Cache the current site to avoid redundant queries during a single request
     *
     * @var Site|null
     */
    protected static $cachedCurrentSite = null;

    /**
     * Get site by current request domain (hỗ trợ multi-tenant: main site + child sites)
     */
    public static function getCurrentSite()
    {
        if (static::$cachedCurrentSite !== null) {
            return static::$cachedCurrentSite;
        }

        try {
            // Lấy domain từ request hiện tại (ưu tiên HTTP_HOST vì cPanel Parked Domain)
            $host = $_SERVER['HTTP_HOST'] ?? request()->getHost();
            $currentDomain = DomainResolver::normalize($host);
            $siteDomain = DomainResolver::siteDomain($host);

            // Tìm site khớp domain (không lọc is_active để child site luôn được nhận diện)
            $site = self::where('domain', $siteDomain)->first();

            // Local dev: nếu không tìm được, fallback về MAIN_SITE
            if (!$site && config('app.env') === 'local') {
                $mainSiteDomain = DomainResolver::mainDomain();
                if ($mainSiteDomain && in_array($currentDomain, ['localhost', '127.0.0.1'])) {
                    $site = self::where('domain', $mainSiteDomain)->first();
                }
            }

            static::$cachedCurrentSite = $site;
            return $site;
        } catch (\Exception $e) {
            // Silently fail if DB is down to prevent 500 on boot/init
            return null;
        }
    }

    /**
     * Get the main site (main_site = true)
     */
    public static function getMainSite()
    {
        return self::where('main_site', true)->where('is_active', true)->first();
    }
}
