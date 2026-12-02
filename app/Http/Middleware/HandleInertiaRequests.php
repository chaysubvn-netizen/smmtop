<?php

namespace App\Http\Middleware;

use App\Helpers\HtmlSanitizer;
use App\Models\Site;
use App\Models\Language;
use App\Models\Currency;
use App\Models\Platform;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        if ($request->routeIs('install.*')) {
            return [...parent::share($request), 'flash' => []];
        }
        $site = Site::getCurrentSite();
        $facebook = trim((string) ($site?->admin_facebook ?? ''));
        $zalo = preg_replace('/[^0-9]/', '', (string) ($site?->admin_zalo ?? ''));
        $telegram = ltrim(trim((string) ($site?->admin_telegram ?? '')), '@');
        $announcementInput = trim((string) ($site?->telegram_announcement_channel ?? ''));
        if ($announcementInput !== '' && filter_var($announcementInput, FILTER_VALIDATE_URL)) {
            $announcementPath = trim((string) parse_url($announcementInput, PHP_URL_PATH), '/');
            $announcementParts = array_values(array_filter(explode('/', $announcementPath)));
            $announcementHandle = ($announcementParts[0] ?? '') === 's' ? ($announcementParts[1] ?? '') : ($announcementParts[0] ?? '');
        } else {
            $announcementHandle = ltrim($announcementInput, '@/');
            if (str_contains($announcementHandle, 't.me/')) {
                $announcementHandle = trim((string) parse_url('https://'.ltrim($announcementHandle, '/'), PHP_URL_PATH), '/');
                $announcementParts = array_values(array_filter(explode('/', $announcementHandle)));
                $announcementHandle = ($announcementParts[0] ?? '') === 's' ? ($announcementParts[1] ?? '') : ($announcementParts[0] ?? '');
            }
        }
        $announcementTelegramUrl = preg_match('/^[A-Za-z0-9_]{5,}$/', $announcementHandle)
            ? 'https://t.me/'.$announcementHandle
            : null;
        $announcementTelegramEnabled = (bool) ($site?->telegram_announcement_enabled ?? true);
        $support = [
            'enabled' => (bool) ($site?->support_popup_enabled && ($facebook || $zalo || $telegram)),
            'facebook_url' => $facebook ? (str_starts_with($facebook, 'http') ? $facebook : 'https://facebook.com/' . ltrim($facebook, '/')) : null,
            'zalo_url' => $zalo ? 'https://zalo.me/' . $zalo : null,
            'telegram_url' => $telegram ? 'https://t.me/' . $telegram : null,
        ];
        return [
            ...parent::share($request),
            'auth.user' => fn () => $request->user()?->only(['id', 'name', 'username', 'email', 'balance', 'level', 'avatar', 'role']),
            'site' => fn () => [
                'name' => $site?->site_name ?? config('app.name'),
                'logo' => $site?->logo ? asset($site->logo) : null,
                'mobile_footer_enabled' => (bool) ($site?->mobile_footer_enabled ?? true),
                'custom_auth_template' => $site?->custom_auth_template ?? 'custom1',
                'order_v1_enabled' => ($site?->custom_auth_template ?? 'custom1') === 'default',
                'support' => $support,
                'announcement_telegram_url' => $announcementTelegramUrl,
                'announcement_telegram_enabled' => $announcementTelegramEnabled,
            ],
            // Keep support available separately because some legacy Inertia pages
            // pass the raw Site model as their own `site` prop.
            'support' => $support,
            'announcementTelegramUrl' => $announcementTelegramUrl,
            'announcementTelegramEnabled' => $announcementTelegramEnabled,
            'clientLanguages' => fn () => Language::where('is_active', true)
                ->orderBy('order')
                ->get(['id', 'name', 'iso_code', 'flag_path'])
                ->map(fn (Language $language) => [
                    'id' => $language->id,
                    'name' => $language->name,
                    'iso_code' => $language->iso_code,
                    'flag' => $language->flag_path ? asset($language->flag_path) : null,
                ])
                ->values(),
            'locale' => fn () => app()->getLocale(),
            'nav_platforms' => fn () => Platform::where('is_active', true)
                ->with(['activeCategories' => function ($query) {
                    $query->orderedByDisplayOrder();
                }])
                ->orderedByDisplayOrder()
                ->get()
                ->map(fn (Platform $platform) => [
                    'id' => $platform->id,
                    'name' => $platform->name,
                    'icon' => $platform->icon
                        ? (filter_var($platform->icon, FILTER_VALIDATE_URL) ? $platform->icon : asset(ltrim($platform->icon, '/')))
                        : null,
                    'slug' => Str::slug($platform->name) ?: ('platform-' . $platform->id),
                    'services' => $platform->activeCategories->map(fn ($cat) => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => Str::slug($cat->name) ?: ('cat-' . $cat->id),
                        'category_id' => $cat->id,
                        'order_url' => route('client.order', ['category_id' => $cat->id]),
                    ])->values(),
                    'categories' => $platform->activeCategories->map(fn ($cat) => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => Str::slug($cat->name) ?: ('cat-' . $cat->id),
                        'order_url' => route('client.order', ['category_id' => $cat->id]),
                    ])->values(),
                ])
                ->values(),
            'sidebarPlatforms' => fn () => Platform::where('is_active', true)
                ->with(['activeCategories' => function ($query) {
                    $query->orderedByDisplayOrder();
                }])
                ->orderedByDisplayOrder()
                ->get()
                ->map(fn (Platform $platform) => [
                    'id' => $platform->id,
                    'name' => $platform->name,
                    'icon' => $platform->icon
                        ? (filter_var($platform->icon, FILTER_VALIDATE_URL) ? $platform->icon : asset(ltrim($platform->icon, '/')))
                        : null,
                    'slug' => Str::slug($platform->name) ?: ('platform-' . $platform->id),
                    'categories_count' => (int) $platform->activeCategories->count(),
                    'services' => $platform->activeCategories->map(fn ($cat) => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => Str::slug($cat->name) ?: ('cat-' . $cat->id),
                        'category_id' => $cat->id,
                        'order_url' => route('client.order', ['category_id' => $cat->id]),
                    ])->values(),
                    'categories' => $platform->activeCategories->map(fn ($cat) => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => Str::slug($cat->name) ?: ('cat-' . $cat->id),
                        'order_url' => route('client.order', ['category_id' => $cat->id]),
                    ])->values(),
                ])
                ->values(),            'adminCron' => fn () => $request->is('admin/*') && $request->user()?->role === 'admin'
                ? [
                    'run_all_url' => filled($site?->cron_job_secret)
                        ? url('/CronJobs/RunAll') . '?secret=' . urlencode((string) $site->cron_job_secret)
                        : null,
                    'is_main_site' => (bool) $site?->main_site,
                ]
                : null,
            'notificationModal' => fn () => [
                'enabled' => (bool) (
                    $site?->modal_notification_enabled &&
                    !empty(trim((string) $site?->modal_notification))
                ),
                'html' => $site?->modal_notification
                    ? HtmlSanitizer::sanitizeForDisplay($site->modal_notification)
                    : '',
            ],
            'preferences' => fn () => [

                'currencies' => Currency::getActive()->map(fn ($item) => [
                    'id' => $item->id, 'name' => $item->name, 'code' => $item->code,
                    'symbol_left' => $item->symbol_left, 'symbol_right' => $item->symbol_right,
                    'decimal_places' => $item->decimal_places, 'thousand_separator' => $item->thousand_separator,
                    'rate_to_vnd' => (float) $item->rate_to_vnd,
                ]),
                'current_currency' => Currency::getSelectedCurrency()?->id,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ];
    }
}

