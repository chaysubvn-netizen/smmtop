<?php

namespace App\Helpers;

use App\Models\Site;
use App\Models\TelegramTemplate;
use App\Models\TelegramLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramHelper
{
    /**
     * Send Telegram notification
     */
    public static function sendNotification($type, $variables = [])
    {
        $site = Site::getCurrentSite();
        
        if (!$site || !$site->telegram_enabled || !$site->telegram_bot_token || !$site->telegram_chat_id) {
            return false;
        }

        // Get template
        $template = TelegramTemplate::getTemplate($type);
        
        if (!$template || empty(trim($template))) {
            // Template is disabled or empty, skip notification
            return false;
        }

        // Replace variables without escaping (Telegram will handle it)
        // Don't escape to avoid \ in email addresses
        $message = TelegramTemplate::replaceVariables($template, $variables, false);
        
        // Remove Markdown formatting since we're sending plain text
        $message = self::stripMarkdown($message);

        try {
            $response = Http::post("https://api.telegram.org/bot{$site->telegram_bot_token}/sendMessage", [
                'chat_id' => $site->telegram_chat_id,
                'text' => $message,
                // Don't include parse_mode to send plain text (avoids escaping issues)
            ]);

            $success = $response->successful();
            $responseData = $response->json();

            // Log to database
            TelegramLog::create([
                'type' => $type,
                'message' => $message,
                'variables' => $variables,
                'status' => $success,
                'response' => $responseData,
                'error_message' => $success ? null : ($responseData['description'] ?? $response->body()),
            ]);

            if ($success) {
                return true;
            }

            Log::warning('Telegram notification failed', [
                'type' => $type,
                'response' => $response->body(),
            ]);

            return false;
        } catch (\Exception $e) {
            // Log to database
            TelegramLog::create([
                'type' => $type,
                'message' => $message,
                'variables' => $variables,
                'status' => false,
                'response' => null,
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Telegram notification error', [
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send register notification
     */
    public static function sendRegisterNotification($user, $site, $request = null)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'email' => $user->email ?? '',
            'ip' => $request ? $request->ip() : request()->ip(),
            'time' => now()->format('d/m/Y H:i:s'),
            'device' => self::getDeviceInfo($request ?? request()),
        ];

        return self::sendNotification('register', $variables);
    }

    /**
     * Send login notification
     */
    public static function sendLoginNotification($user, $site, $request = null)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'email' => $user->email ?? '',
            'ip' => $request ? $request->ip() : request()->ip(),
            'time' => now()->format('d/m/Y H:i:s'),
            'device' => self::getDeviceInfo($request ?? request()),
        ];

        return self::sendNotification('login', $variables);
    }

    /**
     * Send API order notification
     */
    public static function sendApiOrderNotification($order, $user, $site)
    {
        $charge = $order->charge ?? 0;
        $oldBalance = $user->balance ?? 0;
        $newBalance = $oldBalance - $charge;
        
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'trans_id' => $order->order_id ?? $order->id,
            'supplier' => $order->provider->name ?? 'N/A',
            'service' => $order->service->name ?? 'N/A',
            'link' => $order->link ?? '',
            'comment' => $order->comments ?? '',
            'quantity' => $order->quantity ?? 0,
            'pay' => number_format($charge, 0, ',', '.') . 'đ',
            'old_balance' => number_format($oldBalance, 0, ',', '.') . 'đ',
            'new_balance' => number_format($newBalance, 0, ',', '.') . 'đ',
            'ip' => request()->ip(),
            'time' => ($order->created_at ?? now())->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('order_api', $variables);
    }

    /**
     * Send deposit notification (for Admin)
     */
    public static function sendDepositNotification($deposit, $user, $site)
    {
        $deposit->loadMissing([
            'bank:id,name,api_provider',
            'cardSource:id,name',
            'trc20Wallet:id,name',
        ]);

        $method = match (true) {
            $deposit->trc20_wallet_id || $deposit->bank?->api_provider === 'trc20' => 'USDT TRC20',
            filled(data_get($deposit->transaction_data, 'paypal.order_id')) => 'PayPal',
            $deposit->cardSource !== null => $deposit->cardSource->name ?: 'Binance Pay',
            filled($deposit->telco) => strtoupper($deposit->telco),
            $deposit->bank !== null => $deposit->bank->name,
            default => 'N/A',
        };

        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'trans_id' => $deposit->invoice_code ?? $deposit->id,
            'method' => $method,
            'amount' => number_format($deposit->amount ?? 0, 0, ',', '.') . 'đ',
            'time' => $deposit->created_at->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('deposit', $variables);
    }

    /**
     * Send card deposit notification (for Admin)
     */
    public static function sendCardDepositNotification($deposit, $user, $site)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'trans_id' => $deposit->invoice_code ?? $deposit->id,
            'telco' => $deposit->telco ?? 'N/A',
            'amount' => number_format($deposit->amount ?? 0, 0, ',', '.') . 'đ',
            'serial' => $deposit->serial ?? 'N/A',
            'pin' => $deposit->pin ?? 'N/A',
            'time' => $deposit->created_at->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('card_deposit', $variables);
    }


    /**
     * Send affiliate withdraw notification
     */
    public static function sendAffiliateWithdrawNotification($withdrawal, $user, $site)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'bank' => $withdrawal->bank_name ?? 'N/A',
            'account_number' => $withdrawal->account_number ?? 'N/A',
            'account_name' => $withdrawal->account_name ?? 'N/A',
            'amount' => number_format($withdrawal->amount ?? 0, 0, ',', '.') . 'đ',
            'ip' => request()->ip(),
            'time' => $withdrawal->created_at->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('affiliate_withdraw', $variables);
    }

    /**
     * Send new ticket notification
     */
    public static function sendNewTicketNotification($ticket, $user, $site)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'subject' => $ticket->title ?? 'N/A',
            'content' => mb_substr($ticket->content ?? '', 0, 200) . (mb_strlen($ticket->content ?? '') > 200 ? '...' : ''),
            'status' => $ticket->status_text ?? 'Mới',
            'category' => $ticket->department->name ?? 'N/A',
            'ip' => request()->ip(),
            'time' => $ticket->created_at->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s'),
            'device' => self::getDeviceInfo(request()),
        ];

        return self::sendNotification('ticket_new', $variables);
    }

    /**
     * Send ticket user reply notification
     */
    public static function sendTicketUserReplyNotification($ticket, $reply, $user, $site)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'subject' => $ticket->title ?? 'N/A',
            'message' => mb_substr($reply->content ?? '', 0, 200) . (mb_strlen($reply->content ?? '') > 200 ? '...' : ''),
            'category' => $ticket->department->name ?? 'N/A',
            'ip' => request()->ip(),
            'time' => $reply->created_at->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s'),
            'device' => self::getDeviceInfo(request()),
        ];

        return self::sendNotification('ticket_user_reply', $variables);
    }


    /**
     * Send refund notification
     */
    public static function sendRefundNotification($order, $user, $site, $amount)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'trans_id' => $order->order_id ?? $order->id,
            'service' => $order->service->name ?? 'N/A',
            'amount' => number_format($amount ?? 0, 0, ',', '.') . 'đ',
            'time' => ($order->updated_at ?? now())->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('refund', $variables);
    }

    /**
     * Send refill notification
     */
    public static function sendRefillNotification($order, $user, $site, $quantity)
    {
        $variables = [
            'domain' => $site->site_name ?? request()->getHost(),
            'username' => $user->username ?? $user->name,
            'trans_id' => $order->order_id ?? $order->id,
            'service' => $order->service->name ?? 'N/A',
            'quantity' => $quantity ?? 0,
            'time' => now()->format('d/m/Y H:i:s'),
        ];

        return self::sendNotification('refill', $variables);
    }

    /**
     * Strip Markdown formatting from text
     * Removes all Markdown syntax since we're sending plain text
     */
    private static function stripMarkdown($text)
    {
        if (empty($text)) {
            return $text;
        }
        
        // Remove Markdown bold: **text** (most common case)
        $text = preg_replace('/\*\*(.+?)\*\*/', '$1', $text);
        
        // Remove Markdown bold: __text__
        $text = preg_replace('/__(.+?)__/', '$1', $text);
        
        // Remove Markdown italic: *text* (single asterisk, not double)
        $text = preg_replace('/\*([^*\n]+)\*/', '$1', $text);
        
        // Remove Markdown italic: _text_ (single underscore, not double)
        $text = preg_replace('/_([^_\n]+)_/', '$1', $text);
        
        // Remove strikethrough: ~~text~~
        $text = preg_replace('/~~(.+?)~~/', '$1', $text);
        
        // Remove inline code: `code`
        $text = preg_replace('/`([^`]+)`/', '$1', $text);
        
        // Remove links: [text](url) -> text
        $text = preg_replace('/\[([^\]]+)\]\([^\)]+\)/', '$1', $text);
        
        return $text;
    }

    /**
     * Get device info from request
     */
    private static function getDeviceInfo($request)
    {
        $userAgent = $request->userAgent();
        
        if (str_contains($userAgent, 'Mobile')) {
            return 'Mobile';
        } elseif (str_contains($userAgent, 'Tablet')) {
            return 'Tablet';
        } else {
            return 'Desktop';
        }
    }
}
