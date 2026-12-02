<?php

namespace App\Helpers;

use App\Models\Site;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Config;

class MailHelper
{
    /**
     * Configure mail settings from site settings (SMTP)
     */
    public static function configureMail($site)
    {
        if (!$site || !$site->smtp_enabled) {
            return false;
        }

        // Validate required SMTP fields
        if (empty($site->smtp_host) || empty($site->smtp_port) || empty($site->smtp_username)) {
            return false;
        }

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', $site->smtp_host);
        Config::set('mail.mailers.smtp.port', $site->smtp_port ?: 587);
        Config::set('mail.mailers.smtp.username', $site->smtp_username);
        Config::set('mail.mailers.smtp.password', $site->smtp_password ?: '');
        Config::set('mail.mailers.smtp.encryption', $site->smtp_encryption ?: 'tls');
        Config::set('mail.from.address', $site->smtp_from_address ?: $site->smtp_username);
        Config::set('mail.from.name', $site->smtp_from_name ?: $site->site_name ?: config('app.name'));

        return true;
    }

    /**
     * Configure Resend mail settings from site settings
     */
    public static function configureResend($site)
    {
        if (!$site || !$site->resend_enabled || empty($site->resend_api_key)) {
            return false;
        }

        Config::set('mail.default', 'resend');
        Config::set('services.resend.key', $site->resend_api_key);
        Config::set('mail.from.address', $site->smtp_from_address ?: $site->smtp_username);
        Config::set('mail.from.name', $site->smtp_from_name ?: $site->site_name ?: config('app.name'));

        return true;
    }

    /**
     * Send email with automatic fallback to Resend if Gmail fails
     */
    private static function sendWithFallback($view, $data, $callback, $site)
    {
        // Try SMTP first
        if (self::configureMail($site)) {
            try {
                Mail::send($view, $data, $callback);
                return true;
            } catch (\Exception $e) {
                // Check if error is Gmail daily limit exceeded
                $errorMessage = $e->getMessage();
                if (strpos($errorMessage, 'Daily user sending limit exceeded') !== false || 
                    strpos($errorMessage, '550-5.4.5') !== false) {
                    // Gmail limit exceeded, try Resend
                    if ($site->resend_enabled && !empty($site->resend_api_key)) {
                        if (self::configureResend($site)) {
                            try {
                                Mail::send($view, $data, $callback);
                                return true;
                            } catch (\Exception $resendException) {
                                // Resend also failed
                                return false;
                            }
                        }
                    }
                }
                // Other errors, don't retry
                return false;
            }
        }

        // SMTP not configured, try Resend directly
        if ($site->resend_enabled && !empty($site->resend_api_key)) {
            if (self::configureResend($site)) {
                try {
                    Mail::send($view, $data, $callback);
                    return true;
                } catch (\Exception $e) {
                    return false;
                }
            }
        }

        return false;
    }

    /**
     * Send login notification email
     */
    public static function sendLoginNotification($user, $request, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($user->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        // Send with fallback to Resend if Gmail fails
        $deviceInfo = self::getDeviceInfo($request);
        $ipAddress = $request->ip();
        $loginTime = now()->format('d/m/Y H:i:s');

        return self::sendWithFallback(
            'emails.login-notification',
            [
                'user' => $user,
                'deviceInfo' => $deviceInfo,
                'ipAddress' => $ipAddress,
                'loginTime' => $loginTime,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Thông báo đăng nhập - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send password reset email
     */
    public static function sendPasswordReset($user, $token, $request = null, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($user->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        return self::sendWithFallback(
            'emails.password-reset',
            [
                'user' => $user,
                'resetUrl' => $resetUrl,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Đặt lại mật khẩu - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send card deposit notification email
     */
    public static function sendCardDepositNotification($deposit, $user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($deposit->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        return self::sendWithFallback(
            'emails.card-deposit',
            [
                'deposit' => $deposit,
                'user' => $user,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Thông báo nạp thẻ cào - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send card deposit success notification email
     */
    public static function sendCardDepositSuccessNotification($deposit, $user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite();
            if (!$site) {
                $site = Site::withoutGlobalScopes()->find($deposit->site_id);
            }
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        return self::sendWithFallback(
            'emails.card-deposit-success',
            [
                'deposit' => $deposit,
                'user' => $user,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Nạp thẻ cào thành công - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send order success notification email (when order is created)
     */
    public static function sendOrderSuccessNotification($order, $user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($order->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        // Load relationships if not loaded
        if (!$order->relationLoaded('service')) {
            $order->load('service.category');
        } elseif ($order->service && !$order->service->relationLoaded('category')) {
            $order->service->load('category');
        }

        return self::sendWithFallback(
            'emails.order-success',
            [
                'order' => $order,
                'user' => $user,
                'site' => $site,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Đặt hàng thành công - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send order completed notification email (when order status changes to Completed)
     */
    public static function sendOrderCompletedNotification($order, $user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($order->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        // Load relationships if not loaded
        if (!$order->relationLoaded('service')) {
            $order->load('service.category');
        } elseif ($order->service && !$order->service->relationLoaded('category')) {
            $order->service->load('category');
        }

        return self::sendWithFallback(
            'emails.order-completed',
            [
                'order' => $order,
                'user' => $user,
                'site' => $site,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Đơn hàng đã hoàn thành - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send order canceled notification email (when order status changes to Canceled)
     */
    public static function sendOrderCanceledNotification($order, $user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($order->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        // Load relationships if not loaded
        if (!$order->relationLoaded('service')) {
            $order->load('service.category');
        } elseif ($order->service && !$order->service->relationLoaded('category')) {
            $order->service->load('category');
        }

        return self::sendWithFallback(
            'emails.order-canceled',
            [
                'order' => $order,
                'user' => $user,
                'site' => $site,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Đơn hàng đã bị hủy - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Send email verification email
     */
    public static function sendVerificationEmail($user, ?Site $site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite() ?: Site::withoutGlobalScopes()->find($user->site_id);
        }
        
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return false;
        }

        // Use Laravel's URL::temporarySignedRoute for secure signed URL
        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        return self::sendWithFallback(
            'emails.email-verification',
            [
                'user' => $user,
                'verificationUrl' => $verificationUrl,
                'siteName' => $site->site_name ?: config('app.name'),
            ],
            function ($message) use ($user, $site) {
                $message->to($user->email, $user->name)
                    ->subject('Xác minh địa chỉ email - ' . ($site->site_name ?: config('app.name')));
            },
            $site
        );
    }

    /**
     * Get device information from request
     */
    private static function getDeviceInfo($request)
    {
        $userAgent = $request->userAgent();
        
        // Parse user agent to get device info
        $deviceInfo = [
            'browser' => 'Unknown',
            'os' => 'Unknown',
            'device' => 'Desktop',
        ];

        if (preg_match('/MSIE|Trident/i', $userAgent)) {
            $deviceInfo['browser'] = 'Internet Explorer';
        } elseif (preg_match('/Edge/i', $userAgent)) {
            $deviceInfo['browser'] = 'Microsoft Edge';
        } elseif (preg_match('/Chrome/i', $userAgent)) {
            $deviceInfo['browser'] = 'Google Chrome';
        } elseif (preg_match('/Firefox/i', $userAgent)) {
            $deviceInfo['browser'] = 'Mozilla Firefox';
        } elseif (preg_match('/Safari/i', $userAgent)) {
            $deviceInfo['browser'] = 'Safari';
        } elseif (preg_match('/Opera/i', $userAgent)) {
            $deviceInfo['browser'] = 'Opera';
        }

        if (preg_match('/Windows/i', $userAgent)) {
            $deviceInfo['os'] = 'Windows';
        } elseif (preg_match('/Mac/i', $userAgent)) {
            $deviceInfo['os'] = 'macOS';
        } elseif (preg_match('/Linux/i', $userAgent)) {
            $deviceInfo['os'] = 'Linux';
        } elseif (preg_match('/Android/i', $userAgent)) {
            $deviceInfo['os'] = 'Android';
            $deviceInfo['device'] = 'Mobile';
        } elseif (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
            $deviceInfo['os'] = 'iOS';
            $deviceInfo['device'] = 'Mobile';
        }

        return $deviceInfo;
    }
}

