<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Site;
use Illuminate\Http\Request;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Helpers\MailHelper;

class SendRegisterNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $site;
    protected $requestData;

    /**
     * Create a new job instance.
     *
     * @param User $user
     * @param Site $site
     * @param array $requestData
     */
    public function __construct(User $user, Site $site, array $requestData)
    {
        $this->user = $user;
        $this->site = $site;
        $this->requestData = $requestData;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $request = new Request();
        $request->merge($this->requestData);
        $request->server->set('REMOTE_ADDR', $this->requestData['ip'] ?? null);
        $request->headers->set('User-Agent', $this->requestData['user_agent'] ?? null);

        // Send Telegram notification if enabled
        if ($this->site && $this->site->telegram_enabled) {
            try {
                TelegramHelper::sendRegisterNotification($this->user, $this->site, $request);
            } catch (\Exception $e) {
                \Log::error('Error sending register Telegram notification: ' . $e->getMessage());
            }
        }

        // Send Zalo notification if enabled
        if ($this->site && $this->site->zalo_enabled) {
            try {
                ZaloHelper::sendRegisterNotification($this->user, $this->site, $request);
            } catch (\Exception $e) {
                \Log::error('Error sending register Zalo notification: ' . $e->getMessage());
            }
        }
        
        // Also send verification/welcome email if it was supposed to be here
        // (Usually handled elsewhere, but good to have)
    }
}
