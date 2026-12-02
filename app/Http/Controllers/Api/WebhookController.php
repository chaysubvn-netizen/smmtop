<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Site;
use App\Models\User;
use App\Models\Deposit;
use App\Models\Cashflow;
use App\Models\Currency;
use App\Models\DepositMilestone;
use App\Helpers\ZaloHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\MailHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\TelegramSecurityService;


class WebhookController extends Controller
{
    public function telegram(Request $request, Site $site, string $secret, TelegramSecurityService $telegram)
    {
        $header=(string)$request->header('X-Telegram-Bot-Api-Secret-Token');
        if(!hash_equals($telegram->webhookSecret($site),$secret)||!hash_equals($secret,$header)) abort(403);
        try {$telegram->handleWebhook($site,$request->all());}
        catch(\Throwable $e){Log::warning('Telegram security webhook failed',['site_id'=>$site->id,'error'=>$e->getMessage()]);}
        return response()->json(['ok'=>true]);
    }
    public function zalo(Request $request)
    {
        $secretToken = (string) ($request->header('X-Bot-Api-Secret-Token')
            ?? $request->header('X-Secret-Token')
            ?? $request->header('Secret-Token')
            ?? $request->input('secret_token')
            ?? $request->input('secretToken')
            ?? '');

        if ($secretToken === '') {
            abort(403);
        }

        $site = Site::whereNotNull('zalo_webhook_secret_token')
            ->where('zalo_webhook_secret_token', '!=', '')
            ->where('zalo_webhook_secret_token', $secretToken)
            ->first();

        if (!$site || !hash_equals((string) $site->zalo_webhook_secret_token, $secretToken)) {
            abort(403);
        }

        $data = $request->all();

        if (empty($data)) {
            $rawContent = $request->getContent();
            if (!empty($rawContent)) {
                $decoded = json_decode($rawContent, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data = $decoded;
                }
            }
        }

        $chatId = null;
        $message = null;

        if (isset($data['message'])) {
            $message = $data['message'];
        } elseif (isset($data['event'])) {
            $message = $data['event'];
        } elseif (isset($data['data'])) {
            $message = $data['data'];
        } else {
            $message = $data;
        }

        $possiblePaths = [
            ['message', 'from', 'id'],
            ['message', 'from', 'user_id'],
            ['message', 'chat', 'id'],
            ['sender', 'id'],
            ['sender', 'user_id'],
            ['user', 'id'],
            ['user', 'user_id'],
            ['user_id'],
            ['recipient', 'id'],
            ['recipient', 'user_id'],
            ['event', 'sender', 'id'],
            ['event', 'sender', 'user_id'],
            ['event', 'user', 'id'],
            ['event', 'user', 'user_id'],
            ['data', 'sender', 'id'],
            ['data', 'sender', 'user_id'],
            ['data', 'user', 'id'],
            ['data', 'user', 'user_id'],
        ];

        foreach ($possiblePaths as $path) {
            $value = $data;
            $found = true;
            foreach ($path as $key) {
                if (isset($value[$key])) {
                    $value = $value[$key];
                } else {
                    $found = false;
                    break;
                }
            }
            if ($found && !empty($value)) {
                $chatId = (string) $value;
                break;
            }
        }

        if (!$chatId && $message) {
            if (isset($message['from']['id'])) {
                $chatId = (string) $message['from']['id'];
            } elseif (isset($message['from']['user_id'])) {
                $chatId = (string) $message['from']['user_id'];
            } elseif (isset($message['sender']['id'])) {
                $chatId = (string) $message['sender']['id'];
            } elseif (isset($message['sender']['user_id'])) {
                $chatId = (string) $message['sender']['user_id'];
            } elseif (isset($message['user_id'])) {
                $chatId = (string) $message['user_id'];
            } elseif (isset($message['id'])) {
                $chatId = (string) $message['id'];
            }
        }

        if ($chatId) {
            if (!$site->zalo_chat_id || $site->zalo_chat_id != $chatId) {
                $site->zalo_chat_id = $chatId;
                $site->save();
            }

            $text = $message['text'] ?? $message['content'] ?? $message['message'] ?? $data['text'] ?? $data['content'] ?? '';

            if ($site->zalo_bot_token) {
                try {
                    $response = Http::timeout(10)->post("https://bot-api.zaloplatforms.com/bot{$site->zalo_bot_token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "✅ Chat ID của bạn đã được lưu: {$chatId}\n\nBạn sẽ nhận thông báo tự động từ hệ thống.",
                    ]);
                } catch (\Exception $e) {
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    public function cardCallback(Request $request)
    {
        $status = $request->input('status');
        $message = $request->input('message');
        $requestId = $request->input('request_id');
        $declaredValue = $request->input('declared_value');
        $cardValue = $request->input('card_value');
        $amount = $request->input('amount');
        $code = $request->input('code');
        $serial = $request->input('serial');
        $telco = $request->input('telco');
        $transId = $request->input('trans_id');
        $callbackSign = $request->input('callback_sign');

        $deposit = \App\Models\Deposit::withoutGlobalScopes()
            ->where('invoice_code', $requestId)
            ->first();

        if (!$deposit) {
            return response('Deposit not found', 200);
        }

        if ($deposit->status !== \App\Models\Deposit::STATUS_PENDING) {
            return response('Deposit already processed', 200);
        }

        $source = \App\Models\CardSource::withoutGlobalScopes()->find($deposit->card_source_id);
        if (!$source || empty($source->partner_key) || empty($callbackSign)) {
            \Log::warning("Card Callback rejected (missing source/key/sign) for invoice {$requestId}");
            abort(403);
        }
        $expectedSign = md5($source->partner_key . $code . $serial);
        if (!hash_equals(strtolower($expectedSign), strtolower((string) $callbackSign))) {
            \Log::warning("Card Callback Sign mismatch for invoice {$requestId}");
            abort(403);
        }

        if ($status == 1 || $status == 2) { // 1: Success, 2: Success wrong value
            $deposit->status = \App\Models\Deposit::STATUS_COMPLETED;
            $deposit->received_amount = $amount;
            $deposit->transaction_id = $transId;
            $deposit->completed_at = now();
            $deposit->save();

            $user = $deposit->user;
            $oldBalance = $user->balance;
            $user->increment('balance', $amount);

            \App\Models\Cashflow::create([
                'user_id' => $user->id,
                'site_id' => $deposit->site_id,
                'type' => 'deposit',
                'amount' => $amount,
                'old_balance' => $oldBalance,
                'new_balance' => $user->balance,
                'note' => "Náº¡p tháº» {$telco} " . number_format($cardValue) . "Ä‘ (Success)",
            ]);

            // Send Telegram and Mail notification
            try {
                $site = Site::withoutGlobalScopes()->find($deposit->site_id);
                if ($site) {
                    if ($site->telegram_enabled) {
                        TelegramHelper::sendDepositNotification($deposit->fresh(), $user->fresh(), $site);
                    }
                    MailHelper::sendCardDepositSuccessNotification($deposit, $user);
                }
            } catch (\Exception $e) { 
                \Log::error('Card callback notifications failed: ' . $e->getMessage());
            }
            \App\Helpers\ActivityLogger::log('deposit_card_success', "Nạp thẻ {$telco} " . number_format($cardValue) . "đ thành công (Mã đơn: {$requestId})", [
                'invoice_code' => $requestId,
                'telco' => $telco,
                'amount' => $amount,
                'card_value' => $cardValue
            ], $deposit->user_id);
        } elseif ($status == 99) {
            // Vẫn đang chờ xử lý, không làm gì cả hoặc cập nhật log
            $deposit->transaction_data = array_merge($deposit->transaction_data ?? [], [
                'last_callback_status' => 99,
                'last_callback_message' => $message
            ]);
            $deposit->save();
        } else {
            // Thẻ lỗi hoặc các trạng thái khác (3, 4, 100...)
            $deposit->status = \App\Models\Deposit::STATUS_CANCELLED;
            $deposit->transaction_data = array_merge($deposit->transaction_data ?? [], [
                'callback_status' => $status,
                'callback_message' => $message,
                'telco_real' => $telco,
                'value_real' => $cardValue
            ]);
            $deposit->save();

            \App\Helpers\ActivityLogger::log('deposit_card_error', "Nạp thẻ {$telco} " . number_format($cardValue) . "đ thất bại: {$message} (Mã đơn: {$requestId})", [
                'invoice_code' => $requestId,
                'telco' => $telco,
                'status' => $status,
                'message' => $message
            ], $deposit->user_id);
        }

        return response('OK', 200);
    }

    public function resend(Request $request)
    {
        try {
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 200);
        }
    }

    /**
     * Calculate affiliate commission for a deposit
     */
    private function calculateAffiliateCommission(User $user, Deposit $deposit)
    {
        $config = \App\Models\AffiliateConfig::getConfig();

        // Check if affiliate is enabled
        if (!$config->is_enabled) {
            return;
        }

        $referrer = $user->referrer;
        if (!$referrer) {
            return;
        }

        // Check if this is first deposit (check completed deposits count before this one)
        $previousCompletedDeposits = Deposit::where('user_id', $user->id)
            ->where('status', Deposit::STATUS_COMPLETED)
            ->where('id', '<', $deposit->id)
            ->count();
        $isFirstDeposit = $previousCompletedDeposits == 0;

        $commissionAmount = 0;
        $commissionType = 'regular';

        if ($isFirstDeposit && $config->first_deposit_commission_percent > 0) {
            // First deposit commission
            $commissionAmount = (int) round($deposit->amount * ($config->first_deposit_commission_percent / 100));
            if ($config->first_deposit_max > 0 && $commissionAmount > $config->first_deposit_max) {
                $commissionAmount = $config->first_deposit_max;
            }
            $commissionType = 'first_deposit';
        } elseif (!$isFirstDeposit && $config->deposit_commission_percent > 0) {
            // Regular deposit commission
            $commissionAmount = (int) round($deposit->amount * ($config->deposit_commission_percent / 100));
        }

        if ($commissionAmount > 0) {
            // Create commission record
            \App\Models\AffiliateCommission::create([
                'user_id' => $referrer->id,
                'referred_user_id' => $user->id,
                'deposit_id' => $deposit->id,
                'amount' => $commissionAmount,
                'type' => $commissionType,
                'note' => $isFirstDeposit
                    ? "Hoa há»“ng náº¡p tiá»n láº§n Ä‘áº§u ({$config->first_deposit_commission_percent}%)"
                    : "Hoa há»“ng náº¡p tiá»n ({$config->deposit_commission_percent}%)",
            ]);

            // Update referrer's affiliate balance and total earned
            $referrer->affiliate_balance += $commissionAmount;
            $referrer->total_affiliate_earned += $commissionAmount;
            $referrer->save();
        }
    }
}


