<?php

use App\Http\Controllers\System\InstallController;
use App\Http\Controllers\Client\ApiDocumentationController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Client\TermsController;
use App\Http\Controllers\Client\ClientOrderController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\DepositController;
use App\Http\Controllers\Client\CashflowController;
use App\Http\Controllers\Client\StatisticsController;
use App\Http\Controllers\Client\LevelController;
use App\Http\Controllers\Client\ServiceUpdateController;
use App\Http\Controllers\Client\AffiliateController;
use App\Http\Controllers\Client\RefillController;
use App\Http\Controllers\Client\TicketController;
use App\Http\Controllers\Client\ChildPanelController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ProductOrderController;
use App\Http\Controllers\Client\BlogController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ReferralController;
use App\Http\Controllers\Client\LanguageController;
use App\Http\Controllers\Client\ProxyController;
use App\Http\Controllers\Auth\MasterLoginController;
use App\Http\Middleware\CheckTermsAccepted;
use App\Models\Site;
use Illuminate\Support\Facades\Route;

// Cron routes
require __DIR__ . '/cron.php';

// Install
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'index'])->name('index');
    Route::post('/', [InstallController::class, 'install'])->name('store');
});

// Refresh the CSRF token for long-lived Inertia/Vue sessions.
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
})->name('csrf-token');
// Webhook endpoints (public, no auth required, outside domain middleware to avoid blocking)
Route::post('/webhook/zalo', [WebhookController::class, 'zalo'])->name('webhook.zalo');
Route::post('/webhook/telegram/{site}/{secret}', [WebhookController::class, 'telegram'])->name('webhook.telegram');
Route::post('/resend/webhook', [WebhookController::class, 'resend'])->name('webhook.resend');
Route::get('/charge/callback', [WebhookController::class, 'cardCallback'])->name('card.callback');
Route::post('/charge/callback', [WebhookController::class, 'cardCallback']);
Route::post('/webhook/cryptomus', [DepositController::class, 'cryptomusWebhook'])->name('webhook.cryptomus');

Route::middleware(['domain', 'throttle:global_web'])->group(function () {
    Route::middleware('auth')->prefix('proxy-api')->name('proxy.api.')->group(function () {
        Route::post('/buy', [ProxyController::class, 'buy'])->name('buy');
        Route::get('/order', [ProxyController::class, 'get'])->name('get');
        Route::post('/renew', [ProxyController::class, 'renew'])->name('renew');
        Route::post('/{action}', [ProxyController::class, 'action'])->name('action');
    });
    Route::get('/telegram-feed', [\App\Http\Controllers\Client\TelegramFeedController::class, 'show'])->name('telegram.feed');
    Route::get('/', [LandingController::class, 'index'])->name('landing');
    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    // Terms of Service (public)
    Route::get('/terms', [TermsController::class, 'index'])->name('terms');
    Route::post('/terms/accept', [TermsController::class, 'accept'])->name('terms.accept')->middleware('auth');

    // Referral route
    Route::get('/ref', [ReferralController::class, 'redirect'])->name('ref');

    // Auth routes
    require __DIR__ . '/auth.php';
    Route::get('/auth/master-login', [MasterLoginController::class, 'login'])->name('auth.master-login');

    // Admin routes
    require __DIR__ . '/admin.php';

    // Client routes
    Route::middleware(['auth', CheckTermsAccepted::class])->group(function () {
        Route::post('/client/language', [LanguageController::class, 'change'])->name('client.language.change');
        Route::get('/client/languages', [LanguageController::class, 'getLanguages'])->name('client.languages');
        // Order
        Route::get('/client/order', [ClientOrderController::class, 'index'])->name('client.order');
        Route::get('/client/order/data', [ClientOrderController::class, 'data'])->name('client.order.data');
        Route::get('/client/mass-order', [ClientOrderController::class, 'massIndex'])->name('client.mass-order');
        Route::get('/client/{platform_slug}/{category_id}/order', [ClientOrderController::class, 'index'])->name('client.category_order_slug');
        Route::get('/client/category/{id}', [ClientOrderController::class, 'categoryOrder'])->name('client.category_order');
        Route::get('/service/{platform_slug}', function (\Illuminate\Http\Request $request, $platformSlug) {
            $site = \App\Models\Site::getCurrentSite();
            $user = \Illuminate\Support\Facades\Auth::user();
            $cleanSlug = str_replace('-', ' ', $platformSlug);
            $platform = \App\Models\Platform::where('name', 'like', $cleanSlug)
                ->orWhere('id', $platformSlug)
                ->first();

            $firstCat = $platform?->activeCategories()->first();

            $preloadRes = app(\App\Http\Controllers\Client\ClientOrderController::class)->data($request);
            $preloadData = $preloadRes->getData(true);

            $recentOrders = \App\Models\Order::where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->latest('id')
                ->take(30)
                ->get()
                ->map(fn ($o) => [
                    'id' => $o->id,
                    'code' => $o->code ?? $o->id,
                    'link' => $o->link,
                    'service_id' => $o->service_id,
                    'service_name' => $o->service_name ?? $o->service?->name ?? ('Dịch vụ #' . $o->service_id),
                    'quantity' => (int) $o->quantity,
                    'start_count' => (int) ($o->start_count ?? 0),
                    'remains' => (int) ($o->remains ?? 0),
                    'cost' => (float) ($o->cost ?? $o->payment ?? 0),
                    'status' => $o->status,
                    'created_at' => $o->created_at?->format('d/m/Y H:i:s'),
                ]);

            return \Inertia\Inertia::render('Client/ServiceOrder', [
                'initialPlatformSlug' => $platformSlug,
                'initialServiceSlug' => $firstCat ? \Illuminate\Support\Str::slug($firstCat->name) : null,
                'initialPlatformId' => $platform?->id,
                'initialCategoryId' => $firstCat?->id,
                'preloadedData' => $preloadData['preloadedData'] ?? null,
                'userStats' => $preloadData['stats'] ?? null,
                'recentOrders' => $recentOrders,
                'alertEnabled' => (bool) ($site?->alert_notification_enabled ?? false),
                'alertContent' => $site?->alert_notification ?? '',
                'displayBalance' => number_format($user?->balance ?? 0) . ' đ',
            ]);
        })->name('client.service.platform');
        Route::get('/service/{platform_slug}/{service_slug}', function (\Illuminate\Http\Request $request, $platformSlug, $serviceSlug) {
            $site = \App\Models\Site::getCurrentSite();
            $user = \Illuminate\Support\Facades\Auth::user();
            $cleanPlatformSlug = str_replace('-', ' ', $platformSlug);
            $platform = \App\Models\Platform::all()->first(function ($p) use ($platformSlug, $cleanPlatformSlug) {
                return \Illuminate\Support\Str::slug($p->name) === $platformSlug
                    || (string) $p->id === (string) $platformSlug
                    || mb_strtolower($p->name) === mb_strtolower($cleanPlatformSlug);
            });

            // Match category by slug, ID, or name
            $allCats = \App\Models\Category::when($platform, fn($q) => $q->where('platform_id', $platform->id))->get();
            if ($allCats->isEmpty()) {
                $allCats = \App\Models\Category::all();
            }

            $category = $allCats->first(function ($c) use ($serviceSlug) {
                return \Illuminate\Support\Str::slug($c->name) === $serviceSlug || (string) $c->id === (string) $serviceSlug;
            });

            if (!$category) {
                $cleanServiceSlug = str_replace('-', ' ', $serviceSlug);
                $category = $allCats->first(function ($c) use ($cleanServiceSlug) {
                    return stripos($c->name, $cleanServiceSlug) !== false;
                });
            }

            if (!$category && $platform) {
                $category = $platform->activeCategories()->first();
            }

            if ($category && !$platform) {
                $platform = $category->platform;
            }

            $preloadRes = app(\App\Http\Controllers\Client\ClientOrderController::class)->data($request);
            $preloadData = $preloadRes->getData(true);

            $recentOrders = \App\Models\Order::where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->latest('id')
                ->take(30)
                ->get()
                ->map(fn ($o) => [
                    'id' => $o->id,
                    'code' => $o->code ?? $o->id,
                    'link' => $o->link,
                    'service_id' => $o->service_id,
                    'service_name' => $o->service_name ?? $o->service?->name ?? ('Dịch vụ #' . $o->service_id),
                    'quantity' => (int) $o->quantity,
                    'start_count' => (int) ($o->start_count ?? 0),
                    'remains' => (int) ($o->remains ?? 0),
                    'cost' => (float) ($o->cost ?? $o->payment ?? 0),
                    'status' => $o->status,
                    'created_at' => $o->created_at?->format('d/m/Y H:i:s'),
                ]);

            return \Inertia\Inertia::render('Client/ServiceOrder', [
                'initialPlatformSlug' => $platformSlug,
                'initialServiceSlug' => $serviceSlug,
                'initialPlatformId' => $platform?->id,
                'initialCategoryId' => $category?->id,
                'preloadedData' => $preloadData['preloadedData'] ?? null,
                'userStats' => $preloadData['stats'] ?? null,
                'recentOrders' => $recentOrders,
                'alertEnabled' => (bool) ($site?->alert_notification_enabled ?? false),
                'alertContent' => $site?->alert_notification ?? '',
                'displayBalance' => number_format($user?->balance ?? 0) . ' đ',
            ]);
        })->name('client.service.item');
        Route::post('/client/order/store', [ClientOrderController::class, 'submitOrder'])->name('api.v2.orders.store');
        Route::post('/client/set-currency', [ClientOrderController::class, 'setCurrency'])->name('client.set-currency');

        // Products
        Route::get('/client/products', [ProductController::class, 'index'])->name('client.products.index');
        Route::get('/client/products/{slug}', [ProductController::class, 'showCategory'])->name('client.products.view');
        Route::post('/client/products/order', [ProductOrderController::class, 'store'])->name('client.products.order');
        Route::get('/client/product-orders', [ProductOrderController::class, 'index'])->name('client.product-orders.index');
        Route::get('/client/product-orders/{order}', [ProductOrderController::class, 'show'])->name('client.product-orders.show');

        // Orders
        Route::get('/client/orders', [OrderController::class, 'index'])->name('client.orders');
        Route::post('/client/orders/cancel-repeat', [OrderController::class, 'cancelRepeat'])->name('client.orders.cancel-repeat');
        // Refills
        Route::get('/client/refills', [RefillController::class, 'index'])->name('client.refills');

        // Deposit
        Route::get('/client/deposit', [DepositController::class, 'index'])->name('client.deposit.index');
        Route::post('/client/deposit', [DepositController::class, 'store'])->name('client.deposit.store');
        Route::post('/client/deposit/card', [DepositController::class, 'storeCard'])->name('client.deposit.card');
        Route::post('/client/deposit/binance', [DepositController::class, 'storeBinance'])->name('client.deposit.binance');        Route::post('/client/deposit/{id}/binance/verify', [DepositController::class, 'verifyBinance'])->name('client.deposit.binance.verify')->middleware('throttle:5,1');
        Route::post('/client/deposit/trc20', [DepositController::class, 'storeTrc20'])->name('client.deposit.trc20');
        Route::post('/client/deposit/paypal', [DepositController::class, 'storePayPal'])->name('client.deposit.paypal')->middleware('throttle:5,1');
        Route::post('/client/deposit/cryptomus', [DepositController::class, 'storeCryptomus'])->name('client.deposit.cryptomus')->middleware('throttle:5,1');
        Route::get('/client/deposit/paypal/return', [DepositController::class, 'payPalReturn'])->name('client.deposit.paypal.return')->middleware('throttle:10,1');
        Route::get('/client/deposit/paypal/cancel', [DepositController::class, 'payPalCancel'])->name('client.deposit.paypal.cancel')->middleware('throttle:10,1');
        Route::get('/client/deposit/{id}', [DepositController::class, 'show'])->name('client.deposit.show');
        Route::get('/client/deposit/{id}/invoice', [DepositController::class, 'invoice'])->name('client.deposit.invoice');
        Route::get('/client/deposit/{id}/check-status', [DepositController::class, 'checkStatus'])->name('client.deposit.check-status');
        Route::post('/client/deposit/{id}/cancel', [DepositController::class, 'cancel'])->name('client.deposit.cancel');

        // Cashflow
        Route::get('/client/cashflow', [CashflowController::class, 'index'])->name('client.cashflow');

        // Statistics
        Route::get('/client/statistics', [StatisticsController::class, 'index'])->name('client.statistics');

        // Profile
        Route::get('/client/account', [ProfileController::class, 'index'])->name('client.account');
        Route::post('/client/account/update-info', [ProfileController::class, 'updateInfo'])->name('client.account.update-info')->middleware('throttle:account_action');
        Route::post('/client/account/update-birthday', [ProfileController::class, 'updateBirthday'])->name('client.account.update-birthday')->middleware('throttle:account_action');
        Route::post('/client/account/update-avatar', [ProfileController::class, 'updateAvatar'])->name('client.account.update-avatar')->middleware('throttle:account_action');
        Route::post('/client/account/change-password', [ProfileController::class, 'changePassword'])->name('client.account.change-password')->middleware('throttle:account_action');
        Route::post('/client/account/generate-2fa', [ProfileController::class, 'generate2FA'])->name('client.account.generate-2fa')->middleware('throttle:account_action');
        Route::post('/client/account/enable-2fa', [ProfileController::class, 'enable2FA'])->name('client.account.enable-2fa')->middleware('throttle:account_action');
        Route::post('/client/account/disable-2fa', [ProfileController::class, 'disable2FA'])->name('client.account.disable-2fa')->middleware('throttle:account_action');
        Route::post('/client/account/telegram/link', [ProfileController::class, 'createTelegramLink'])->name('client.account.telegram.link')->middleware('throttle:account_action');
        Route::get('/client/account/telegram/status', [ProfileController::class, 'telegramStatus'])->name('client.account.telegram.status')->middleware('throttle:30,1');
        Route::post('/client/account/telegram/unlink', [ProfileController::class, 'unlinkTelegram'])->name('client.account.telegram.unlink')->middleware('throttle:account_action');
        Route::post('/client/account/telegram/send-otp', [ProfileController::class, 'sendTelegramOtp'])->name('client.account.telegram.send-otp')->middleware('throttle:3,1');
        Route::post('/client/account/set-payment-pin', [ProfileController::class, 'setPaymentPin'])->name('client.account.set-payment-pin')->middleware('throttle:account_action');
        Route::post('/client/account/regenerate-api-key', [ProfileController::class, 'regenerateApiKey'])->name('client.account.regenerate-api-key')->middleware('throttle:account_action');
        Route::post('/client/account/passkeys/options', [\App\Http\Controllers\Client\PasskeyController::class, 'options'])->name('client.account.passkeys.options')->middleware('throttle:account_action');
        Route::post('/client/account/passkeys', [\App\Http\Controllers\Client\PasskeyController::class, 'store'])->name('client.account.passkeys.store')->middleware('throttle:account_action');
        Route::get('/client/account/passkeys/list', [\App\Http\Controllers\Client\PasskeyController::class, 'index'])->name('client.account.passkeys.index');
        Route::delete('/client/account/passkeys/{passkey}', [\App\Http\Controllers\Client\PasskeyController::class, 'destroy'])->name('client.account.passkeys.destroy')->middleware('throttle:account_action');


        // Levels
        Route::get('/client/levels', [LevelController::class, 'index'])->name('client.levels');
        Route::post('/client/levels/upgrade', [LevelController::class, 'upgrade'])->name('client.levels.upgrade');

        // Service Update
        Route::get('/client/service-update', [ServiceUpdateController::class, 'index'])->name('client.service-update');

        // Affiliate
        Route::get('/client/affiliate', [AffiliateController::class, 'index'])->name('client.affiliate');
        Route::post('/client/affiliate/withdraw', [AffiliateController::class, 'withdraw'])->name('client.affiliate.withdraw');
        Route::post('/client/affiliate/track-click', [AffiliateController::class, 'trackClick'])->name('client.affiliate.track-click');

        // Tickets
        Route::get('/client/tickets', [TicketController::class, 'index'])->name('client.tickets.index');
        Route::get('/client/tickets/create', [TicketController::class, 'create'])->name('client.tickets.create');
        Route::get('/client/tickets/get-issues', [TicketController::class, 'getIssues'])->name('client.tickets.get-issues');
        Route::post('/client/tickets', [TicketController::class, 'store'])->name('client.tickets.store');
        Route::get('/client/tickets/{ticket}', [TicketController::class, 'show'])->name('client.tickets.show');
        Route::post('/client/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('client.tickets.reply');
        Route::get('/client/tickets/{ticket}/replies', [TicketController::class, 'getReplies'])->name('client.tickets.get-replies');


        // Child Panel
        Route::get('/client/child-panel', [ChildPanelController::class, 'index'])->name('client.child-panel.index');
        Route::get('/client/child-panel/create', [ChildPanelController::class, 'create'])->name('client.child-panel.create');
        Route::post('/client/child-panel/check-domain', [ChildPanelController::class, 'checkDomain'])->name('client.child-panel.check-domain');
        Route::post('/client/child-panel', [ChildPanelController::class, 'store'])->name('client.child-panel.store');
        Route::post('/client/child-panel/{id}/renew', [ChildPanelController::class, 'renew'])->name('client.child-panel.renew');
        Route::post('/client/child-panel/{id}/sync', [ChildPanelController::class, 'syncStatus'])->name('client.child-panel.sync');
        Route::post('/client/child-panel/{id}/get-ns', [ChildPanelController::class, 'getNS'])->name('client.child-panel.get-ns');

        // API Documentation
        Route::get('/client/api', [ApiDocumentationController::class, 'index'])->name('api.documentation');
        Route::get('/client/api/products', [ApiDocumentationController::class, 'productsApi'])->name('api.documentation.products');
        Route::post('/client/api/save-whitelist', [ApiDocumentationController::class, 'saveApiWhitelist'])->name('api.documentation.save-whitelist');
    });

    // Admin API v2 (No /api/ prefix)
    Route::prefix('adminapi/v2')->middleware(['admin.api.auth'])->group(function () {
        // Orders
        Route::get('/orders', [App\Http\Controllers\Api\AdminApiController::class, 'getOrders']);
        Route::post('/orders/pull', [App\Http\Controllers\Api\AdminApiController::class, 'pullOrders']);
        Route::post('/orders/status', [App\Http\Controllers\Api\AdminApiController::class, 'updateStatus']);
        Route::post('/orders/edit-link', [App\Http\Controllers\Api\AdminApiController::class, 'editLink']);
        
        // Users
        Route::get('/users', [App\Http\Controllers\Api\AdminApiController::class, 'getUsers']);
        Route::post('/users/balance', [App\Http\Controllers\Api\AdminApiController::class, 'updateBalance']);
        
        // Payments
        Route::get('/payments', [App\Http\Controllers\Api\AdminApiController::class, 'getPayments']);
        Route::post('/payments/add', [App\Http\Controllers\Api\AdminApiController::class, 'addPayment']);
    });
});
