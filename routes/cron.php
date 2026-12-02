<?php

use App\Http\Controllers\Cronjob\CheckLiveProductItemsController;
use App\Http\Controllers\Cronjob\ChildPanelPulseController;
use App\Http\Controllers\Cronjob\DepositCheckController;
use App\Http\Controllers\Cronjob\DripfeedController;
use App\Http\Controllers\Cronjob\NotificationQueueController;
use App\Http\Controllers\Cronjob\OrderStatusController;
use App\Http\Controllers\Cronjob\RefillStatusController;
use App\Http\Controllers\Cronjob\RepeatOrderController;
use App\Http\Controllers\Cronjob\RunAllCronController;
use App\Http\Controllers\Cronjob\ScheduledOrderController;
use App\Http\Controllers\Cronjob\ServiceUpdateController;
use App\Http\Controllers\Cronjob\SyncChildPanelServicesController;
use App\Http\Middleware\CheckCronJobSecret;
use Illuminate\Support\Facades\Route;

Route::prefix('CronJobs')->middleware(CheckCronJobSecret::class)->group(function () {
    Route::get('/RunAll', [RunAllCronController::class, 'run'])->name('cronjob.run-all');

    Route::get('/Status', [OrderStatusController::class, 'updateOrderStatus'])->name('cronjob.status');

    Route::prefix('DepositCheck')->name('cronjob.deposit-check.')->group(function () {
        Route::get('/ByBank/{bank}', [DepositCheckController::class, 'checkByBank'])->name('by-bank')->where('bank', '[0-9]+');
        Route::get('/ByTrc20Wallet/{wallet}', [DepositCheckController::class, 'checkByTrc20Wallet'])->name('by-trc20-wallet')->where('wallet', '[0-9]+');
        Route::get('/Binance', [DepositCheckController::class, 'checkBinance'])->name('binance');
    });

    Route::get('/UpdateAverageCompletionTime', [OrderStatusController::class, 'updateAverageCompletionTime'])
        ->name('cronjob.update-average-completion-time');

    Route::get('/ScheduledOrder', [ScheduledOrderController::class, 'processScheduledOrders'])
        ->name('cronjob.scheduled-order');

    Route::get('/Dripfeed', [DripfeedController::class, 'processDripfeedOrders'])->name('cronjob.dripfeed');

    Route::get('/RepeatOrder', [RepeatOrderController::class, 'processRepeatOrders'])->name('cronjob.repeat-order');

    Route::get('/ServiceUpdate', [ServiceUpdateController::class, 'updateServices'])->name('cronjob.service-update');

    Route::get('/RefillStatus', [RefillStatusController::class, 'updateStatus'])->name('cronjob.refill-status');

    Route::get('/SyncChildPanelServices', [SyncChildPanelServicesController::class, 'sync'])
        ->name('cronjob.sync-child-panel-services');

    Route::get('/PulseChildPanels', [ChildPanelPulseController::class, 'pulse'])->name('cronjob.pulse-child-panels');

    Route::get('/ProcessLoginNotifications', [NotificationQueueController::class, 'processLoginNotifications'])
        ->name('cronjob.process-login-notifications');

    Route::get('/CheckLiveAccounts', [CheckLiveProductItemsController::class, 'check'])
        ->name('cronjob.check-live-accounts');
});
