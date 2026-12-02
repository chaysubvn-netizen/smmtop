<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Provider;
use App\Models\Site;
use App\Models\Trc20Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RunAllCronController extends Controller
{
    /**
     * Single endpoint to execute all cron features.
     * Example: /CronJobs/RunAll?secret=...
     */
    public function run(Request $request): JsonResponse
    {
        // Full catalogues can exceed PHP's default 60-second request limit.
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }
        ignore_user_abort(true);

        $startedAt = microtime(true);
        $forceRun = $request->boolean('force', false);
        $summary = [
            'status' => 'success',
            'message' => 'All cron tasks executed.',
            'force' => $forceRun,
            'providers_total' => 0,
            'banks_total' => 0,
            'duration_ms' => 0,
            'steps' => [],
        ];

        try {
            $providers = Provider::query()
                ->select(['id', 'name', 'cron_order_limit'])
                ->where('is_active', true)
                ->where('domain', '!=', 'manual')
                ->get();
            $banks = Bank::query()
                ->select(['id', 'name'])
                ->where('is_active', true)
                ->get();
            $trc20Wallets = Trc20Wallet::query()
                ->select(['id', 'name'])
                ->where('is_active', true)
                ->get();
            $isMainSite = (bool) optional(Site::getCurrentSite())->main_site;

            $summary['providers_total'] = $providers->count();
            $summary['banks_total'] = $banks->count();

            $orderStatusController = app(OrderStatusController::class);
            $scheduledOrderController = app(ScheduledOrderController::class);
            $repeatOrderController = app(RepeatOrderController::class);
            $dripfeedController = app(DripfeedController::class);
            $serviceUpdateController = app(ServiceUpdateController::class);
            $depositCheckController = app(DepositCheckController::class);
            $refillStatusController = app(RefillStatusController::class);
            $notificationQueueController = app(NotificationQueueController::class);
            $syncChildPanelServicesController = app(SyncChildPanelServicesController::class);
            $childPanelPulseController = app(ChildPanelPulseController::class);

            // Intervals are tuned to balance speed and DB/API load.
            $intervals = [
                'status' => 60,
                'scheduled' => 60,
                'repeat' => 60,
                'dripfeed' => 60,
                'service-update' => 60,
                'deposit-check' => 20,
                'refill-status' => 300,
                'average-completion-time' => 3600,
                'sync-child-panel-services' => 600,
                'pulse-child-panels' => 180,
            ];

            foreach ($providers as $provider) {
                $providerName = $provider->name;
                $providerLimit = max(1, (int) ($provider->cron_order_limit ?: 50));

                $summary['steps'][] = $this->runStep(
                    "status:provider:{$provider->id}",
                    'status',
                    $intervals['status'],
                    $forceRun,
                    fn() => $orderStatusController->updateOrderStatus(new Request(['provider' => $providerName, 'limit' => $providerLimit])),
                    ['provider' => $providerName, 'limit' => $providerLimit]
                );

                $summary['steps'][] = $this->runStep(
                    "scheduled:provider:{$provider->id}",
                    'scheduled',
                    $intervals['scheduled'],
                    $forceRun,
                    fn() => $scheduledOrderController->processScheduledOrders(new Request(['provider' => $providerName, 'limit' => $providerLimit])),
                    ['provider' => $providerName, 'limit' => $providerLimit]
                );

                $summary['steps'][] = $this->runStep(
                    "repeat:provider:{$provider->id}",
                    'repeat',
                    $intervals['repeat'],
                    $forceRun,
                    fn() => $repeatOrderController->processRepeatOrders(new Request(['provider' => $providerName, 'limit' => $providerLimit])),
                    ['provider' => $providerName, 'limit' => $providerLimit]
                );

                $summary['steps'][] = $this->runStep(
                    "dripfeed:provider:{$provider->id}",
                    'dripfeed',
                    $intervals['dripfeed'],
                    $forceRun,
                    fn() => $dripfeedController->processDripfeedOrders(new Request(['provider' => $providerName, 'limit' => $providerLimit])),
                    ['provider' => $providerName, 'limit' => $providerLimit]
                );

                $summary['steps'][] = $this->runStep(
                    "service-update:provider:{$provider->id}",
                    'service-update',
                    $intervals['service-update'],
                    $forceRun,
                    fn() => $serviceUpdateController->updateServices(new Request([
                        'provider_id' => $provider->id,
                        'provider' => $providerName,
                    ])),
                    ['provider_id' => $provider->id, 'provider' => $providerName]
                );
            }

            foreach ($banks as $bank) {
                $summary['steps'][] = $this->runStep(
                    "deposit-check:bank:{$bank->id}",
                    'deposit-check',
                    $intervals['deposit-check'],
                    $forceRun,
                    fn() => $depositCheckController->checkByBank($bank->id),
                    ['bank_id' => $bank->id, 'bank_name' => $bank->name]
                );
            }

            foreach ($trc20Wallets as $wallet) {
                $summary['steps'][] = $this->runStep(
                    "deposit-check:trc20-wallet:{$wallet->id}",
                    'deposit-check',
                    $intervals['deposit-check'],
                    $forceRun,
                    fn() => $depositCheckController->checkByTrc20Wallet($wallet->id),
                    ['trc20_wallet_id' => $wallet->id, 'wallet_name' => $wallet->name]
                );
            }

            $summary['steps'][] = $this->runStep(
                "deposit-check:binance",
                'deposit-check',
                $intervals['deposit-check'],
                $forceRun,
                fn() => $depositCheckController->checkBinance()
            );

            $summary['steps'][] = $this->runStep(
                'refill-status:all',
                'refill-status',
                $intervals['refill-status'],
                $forceRun,
                fn() => $refillStatusController->updateStatus(new Request())
            );

            $summary['steps'][] = $this->runStep(
                'average-completion-time:all',
                'average-completion-time',
                $intervals['average-completion-time'],
                $forceRun,
                fn() => $orderStatusController->updateAverageCompletionTime(new Request())
            );

            if ($isMainSite) {
                $summary['steps'][] = $this->runStep(
                    'sync-child-panel-services:all',
                    'sync-child-panel-services',
                    $intervals['sync-child-panel-services'],
                    $forceRun,
                    fn() => $syncChildPanelServicesController->sync(new Request())
                );

                $summary['steps'][] = $this->runStep(
                    'pulse-child-panels:all',
                    'pulse-child-panels',
                    $intervals['pulse-child-panels'],
                    $forceRun,
                    fn() => $childPanelPulseController->pulse()
                );
            }

            $summary['steps'][] = $this->runStep(
                'login-notifications:queue',
                'login-notifications',
                15, // Run every 15s or as often as cron runs
                $forceRun,
                fn() => $notificationQueueController->processLoginNotifications(new Request())
            );

            $summary['steps'][] = $this->runStep(
                'products:check-live',
                'products-check-live',
                600, // Every 10 minutes
                $forceRun,
                fn() => app(\App\Http\Controllers\Cronjob\CheckLiveProductItemsController::class)->check(new Request())
            );


            $summary['duration_ms'] = (int) round((microtime(true) - $startedAt) * 1000);

            return response()->json($summary);
        } catch (\Throwable $e) {
            $summary['status'] = 'error';
            $summary['message'] = $e->getMessage();
            return response()->json($summary, 500);
        }
    }

    private function safeJson(callable $callback): array
    {
        try {
            $response = $callback();
            if (method_exists($response, 'getData')) {
                return (array) $response->getData(true);
            }

            return [
                'status' => 'success',
                'message' => 'Completed.',
            ];
        } catch (\Throwable $exception) {
            return [
                'status' => 'error',
                'message' => $exception->getMessage(),
            ];
        }
    }

    private function runStep(
        string $cacheKey,
        string $type,
        int $intervalSeconds,
        bool $forceRun,
        callable $callback,
        array $extra = []
    ): array {
        $step = array_merge([
            'type' => $type,
            'interval_seconds' => $intervalSeconds,
            'ran' => false,
            'skipped' => false,
            'duration_ms' => 0,
        ], $extra);

        $lastRunTs = (int) Cache::get($this->lastRunCacheKey($cacheKey), 0);
        $elapsed = time() - $lastRunTs;

        if (!$forceRun && $lastRunTs > 0 && $elapsed < $intervalSeconds) {
            $step['skipped'] = true;
            $step['next_run_in_seconds'] = $intervalSeconds - $elapsed;
            $step['result'] = [
                'status' => 'skipped',
                'message' => 'Skipped by interval policy for DB/API optimization.',
            ];
            return $step;
        }

        $startedAt = microtime(true);
        $lockKey = "cron:run-all:lock:{$cacheKey}";

        if (!Cache::add($lockKey, time(), now()->addMinutes(10))) {
            $step['skipped'] = true;
            $step['busy'] = true;
            $step['result'] = [
                'status' => 'busy',
                'message' => 'Task is already being processed in another process.',
            ];
            return $step;
        }

        try {
            $step['result'] = $this->safeJson($callback);
            $step['duration_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
            $step['ran'] = true;

            Cache::put($this->lastRunCacheKey($cacheKey), time(), now()->addDay());
        } finally {
            Cache::forget($lockKey);
        }

        return $step;
    }

    private function lastRunCacheKey(string $cacheKey): string
    {
        return "cron:run-all:last-run:{$cacheKey}";
    }
}
