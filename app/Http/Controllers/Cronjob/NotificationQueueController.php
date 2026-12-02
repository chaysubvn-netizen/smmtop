<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class NotificationQueueController extends Controller
{
    /**
     * Process queued login notifications via cron endpoint.
     * Example: /CronJobs/ProcessLoginNotifications?secret=...
     */
    public function processLoginNotifications(Request $request): JsonResponse
    {
        $connection = config('queue.default', 'database');
        $queueName = 'login-notifications';

        Artisan::call('queue:work', [
            'connection' => $connection,
            '--queue' => $queueName,
            '--stop-when-empty' => true,
            '--max-jobs' => 100,
            '--max-time' => 20,
            '--tries' => 1,
            '--timeout' => 15,
            '--sleep' => 1,
            '--force' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Processed login notification queue.',
            'queue' => $queueName,
            'connection' => $connection,
            'output' => trim(Artisan::output()),
        ]);
    }
}
