<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\PlatformController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceAiCheckController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\BankController;
use App\Http\Controllers\Admin\DepositConfigController;
use App\Http\Controllers\Admin\DepositController;
use App\Http\Controllers\Admin\ServiceUpdateController;
use App\Http\Controllers\Admin\AffiliateController;
use App\Http\Controllers\Admin\RefillController;
use App\Http\Controllers\Admin\SupportDepartmentController;
use App\Http\Controllers\Admin\SupportIssueController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\DepositMilestoneController;
use App\Http\Controllers\Admin\BlockedIpController;
use App\Http\Controllers\Admin\TelegramLogController;
use App\Http\Controllers\Admin\ZaloLogController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CashflowController;
use App\Http\Controllers\Admin\ChildPanelController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductOrderController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\QuickReplyController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\TermsAcceptanceController;
use App\Http\Controllers\Admin\CardSourceController;
use App\Http\Controllers\Admin\Trc20WalletController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\ProxyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/proxy', [ProxyController::class, 'index'])->name('proxy.index');
    Route::put('/proxy/{proxy}', [ProxyController::class, 'update'])->name('proxy.update');
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Terms Acceptances
    Route::get('/terms-acceptances', [TermsAcceptanceController::class, 'index'])->name('terms-acceptances.index');

    // System Settings
    Route::get('/system-settings', [SystemSettingsController::class, 'index'])->name('system-settings');
    Route::get('/system-update', [SystemSettingsController::class, 'updatePage'])->name('system-update');
    Route::post('/system-settings', [SystemSettingsController::class, 'update'])->name('system-settings.update');
    Route::get('/system-settings/check-update', [SystemSettingsController::class, 'apiCheckUpdate'])->name('system-settings.check-update');
    Route::post('/system-settings/run-update', [SystemSettingsController::class, 'runUpdate'])->name('system-settings.run-update');
    Route::get('/system-update/history', [SystemSettingsController::class, 'updateHistory'])->name('system-update.history');
    Route::post('/system-update/restore/{index}', [SystemSettingsController::class, 'restoreUpdate'])->name('system-update.restore');
    Route::delete('/system-update/history/{index?}', [SystemSettingsController::class, 'deleteUpdateHistory'])->name('system-update.history.delete');
    Route::get('/system-settings/preview-auth', [SystemSettingsController::class, 'previewAuthTemplate'])->name('system-settings.preview-auth');

    // Languages
    Route::get('/languages', [LanguageController::class, 'index'])->name('languages.index');
    Route::post('/languages', [LanguageController::class, 'store'])->name('languages.store');
    Route::put('/languages/{language}', [LanguageController::class, 'update'])->name('languages.update');
    Route::delete('/languages/{language}', [LanguageController::class, 'destroy'])->name('languages.destroy');
    Route::post('/languages/update-order', [LanguageController::class, 'updateOrder'])->name('languages.update-order');
    Route::post('/languages/{language}/toggle-status', [LanguageController::class, 'toggleStatus'])->name('languages.toggle-status');

    // Providers
    Route::post('/providers/suggested', [ProviderController::class, 'saveSuggested'])->name('providers.save-suggested');
    Route::post('/providers/sync-balance', [ProviderController::class, 'syncBalance'])->name('providers.sync-balance');
    Route::resource('providers', ProviderController::class);
    Route::post('/providers/{provider}/test-connection', [ProviderController::class, 'testConnection'])->name('providers.test-connection');

    // Platforms
    Route::resource('platforms', PlatformController::class);
    Route::post('/platforms/update-order', [PlatformController::class, 'updateOrder'])->name('platforms.update-order');
    Route::post('/platforms/update-category-order', [PlatformController::class, 'updateCategoryOrder'])->name('platforms.update-category-order');
    Route::post('/platforms/bulk-delete', [PlatformController::class, 'bulkDelete'])->name('platforms.bulk-delete');

    // Categories
    Route::post('/categories/bulk-delete', [CategoryController::class, 'bulkDelete'])->name('categories.bulk-delete');
    Route::resource('categories', CategoryController::class);

    // Product Categories
    Route::resource('product-categories', ProductCategoryController::class);

    // Products
    Route::post('/products/check-live-uid', [ProductController::class, 'checkLiveUid'])->name('products.check-live-uid');
    Route::resource('products', ProductController::class);
    Route::get('/products/{product}/add-items', [ProductController::class, 'showAddItems'])->name('products.add-items');
    Route::post('/products/{product}/add-items', [ProductController::class, 'storeItems'])->name('products.store-items');

    // Product Orders
    Route::get('/product-orders', [ProductOrderController::class, 'index'])->name('product-orders.index');
    Route::get('/product-orders/{order}', [ProductOrderController::class, 'show'])->name('product-orders.show');
    Route::post('/product-orders/{order}/update-status', [ProductOrderController::class, 'updateStatus'])->name('product-orders.update-status');
    Route::delete('/product-orders/{order}', [ProductOrderController::class, 'destroy'])->name('product-orders.destroy');
    Route::post('/product-orders/bulk-delete', [ProductOrderController::class, 'bulkDelete'])->name('product-orders.bulk-delete');

    // Services
    Route::get('/services/ai-checks', [ServiceAiCheckController::class, 'index'])->name('services.ai-checks');
    Route::get('/services/import-from-api', [ServiceController::class, 'importFromApi'])->name('services.import-from-api');
    Route::post('/services/import-from-api/fetch', [ServiceController::class, 'fetchServicesFromApi'])->name('services.import-from-api.fetch');
    Route::post('/services/import-from-api/process', [ServiceController::class, 'importFromApiProcess'])->name('services.import-from-api.process');
    Route::post('/services/fetch-provider-categories', [ServiceController::class, 'fetchProviderCategories'])->name('services.fetch-provider-categories');
    Route::post('/services/sync-from-provider/{provider}', [ServiceController::class, 'syncFromProvider'])->name('services.sync-from-provider');
    Route::post('/services/bulk-delete', [ServiceController::class, 'bulkDelete'])->name('services.bulk-delete');
    Route::post('/services/bulk-update-desc', [ServiceController::class, 'bulkUpdateDesc'])->name('services.bulk-update-desc');
    Route::post('/services/bulk-update-attributes', [ServiceController::class, 'bulkUpdateAttributes'])->name('services.bulk-update-attributes');
    Route::post('/services/move-category', [ServiceController::class, 'moveCategory'])->name('services.move-category');
    Route::put('/services/{service}/attributes', [ServiceController::class, 'updateAttributes'])->name('services.update-attributes');
    Route::post('/services/upload-tag-icon', [ServiceController::class, 'uploadTagIcon'])->name('services.upload-tag-icon');
    Route::post('/services/sync-from-mother', [ServiceController::class, 'syncFromMotherSite'])->name('services.sync-from-mother');
    Route::post('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore');
    Route::resource('services', ServiceController::class);

    // Levels
    Route::get('/levels', [LevelController::class, 'index'])->name('levels.index');
    Route::post('/levels/update-deposit-thresholds', [LevelController::class, 'updateDepositThresholds'])->name('levels.update-deposit-thresholds');
    Route::get('/levels/service/{serviceId}/prices', [LevelController::class, 'showServiceLevelPrices'])->name('levels.service-prices');
    Route::post('/levels/service/{serviceId}/prices', [LevelController::class, 'updateServiceLevelPrices'])->name('levels.update-service-prices');
    Route::get('/levels/default-prices', [LevelController::class, 'showDefaultLevelPrices'])->name('levels.default-prices');
    Route::post('/levels/default-prices', [LevelController::class, 'updateDefaultLevelPrices'])->name('levels.update-default-prices');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{id}/update-status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('/orders/{id}/process-scheduled', [OrderController::class, 'processScheduledOrder'])->name('orders.process-scheduled');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{id}/cancel-repeat', [OrderController::class, 'cancelRepeat'])->name('orders.cancel-repeat');
    Route::post('/orders/{id}/refill', [OrderController::class, 'refill'])->name('orders.refill');
    Route::post('/orders/filter-api-orders', [OrderController::class, 'filterApiOrders'])->name('orders.filter-api-orders');
    Route::delete('/orders/{id}', [OrderController::class, 'destroy'])->name('orders.destroy');

    // Refills
    Route::get('/refills', [RefillController::class, 'index'])->name('refills.index');

    // Users
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    // Đặt các route cụ thể trước route có parameter để tránh conflict
    Route::get('/users/export-emails', [UserController::class, 'exportEmails'])->name('users.export-emails');
    Route::post('/users/logout-all', [UserController::class, 'logoutAll'])->name('users.logout-all');
    Route::post('/users/regenerate-all-api-keys', [UserController::class, 'regenerateAllApiKeys'])->name('users.regenerate-all-api-keys');
    // User Balance Management
    Route::get('/users/add-balance', [UserController::class, 'showAddBalance'])->name('users.add-balance');
    Route::post('/users/add-balance', [UserController::class, 'processAddBalance'])->name('users.process-add-balance');
    Route::get('/users/search-ajax', [UserController::class, 'searchAjax'])->name('users.search-ajax');

    // Routes với parameter
    Route::get('/users/{id}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{id}/balance', [UserController::class, 'updateBalance'])->name('users.update-balance');
    Route::post('/users/{id}/level', [UserController::class, 'updateLevel'])->name('users.update-level');
    Route::post('/users/{id}/toggle-ban', [UserController::class, 'toggleBan'])->name('users.toggle-ban');
    Route::post('/users/{id}/disable-2fa', [UserController::class, 'disable2FA'])->name('users.disable-2fa');
    Route::post('/users/{id}/reset-payment-pin', [UserController::class, 'resetPaymentPin'])->name('users.reset-payment-pin');

    // Currencies
    Route::resource('currencies', CurrencyController::class);

    // Banks
    Route::post('banks/acb-save', [BankController::class, 'saveAcb'])->name('banks.save-acb');
    Route::resource('banks', BankController::class);

    // Card Sources
    Route::resource('card-sources', CardSourceController::class);

    // TRC20 Wallets
    Route::resource('trc20-wallets', Trc20WalletController::class);

    // Deposit Configs
    Route::get('/deposit-configs', [DepositConfigController::class, 'index'])->name('deposit-configs.index');
    Route::post('/deposit-configs', [DepositConfigController::class, 'update'])->name('deposit-configs.update');

    // Deposit Milestones
    Route::resource('deposit-milestones', DepositMilestoneController::class)->except(['show', 'create', 'edit']);

    // Deposits
    Route::get('/deposits', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('/deposits/cards', [DepositController::class, 'cardHistory'])->name('deposits.cards');
    Route::post('/deposits/{id}/update-status', [DepositController::class, 'updateStatus'])->name('deposits.update-status');
    Route::get('/deposits/{id}', [DepositController::class, 'show'])->name('deposits.show');

    // Service Update
    Route::get('/service-update', [ServiceUpdateController::class, 'index'])->name('service-update.index');
    Route::delete('/service-update/clear-all', [ServiceUpdateController::class, 'clearAll'])->name('service-update.clear-all');

    // Affiliate
    Route::get('/affiliate', [AffiliateController::class, 'index'])->name('affiliate.index');
    Route::post('/affiliate/config', [AffiliateController::class, 'updateConfig'])->name('affiliate.config.update');
    Route::get('/affiliate/withdrawals', [AffiliateController::class, 'withdrawals'])->name('affiliate.withdrawals');
    Route::post('/affiliate/withdrawals/{id}/update-status', [AffiliateController::class, 'updateWithdrawalStatus'])->name('affiliate.withdrawals.update-status');

    // Support System
    Route::resource('support-departments', SupportDepartmentController::class);
    Route::resource('support-issues', SupportIssueController::class);
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/update-status', [TicketController::class, 'updateStatus'])->name('tickets.update-status');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::get('/tickets/{ticket}/replies', [TicketController::class, 'getReplies'])->name('tickets.get-replies');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

    // Quick Replies
    Route::get('/quick-replies', [QuickReplyController::class, 'index'])->name('quick-replies.index');
    Route::post('/quick-replies', [QuickReplyController::class, 'store'])->name('quick-replies.store');
    Route::put('/quick-replies/{id}', [QuickReplyController::class, 'update'])->name('quick-replies.update');
    Route::delete('/quick-replies/{id}', [QuickReplyController::class, 'destroy'])->name('quick-replies.destroy');

    // Blocked IPs
    Route::resource('blocked-ips', BlockedIpController::class)->except(['show', 'create', 'edit']);
    Route::post('/blocked-ips/{blockedIp}/unblock', [BlockedIpController::class, 'unblock'])->name('blocked-ips.unblock');

    // Logs
    Route::get('/telegram-logs', [TelegramLogController::class, 'index'])->name('telegram-logs.index');
    Route::get('/zalo-logs', [ZaloLogController::class, 'index'])->name('zalo-logs.index');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('/cashflows', [CashflowController::class, 'index'])->name('cashflows.index');

    // Menus
    Route::resource('menus', MenuController::class)->except(['show', 'create', 'edit']);
    Route::post('/menus/update-order', [MenuController::class, 'updateOrder'])->name('menus.update-order');

    // Child Panel
    Route::get('/child-panel', [ChildPanelController::class, 'index'])->name('child-panel.index');
    Route::post('/child-panel/settings', [ChildPanelController::class, 'updateSettings'])->name('child-panel.update-settings');
    Route::post('/child-panel/{id}/update-status', [ChildPanelController::class, 'updateStatus'])->name('child-panel.update-status');
    Route::get('/child-panel/{id}/login', [ChildPanelController::class, 'loginAsAdmin'])->name('child-panel.login');
    Route::get('/child-panel/{id}/statistics', [ChildPanelController::class, 'statistics'])->name('child-panel.statistics');
    Route::delete('/child-panel/{id}', [ChildPanelController::class, 'destroy'])->name('child-panel.destroy');

    // Blog Posts
    Route::resource('blog-posts', BlogPostController::class);

    // API Tool
    Route::get('/api-tool', [App\Http\Controllers\Admin\ApiToolController::class, 'index'])->name('api-tool.index');
    Route::post('/api-tool/update-key', [App\Http\Controllers\Admin\ApiToolController::class, 'updateKey'])->name('api-tool.update-key');
    Route::get('/api-tool/manual-orders', [App\Http\Controllers\Admin\ApiToolController::class, 'manualOrders'])->name('api-tool.manual-orders');
    Route::post('/api-tool/manual-update', [App\Http\Controllers\Admin\ApiToolController::class, 'manualUpdate'])->name('api-tool.manual-update');

});
