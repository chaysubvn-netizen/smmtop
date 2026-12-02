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
use App\Helpers\MailHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;

class SendLoginNotificationJob implements ShouldQueue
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
     * @param array $requestData Array containing necessary request data (ip, user_agent, etc.)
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
        // Convert array back to Request object-like structure or pass necessary data directly to helpers
        // Since helpers expect a Request object, we might need to mock it or update helpers.
        // For now, let's create a dummy request object or pass data if helpers support it.
        // Assuming helpers use $request->ip() and $request->userAgent()

        $request = new Request();
        $request->merge($this->requestData);
        $request->server->set('REMOTE_ADDR', $this->requestData['ip'] ?? null);
        $request->headers->set('User-Agent', $this->requestData['user_agent'] ?? null);

        // Send login notification email if SMTP is enabled
        if ($this->site && $this->site->smtp_enabled) {
            try {
                MailHelper::sendLoginNotification($this->user, $request, $this->site);
            } catch (\Exception $e) {
                // Log error
                \Log::error('Error sending login email notification: ' . $e->getMessage());
            }
        }

        // Send Telegram notification if enabled
        if ($this->site && $this->site->telegram_enabled) {
            try {
                TelegramHelper::sendLoginNotification($this->user, $this->site, $request);
            } catch (\Exception $e) {
                \Log::error('Error sending login Telegram notification: ' . $e->getMessage());
            }
        }

        // Send Zalo notification if enabled
        if ($this->site && $this->site->zalo_enabled) {
            try {
                ZaloHelper::sendLoginNotification($this->user, $this->site, $request);
            } catch (\Exception $e) {
                \Log::error('Error sending login Zalo notification: ' . $e->getMessage());
            }
        }
    }
}
