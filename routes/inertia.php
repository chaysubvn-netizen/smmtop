<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Client\ClientOrderController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\StatisticsController;
use App\Http\Controllers\Client\DepositController;
use App\Http\Controllers\Client\CashflowController;
use App\Http\Controllers\Client\RefillController;
use App\Http\Controllers\Client\LevelController;
use App\Http\Controllers\Client\ServiceUpdateController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\AffiliateController;
use App\Http\Controllers\Client\TicketController;
use App\Http\Controllers\Client\ChildPanelController;
use App\Http\Controllers\Client\ProductController as ClientProductController;
use App\Http\Controllers\Client\ProductOrderController;
use App\Http\Controllers\Client\TermsController;
use App\Http\Middleware\CheckTermsAccepted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\View\Landing\LandingViewDataBuilder;

$safeAuthData = static function ($view): array {
    $data = $view->getData();
    unset($data['site']);
    if (isset($data['referrer'])) {
        $data['referrer'] = $data['referrer']?->only(['id', 'username']);
    }
    return $data;
};

Route::middleware(['web', 'domain', 'throttle:global_web'])->group(function () use ($safeAuthData) {
    Route::get('/errors/404', fn () => Inertia::render('Errors/NotFound'))->name('errors.404');
    Route::get('/404', fn () => Inertia::render('Errors/NotFound'))->name('errors.404.page');
    Route::get('/errors/500', fn () => Inertia::render('Errors/ServerError'))->name('errors.500');
    Route::get('/proxy', fn () => Inertia::render('Proxy/ClientBuy', [
        'siteName' => optional(\App\Models\Site::getCurrentSite())->site_name ?: config('app.name'),
        'routes' => ['login' => route('login'), 'register' => route('register')],
        'proxies' => \App\Models\Proxy::where('status', 'active')->orderBy('type')->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id, 'productCode' => $p->productCode, 'name' => $p->name,
            'price' => (float) $p->price, 'type' => $p->type, 'remark' => $p->remark,
        ])->values(),
    ]))->middleware('auth')->name('proxy.index');
    Route::get('/proxy/history', fn () => Inertia::render('Proxy/ClientHistory', [
        'siteName' => optional(\App\Models\Site::getCurrentSite())->site_name ?: config('app.name'),
        'routes' => ['login' => route('login'), 'register' => route('register')],
    ]))->middleware('auth')->name('proxy.history');
    Route::get('/', [LandingController::class, 'index'])->name('landing');
    Route::get('/api', function (Request $request) {
        $site = $request->attributes->get('site') ?? \App\Models\Site::getCurrentSite();
        abort_unless($site, 404);
        $landing = (new LandingViewDataBuilder())->build($site, $request);

        return Inertia::render('Api', [
            'apiUrl' => url('/api/v2'),
            'apiKey' => Auth::user()?->api_key,
            'siteName' => $landing['siteName'],
            'logoUrl' => $landing['logoUrl'],
            'auth' => $landing['auth'],
            'routes' => $landing['routes'],
        ]);
    })->name('api.public');
    Route::get('/auth/login', function (Request $request) use ($safeAuthData) {
        $response = app(AuthController::class)->showLoginForm($request);
        return $response instanceof \Illuminate\View\View
            ? Inertia::render('Auth/Login', $safeAuthData($response)) : $response;
    })->name('login');

    Route::get('/auth/register', function (Request $request) use ($safeAuthData) {
        $response = app(AuthController::class)->showRegisterForm($request);
        return $response instanceof \Illuminate\View\View
            ? Inertia::render('Auth/Register', $safeAuthData($response)) : $response;
    })->name('register');

    Route::get('/password/forgot', function (Request $request) use ($safeAuthData) {
        $response = app(AuthController::class)->showForgotPasswordForm($request);
        return $response instanceof \Illuminate\View\View
            ? Inertia::render('Auth/ForgotPassword', $safeAuthData($response)) : $response;
    })->name('password.forgot');

    Route::get('/password/reset/{token}', function (Request $request, string $token) use ($safeAuthData) {
        $response = app(AuthController::class)->showResetPasswordForm($request, $token);
        return $response instanceof \Illuminate\View\View
            ? Inertia::render('Auth/ResetPassword', $safeAuthData($response)) : $response;
    })->name('password.reset');
    Route::get('/terms', function (Request $request) {
        $legacy = app(TermsController::class)->index($request);
        $data = $legacy->getData();
        return Inertia::render('Client/Terms', [
            'siteName' => $data['site']?->site_name,
            'content' => $data['site']?->terms_of_service
                ? \App\Helpers\HtmlSanitizer::sanitizeForDisplay($data['site']->terms_of_service)
                : null,
            'mustAccept' => (bool) $data['mustAccept'],
            'hasAccepted' => (bool) $data['hasAccepted'],
            'acceptedAt' => $data['user']?->terms_accepted_at?->format('d/m/Y H:i:s'),
            'authenticated' => (bool) $data['user'],
        ]);
    })->name('terms');
});

Route::middleware(['web', 'domain', 'throttle:global_web', 'auth', CheckTermsAccepted::class])->group(function () {
    Route::get('/client/proxy', fn () => redirect()->route('proxy.index'))->name('client.proxy');
    Route::get('/client/deposit', function (Request $request) {
        $legacy = app(DepositController::class)->index(app(\App\Services\PayPalService::class), app(\App\Services\CryptomusService::class));
        if (!$legacy instanceof \Illuminate\View\View) {
            return $legacy;
        }
        $data = $legacy->getData();
        unset($data['site']);
        return Inertia::render('Client/Deposit', $data);
    })->name('client.deposit.index');
    Route::get('/client/cashflow', function (Request $request) {
        $legacy = app(CashflowController::class)->index($request);
        $data = $legacy->getData();
        $currency = $data['selectedCurrency'];

        return Inertia::render('Client/Cashflow', [
            'cashflows' => $data['cashflows'],
            'summary' => $data['summary'],
            'currency' => $currency ? [
                'code' => $currency->code,
                'symbol' => $currency->symbol,
                'decimal_places' => $currency->decimal_places,
            ] : null,
            'filters' => [
                'type' => $request->get('type', ''),
                'search' => $request->get('search', ''),
                'date_from' => $request->get('date_from', ''),
                'date_to' => $request->get('date_to', ''),
                'per_page' => (int) $request->get('per_page', 20),
            ],
            'types' => [
                ['value' => 'deposit', 'label' => 'Náº¡p tiá»n'],
                ['value' => 'order', 'label' => 'Äáº·t hÃ ng'],
                ['value' => 'refund', 'label' => 'HoÃ n tiá»n Ä‘Æ¡n hÃ ng'],
                ['value' => 'product_order', 'label' => 'Mua sáº£n pháº©m'],
                ['value' => 'product_refund', 'label' => 'HoÃ n tiá»n sáº£n pháº©m'],
                ['value' => 'birthday_gift', 'label' => 'QuÃƒÂ  sinh nhÃ¡ÂºÂ­t'],
                ['value' => 'manual', 'label' => 'Äiá»u chá»‰nh thá»§ cÃ´ng'],
                ['value' => 'initial', 'label' => 'TÃ¡ÂºÂ¡o tÃƒÂ i khoÃ¡ÂºÂ£n'],
            ],
        ]);
    })->name('client.cashflow');
    Route::get('/client/statistics', function (Request $request) {
        $legacy = app(StatisticsController::class)->index($request);
        $data = $legacy->getData();
        if (isset($data['recentOrders']) && $data['recentOrders'] instanceof \Illuminate\Support\Collection) {
            $data['recentOrders']->each(fn ($order) => $order->makeHidden(['provider_id', 'base_rate', 'base_cost', 'api_order_id', 'api_data', 'api_response']));
        }
        unset($data['site']);
        return Inertia::render('Client/Dashboard', $data);
    })->name('client.statistics');
    Route::get('/client/order', function (Request $request) {
        $legacy = app(ClientOrderController::class)->index($request);
        $data = $legacy->getData();
        unset($data['site'], $data['user']);
        $data['recentOrders'] = \App\Models\Order::where('user_id', \Illuminate\Support\Facades\Auth::id())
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
        return Inertia::render('Client/NewOrder', $data);
    })->name('client.order');
    Route::get('/client/mass-order', function () {
        $legacy = app(ClientOrderController::class)->massIndex();
        $data = $legacy->getData();
        unset($data['site'], $data['user']);
        return Inertia::render('Client/MassOrder', $data);
    })->name('client.mass-order');
    Route::get('/client/levels', function (Request $request) {
        $legacy = app(LevelController::class)->index($request);
        $data = $legacy->getData();
        unset($data['site']);
        return Inertia::render('Client/Levels', $data);
    })->name('client.levels');
    Route::get('/client/refills', function (Request $request) {
        $legacy = app(RefillController::class)->index($request);
        $data = $legacy->getData();
        if (isset($data['refills']) && $data['refills'] instanceof \Illuminate\Pagination\AbstractPaginator) {
            $data['refills']->getCollection()->each(function ($refill) {
                $refill->makeHidden(['api_response']);
                if ($refill->relationLoaded('order') && $refill->order) {
                    $refill->order->unsetRelation('provider');
                    $refill->order->makeHidden(['provider_id', 'base_rate', 'base_cost', 'api_order_id', 'api_data', 'api_response']);
                }
            });
        }
        unset($data['site']);
        return Inertia::render('Client/Refills', $data);
    })->name('client.refills');
    Route::get('/client/service-update', function (Request $request) {
        $legacy = app(ServiceUpdateController::class)->index($request);
        $data = $legacy->getData();
        if (isset($data['logs']) && $data['logs'] instanceof \Illuminate\Pagination\AbstractPaginator) {
            $data['logs']->getCollection()->each(function ($log) {
                $log->unsetRelation('provider');
                $log->unsetRelation('service');
                $log->makeHidden(['provider_id', 'old_data', 'new_data']);
            });
        }
        unset($data['site']);
        return Inertia::render('Client/ServiceUpdate', $data);
    })->name('client.service-update');    Route::get('/client/account', function () {
        $legacy = app(ProfileController::class)->index();
        $data = $legacy->getData();
        $data['activities'] = $data['activities']->map(function ($activity) {
            return array_merge($activity->toArray(), [
                'activity_type_label' => $activity->activity_type_label,
                'activity_icon' => $activity->activity_icon,
                'activity_color' => $activity->activity_color,
                'device_label' => $activity->device_label,
                'device_icon' => $activity->device_icon,
            ]);
        })->values();
        $data['passkeys'] = $data['passkeys']->map(fn ($passkey) => [
            'id' => $passkey->id,
            'name' => $passkey->name,
            'created_at' => $passkey->created_at,
        ])->values();
        return Inertia::render('Client/Account', $data);
    })->name('client.account');
    Route::get('/client/orders', function (Request $request) {
        $legacy = app(OrderController::class)->index($request);
        $data = $legacy->getData();

        $data['orders']->getCollection()->each(function ($order) {
            $order->unsetRelation('provider');
            $order->makeHidden(['provider_id', 'base_rate', 'base_cost', 'api_order_id', 'api_data', 'api_response']);
        });

        return Inertia::render('Client/Orders', [
            'orders' => $data['orders'],
            'stats' => $data['stats'],
            'totalPaidLabel' => $data['totalPaidLabel'],
            'status' => $data['status'],
            'platformId' => $data['platformId'],
            'serviceId' => $data['serviceId'],
            'perPage' => $data['perPage'],
            'sortBy' => $data['sortBy'],
            'sortOrder' => $data['sortOrder'],
            'platformServicesData' => $data['platformServicesData'],
        ]);
    })->name('client.orders');
    Route::get('/client/affiliate', function (Request $request) {
        $legacy = app(AffiliateController::class)->index($request);
        $data = $legacy->getData();

        $data['user'] = $data['user']->only([
            'id', 'username', 'name', 'referral_code',
        ]);
        $data['config'] = $data['config']->only([
            'is_enabled', 'deposit_commission_percent',
            'first_deposit_commission_percent', 'first_deposit_max',
            'min_withdraw_amount', 'withdraw_methods', 'note',
        ]);
        $data['selectedCurrency'] = $data['selectedCurrency']?->only([
            'code', 'symbol', 'rate_to_vnd', 'decimal_places',
        ]);
        $data['referrals'] = $data['referrals']->map(fn ($referral) => [
            'id' => $referral->id,
            'username' => $referral->username,
            'name' => $referral->name,
            'email' => $referral->email,
            'total_commission' => (int) $referral->total_commission,
            'commission_count' => (int) $referral->commission_count,
            'created_at' => $referral->created_at?->format('d/m/Y'),
        ])->values();
        $data['commissions']->getCollection()->transform(fn ($commission) => [
            'id' => $commission->id,
            'member' => $commission->referredUser?->username
                ?: $commission->referredUser?->name,
            'amount' => (int) $commission->amount,
            'type' => $commission->type,
            'note' => $commission->note,
            'created_at' => $commission->created_at?->format('d/m/Y H:i'),
        ]);
        $data['withdrawals']->getCollection()->transform(fn ($withdrawal) => [
            'id' => $withdrawal->id,
            'transaction_id' => $withdrawal->transaction_id,
            'amount' => (int) $withdrawal->amount,
            'type' => $withdrawal->type,
            'bank_name' => $withdrawal->bank_name,
            'account_number' => $withdrawal->account_number,
            'account_name' => $withdrawal->account_name,
            'status' => $withdrawal->status,
            'status_text' => $withdrawal->status_text,
            'reason' => $withdrawal->reason,
            'created_at' => $withdrawal->created_at?->format('d/m/Y H:i'),
        ]);

        unset($data['site']);
        return Inertia::render('Client/Affiliate', $data);
    })->name('client.affiliate');
    Route::get('/client/tickets', function (Request $request) {
        $legacy = app(TicketController::class)->index($request);
        $data = $legacy->getData();
        $data['tickets']->getCollection()->transform(fn ($ticket) => [
            'id' => $ticket->id, 'ticket_number' => $ticket->ticket_number,
            'title' => $ticket->title, 'department' => $ticket->department?->name,
            'issue' => $ticket->issue?->name, 'priority' => $ticket->priority,
            'status' => $ticket->status,
            'created_at' => $ticket->created_at?->format('d/m/Y H:i'),
        ]);
        unset($data['site']);
        return Inertia::render('Client/Tickets/Index', $data);
    })->name('client.tickets.index');
    Route::get('/client/tickets/create', function () {
        $legacy = app(TicketController::class)->create();
        $data = $legacy->getData();
        $data['departments'] = $data['departments']->map->only(['id', 'name'])->values();
        $data['user'] = Auth::user()->only(['name', 'email', 'phone']);
        unset($data['site']);
        return Inertia::render('Client/Tickets/Create', $data);
    })->name('client.tickets.create');
    Route::get('/client/tickets/{ticket}', function (\App\Models\Ticket $ticket) {
        $legacy = app(TicketController::class)->show($ticket);
        $model = $legacy->getData()['ticket'];
        return Inertia::render('Client/Tickets/Show', ['ticket' => [
            'id' => $model->id, 'ticket_number' => $model->ticket_number,
            'title' => $model->title, 'content' => $model->content,
            'department' => $model->department?->name,
            'issue' => $model->issue?->name, 'priority' => $model->priority,
            'status' => $model->status,
            'created_at' => $model->created_at?->format('d/m/Y H:i'),
            'attachments' => $model->attachments->map(fn ($file) => [
                'id' => $file->id, 'name' => $file->file_name,
                'url' => asset($file->file_path),
            ])->values(),
            'replies' => $model->replies->map(fn ($reply) => [
                'id' => $reply->id, 'message' => $reply->message,
                'is_admin' => (bool) $reply->is_admin,
                'sender' => $reply->is_admin ? 'Há»— trá»£ viÃªn' : 'Báº¡n',
                'read_at' => (bool) $reply->read_at,
                'created_at' => $reply->created_at?->format('d/m/Y H:i'),
            ])->values(),
        ]]);
    })->name('client.tickets.show');
    Route::get('/client/child-panel', function (Request $request) {
        $legacy = app(ChildPanelController::class)->index($request);
        $data = $legacy->getData();
        $panels = $data['panels'];
        if ($panels instanceof \Illuminate\Pagination\AbstractPaginator) {
            $panels->getCollection()->transform(fn ($panel) => [
                'id' => $panel->id, 'domain' => $panel->domain,
                'status' => $panel->status, 'cloudflare_status' => $panel->cloudflare_status,
                'expires_at' => $panel->expires_at?->format('d/m/Y H:i'),
                'days_remaining' => $panel->days_remaining,
                'monthly_price' => (int) $panel->monthly_price,
                'nameserver1' => $panel->nameserver1, 'nameserver2' => $panel->nameserver2,
                'created_at' => $panel->created_at?->format('d/m/Y H:i'),
            ]);
        }
        return Inertia::render('Client/ChildPanel/Index', [
            'enabled' => (bool) ($data['site']?->child_panel_enabled),
            'monthlyPrice' => (int) (($data['mainSite'] ?? null)?->child_panel_monthly_price ?? 100000),
            'panels' => $panels,
            'search' => $data['search'] ?? '', 'status' => $data['status'] ?? 'all',
            'perPage' => $data['perPage'] ?? 10,
        ]);
    })->name('client.child-panel.index');
    Route::get('/client/child-panel/create', function () {
        $legacy = app(ChildPanelController::class)->create();
        if (!$legacy instanceof \Illuminate\View\View) return $legacy;
        $data = $legacy->getData();
        return Inertia::render('Client/ChildPanel/Create', [
            'monthlyPrice' => (int) ($data['mainSite']?->child_panel_monthly_price ?? 100000),
            'balance' => (int) (Auth::user()->balance ?? 0),
        ]);
    })->name('client.child-panel.create');
    Route::get('/client/products', function (Request $request) {
        $legacy = app(ClientProductController::class)->index($request);
        $data = $legacy->getData();
        $data['selectedCurrency'] = $data['selectedCurrency']?->only([
            'code', 'symbol', 'symbol_left', 'symbol_right', 'rate_to_vnd', 'decimal_places',
        ]);
        unset($data['site']);
        return Inertia::render('Client/Products/Index', $data);
    })->name('client.products.index');
    Route::get('/client/products/{slug}', function (string $slug) {
        $legacy = app(ClientProductController::class)->showCategory($slug);
        $data = $legacy->getData();
        $cat = $data['category'];
        $data['category'] = [
            'id' => $cat->id,
            'name' => $cat->name,
            'slug' => $cat->slug,
            'description' => $cat->description,
            'icon' => $cat->icon ? asset($cat->icon) : null,
        ];
        $data['products'] = $data['products']->map(function ($product) {
            $attrs = $product->attributes ?? [];
            return [
                'id' => $product->id,
                'name' => $product->name,
                'duration_label' => $attrs['duration_label'] ?? '',
                'short_description' => $attrs['short_description'] ?? '',
                'input_prompt' => $attrs['input_prompt'] ?? '',
                'show_input' => isset($attrs['show_input']) ? (bool) $attrs['show_input'] : true,
                'description' => $product->description ? \App\Helpers\HtmlSanitizer::sanitizeForDisplay($product->description) : null,
                'content' => $product->content ? \App\Helpers\HtmlSanitizer::sanitizeForDisplay($product->content) : null,
                'image' => $product->image ? asset($product->image) : null,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'display_price_number' => (float) $product->display_price_number,
                'delivery_type' => $product->delivery_type,
                'available_stock' => (int) $product->available_stock,
                'display_stock_text' => $product->display_stock_text,
                'is_featured' => (bool) $product->is_featured,
            ];
        })->values();
        $data['defaultProductId'] = $data['defaultProduct']?->id;
        $data['user'] = $data['user']->only(['balance']);
        $data['selectedCurrency'] = $data['selectedCurrency']?->only([
            'code', 'symbol', 'symbol_left', 'symbol_right', 'rate_to_vnd', 'decimal_places',
        ]);
        unset($data['defaultProduct'], $data['otherProducts'], $data['site']);
        return Inertia::render('Client/Products/Show', $data);
    })->name('client.products.view');
    Route::get('/client/product-orders', function (Request $request) {
        $legacy = app(ProductOrderController::class)->index($request);
        $data = $legacy->getData();
        $site = \App\Models\Site::getCurrentSite() ?? \App\Models\Site::first();
        $adminUser = \App\Models\User::where('role', 'admin')->first();

        // Real Telegram from site or admin user
        $tgRaw = trim((string) ($site?->admin_telegram ?: ($adminUser?->username ?: 'quyetcoder2k3')));
        $tgClean = ltrim(trim(str_replace(['https://t.me/', 'http://t.me/'], '', $tgRaw)), '@');
        $tgUrl = $tgClean ? "https://t.me/{$tgClean}" : 'https://t.me/quyetcoder2k3';
        $tgHandle = $tgClean ? "@{$tgClean}" : '@quyetcoder2k3';

        // Real Zalo from site or admin phone
        $zaloRaw = trim((string) ($site?->admin_zalo ?: ($site?->admin_phone ?: ($adminUser?->phone ?: '0395046244'))));
        $zaloDigits = preg_replace('/[^0-9]/', '', $zaloRaw);
        $zaloUrl = $zaloDigits ? "https://zalo.me/{$zaloDigits}" : (str_starts_with($zaloRaw, 'http') ? $zaloRaw : "https://zalo.me/{$zaloRaw}");
        $zaloSub = $zaloDigits ?: 'Nhắn tin';

        // Real Facebook or Hotline
        $fbRaw = trim((string) ($site?->admin_facebook ?? ''));
        $fbUrl = $fbRaw ? (str_starts_with($fbRaw, 'http') ? $fbRaw : "https://facebook.com/" . ltrim($fbRaw, '/')) : ($site?->admin_phone ? 'tel:' . $site->admin_phone : $zaloUrl);
        $fbTitle = $fbRaw ? 'Fanpage' : 'Hotline';
        $fbSub = $fbRaw ? 'Messenger' : ($site?->admin_phone ?: '0395046244');

        $tz = 'Asia/Ho_Chi_Minh';

        $data['orders']->getCollection()->transform(function ($order) use ($tgUrl, $tgHandle, $zaloUrl, $zaloSub, $fbUrl, $fbTitle, $fbSub, $tz) {
            $product = $order->product;
            $attrs = $product?->attributes ?? [];
            $duration = $attrs['duration_label'] ?? '';
            $productName = $order->product_name ?: ($product?->name ?? 'Sản phẩm');
            $displayTitle = $duration && !str_contains($productName, "($duration)")
                ? "{$productName} ({$duration})"
                : $productName;

            $image = null;
            if ($product?->image) {
                $image = str_starts_with($product->image, 'http') ? $product->image : asset($product->image);
            } elseif ($product?->category?->icon) {
                $image = str_starts_with($product->category->icon, 'http') ? $product->category->icon : asset($product->category->icon);
            }

            $createdAt = $order->created_at?->timezone($tz)->format('H:i - d/m/Y') ?: $order->created_at_formatted;
            $createdAtShort = $order->created_at?->timezone($tz)->format('H:i d/m/y') ?: $createdAt;
            $completedAt = $order->status === 'completed'
                ? ($order->updated_at?->timezone($tz)->format('H:i - d/m/Y') ?: $createdAt)
                : null;

            return [
                'id' => $order->id,
                'product_name' => $productName,
                'display_title' => $displayTitle,
                'short_description' => $attrs['short_description'] ?? ($product?->description ? strip_tags($product->description) : ''),
                'product_image' => $image,
                'category_name' => $order->category_name,
                'quantity' => (int) $order->quantity,
                'total_price_formatted' => $order->total_price_formatted,
                'total_price' => (float) $order->total_price,
                'status' => $order->status,
                'created_at' => $createdAt,
                'created_at_short' => $createdAtShort,
                'processing_at' => $createdAt,
                'completed_at' => $completedAt,
                'contact_info' => $order->contact_info,
                'delivery_note' => $order->delivery_note,
                'account_display_text' => $order->productItem ? ($order->productItem->username . '|' . $order->productItem->password . ($order->productItem->two_factor ? '|' . $order->productItem->two_factor : '')) : '',
                'has_product_item' => (bool) ($order->product_item_id && $order->productItem),
                'has_tut' => ($attrs['product_type'] ?? null) === 'tut' && !empty($attrs['tut_content']),
                'tut_content_plain' => (!empty($attrs['tut_content']) ? strip_tags($attrs['tut_content']) : ''),
                'support' => [
                    'telegram_url' => $tgUrl,
                    'telegram_handle' => $tgHandle,
                    'zalo_url' => $zaloUrl,
                    'zalo_sub' => $zaloSub,
                    'facebook_url' => $fbUrl,
                    'facebook_title' => $fbTitle,
                    'facebook_sub' => $fbSub,
                ],
            ];
        });
        unset($data['site']);
        return Inertia::render('Client/ProductOrders/Index', $data);
    })->name('client.product-orders.index');

    Route::get('/client/product-orders/{order}', function (int $order) {
        $legacy = app(ProductOrderController::class)->show($order);
        $model = $legacy->getData()['order'];
        $product = $model->product;
        $attrs = $product?->attributes ?? [];
        $duration = $attrs['duration_label'] ?? '';
        $productName = $model->product_name ?: ($product?->name ?? 'Sản phẩm');
        $displayTitle = $duration && !str_contains($productName, "($duration)")
            ? "{$productName} ({$duration})"
            : $productName;

        $image = null;
        if ($product?->image) {
            $image = str_starts_with($product->image, 'http') ? $product->image : asset($product->image);
        } elseif ($product?->category?->icon) {
            $image = str_starts_with($product->category->icon, 'http') ? $product->category->icon : asset($product->category->icon);
        }

        $site = \App\Models\Site::getCurrentSite() ?? \App\Models\Site::first();
        $adminUser = \App\Models\User::where('role', 'admin')->first();

        // Real Telegram from site or admin user
        $tgRaw = trim((string) ($site?->admin_telegram ?: ($adminUser?->username ?: 'quyetcoder2k3')));
        $tgClean = ltrim(trim(str_replace(['https://t.me/', 'http://t.me/'], '', $tgRaw)), '@');
        $tgUrl = $tgClean ? "https://t.me/{$tgClean}" : 'https://t.me/quyetcoder2k3';
        $tgHandle = $tgClean ? "@{$tgClean}" : '@quyetcoder2k3';

        // Real Zalo from site or admin phone
        $zaloRaw = trim((string) ($site?->admin_zalo ?: ($site?->admin_phone ?: ($adminUser?->phone ?: '0395046244'))));
        $zaloDigits = preg_replace('/[^0-9]/', '', $zaloRaw);
        $zaloUrl = $zaloDigits ? "https://zalo.me/{$zaloDigits}" : (str_starts_with($zaloRaw, 'http') ? $zaloRaw : "https://zalo.me/{$zaloRaw}");
        $zaloSub = $zaloDigits ?: 'Nhắn tin';

        // Real Facebook or Hotline
        $fbRaw = trim((string) ($site?->admin_facebook ?? ''));
        $fbUrl = $fbRaw ? (str_starts_with($fbRaw, 'http') ? $fbRaw : "https://facebook.com/" . ltrim($fbRaw, '/')) : ($site?->admin_phone ? 'tel:' . $site->admin_phone : $zaloUrl);
        $fbTitle = $fbRaw ? 'Fanpage' : 'Hotline';
        $fbSub = $fbRaw ? 'Messenger' : ($site?->admin_phone ?: '0395046244');

        $tz = 'Asia/Ho_Chi_Minh';
        $createdAt = $model->created_at?->timezone($tz)->format('H:i - d/m/Y') ?: $model->created_at_formatted;
        $completedAt = $model->status === 'completed'
            ? ($model->updated_at?->timezone($tz)->format('H:i - d/m/Y') ?: $createdAt)
            : null;

        return Inertia::render('Client/ProductOrders/Show', ['order' => [
            'id' => $model->id,
            'product_name' => $productName,
            'display_title' => $displayTitle,
            'short_description' => $attrs['short_description'] ?? ($product?->description ? strip_tags($product->description) : ''),
            'product_image' => $image,
            'category_name' => $model->category_name,
            'quantity' => (int) $model->quantity,
            'total_price_formatted' => $model->total_price_formatted,
            'total_price' => (float) $model->total_price,
            'status' => $model->status,
            'created_at' => $createdAt,
            'processing_at' => $createdAt,
            'completed_at' => $completedAt,
            'contact_info' => $model->contact_info,
            'delivery_note' => $model->delivery_note,
            'account_display_text' => $model->account_display_text,
            'has_product_item' => $model->has_product_item,
            'has_tut' => $model->has_tut,
            'tut_content_plain' => $model->tut_content_plain,
            'support' => [
                'telegram_url' => $tgUrl,
                'telegram_handle' => $tgHandle,
                'zalo_url' => $zaloUrl,
                'zalo_sub' => $zaloSub,
                'facebook_url' => $fbUrl,
                'facebook_title' => $fbTitle,
                'facebook_sub' => $fbSub,
            ],
        ]]);
    })->name('client.product-orders.show');
});



