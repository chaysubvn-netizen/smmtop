<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Order;
use App\Models\User;
use App\Models\ChildPanel;
use App\View\Landing\LandingViewDataBuilder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LandingController extends Controller
{
    /**
     * Display the landing page based on system settings
     */
    public function index(Request $request)
    {
        try {
            $site = $request->attributes->get('site');

            if (!$site) {
                $site = Site::getCurrentSite();
            }

            if (!$site) {
                return redirect()->route('login');
            }

            $enableLanding = $site->enable_landing_page ?? true;
            $customTemplate = $site->custom_landing_template ?? null;
            $landingTheme = $site->landing_page_theme ?? 'landing1';

            if (!$enableLanding) {
                if (auth()->check()) {
                    return redirect()->route('client.statistics');
                }
                return redirect()->route('login');
            }

            if (!empty($customTemplate) && $customTemplate !== 'default') {
                $customView = "landing.{$customTemplate}";
                if (view()->exists($customView)) {
                    $viewData = (new LandingViewDataBuilder())->build($site, $request);
                    return view($customView, $viewData);
                }
            }

            $stats = [
                'orders' => max(109168, Order::count()),
                'users' => max(4339, User::count()),
                'partners' => max(168, ChildPanel::count()),
            ];

            $landingProps = [
                'host' => $request->getHost(),
                'stats' => $stats,
                'site' => [
                    'site_name' => $site->site_name ?? $site->title ?? config('app.name'),
                    'title' => $site->site_name ?? $site->title ?? config('app.name'),
                    'logo' => $site->logo ? asset($site->logo) : null,
                    'favicon' => $site->favicon ? asset($site->favicon) : null,
                    'landing_hero_badge' => $site->landing_hero_badge ? trim(strip_tags($site->landing_hero_badge)) : null,
                    'landing_hero_title' => $site->landing_hero_title ? trim(strip_tags($site->landing_hero_title)) : null,
                    'landing_hero_subtitle' => $site->landing_hero_subtitle ? trim(strip_tags($site->landing_hero_subtitle)) : null,
                ],
            ];

            if ($landingTheme === 'landing2' || $landingTheme === 'landing6') {
                return Inertia::render('Landing/Landing2', $landingProps);
            }

            if ($landingTheme === 'landing3' || $landingTheme === 'landing7') {
                return Inertia::render('Landing/Landing3', $landingProps);
            }

            if ($landingTheme === 'landing4' || $landingTheme === 'landing5' || $landingTheme === 'landing8') {
                return Inertia::render('Landing/Landing4', $landingProps);
            }

            return Inertia::render('Landing/Landing1', $landingProps);
        }
        catch (\Exception $e) {
            \Log::error('LANDING PAGE ERROR: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            if (config('app.debug')) {
                throw $e;
            }

            return redirect()->route('login')->with('error', 'Landing page error. Please contact administrator.');
        }
    }
}
