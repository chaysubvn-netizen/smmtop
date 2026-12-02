<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Models\Site;
use App\Models\Translation;
use App\View\Composers\PaginationComposer;
use App\View\Composers\Errors403Composer;
use App\View\Composers\LegacyTermsComposer;
use App\Services\TranslationService;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config(['inertia.devtools.enabled' => false]);
        \Illuminate\Support\Facades\Auth::provider('legacy', function ($app, array $config) {
            return new \App\Providers\LegacyUserProvider($app['hash'], $config['model']);
        });

        // Force Scheme and Root URL based on environment/host
        $isLocalHost = in_array(request()->getHost(), ['127.0.0.1', 'localhost']);

        // Check for secure protocol from request or proxy headers
        $isSecure = request()->secure() ||
            request()->header('X-Forwarded-Proto') === 'https' ||
            request()->header('SERVER_PORT') === '443';

        if ($isLocalHost) {
            \URL::forceScheme('http');
        } elseif ($isSecure) {
            \URL::forceScheme('https');
        } else {
            // Default to HTTPS for production to prevent Mixed Content
            \URL::forceScheme('https');
        }

        // Configure rate limiting for api routes (60 requests per minute)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Configure rate limiting for admin routes (60 requests per minute)
        RateLimiter::for('admin', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Configure rate limiting for account actions (5 requests per minute)
        RateLimiter::for('account_action', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // Configure rate limiting for global web requests to prevent DDOS (100 requests per minute)
        RateLimiter::for('global_web', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip());
        });

        // Share Site with all client views
        View::composer('client.*', function ($view) {
            $site = request()->attributes->get('site');
            if (!$site) {
                $site = Site::getCurrentSite();
            }
            $view->with('site', $site);

            if (auth()->check()) {
                $unreadTicketReplies = \App\Models\TicketReply::whereHas('ticket', function ($q) {
                    $q->where('user_id', auth()->id());
                })->where('is_admin', true)->whereNull('read_at')->count();
                $view->with('unreadTicketReplies', $unreadTicketReplies);
            }
        });

        View::composer('components.pagination', PaginationComposer::class);
        View::composer('errors.403', Errors403Composer::class);
        View::composer('legacy.terms', LegacyTermsComposer::class);

        // Share Site, siteName, seoTitle with admin views
        View::composer('admin.*', function ($view) {
            $site = request()->attributes->get('site');
            if (!$site) {
                $site = Site::getCurrentSite();
            }
            $siteName = $site ? $site->site_name : config('app.name', 'Laravel');
            $seoTitle = $site && $site->seo_title ? $site->seo_title : $siteName;
            $view->with(compact('site', 'siteName', 'seoTitle'));
        });

        View::composer('admin.layouts.app', \App\View\Composers\AdminLayoutComposer::class);

        // Initialize default translations for Vietnamese
        $this->initializeDefaultTranslations();
    }


    /**
     * Initialize default translations for Vietnamese
     */
    protected function initializeDefaultTranslations()
    {
        try {
            $translationsInitialized = Cache::remember('translations_initialized_vi', 86400, function () {
                if (!Schema::hasTable('translations')) {
                    return false;
                }

                return Translation::where('locale', 'vi')->exists();
            });

            if (!$translationsInitialized) {
                // If not initialized, try to initialize it once
                $translationService = new TranslationService();
                $translationService->initializeDefaultTranslations();

                // Clear cache so it re-checks next time (successfully next time)
                Cache::forget('translations_initialized_vi');
            }
        } catch (\Exception $e) {
            // Silently ignore DB connection errors during boot to prevent 500
            \Log::warning('Failed to initialize translations due to DB error: ' . $e->getMessage());
        }
    }
}
