<?php

namespace App\View\Composers;

use Illuminate\View\View;
use App\Models\Site;
use App\Models\Provider;
use App\Models\Bank;

class AdminLayoutComposer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $site = $data['site'] ?? Site::getCurrentSite();

        $isMainSite = $site && $site->main_site;
        $isChildSite = !$isMainSite;
        $cronBaseUrl = url('/');
        $cronSecret = $site ? ($site->cron_job_secret ?? 'mlXQYO3b9r6j2fjY') : 'mlXQYO3b9r6j2fjY';
        $cronProviders = $isMainSite ? Provider::where('is_active', true)->get() : collect();
        $cronBanks = Bank::where('is_active', true)->get();

        $view->with('isMainSite', $isMainSite);
        $view->with('isChildSite', $isChildSite);
        $view->with('cronBaseUrl', $cronBaseUrl);
        $view->with('cronSecret', $cronSecret);
        $view->with('cronProviders', $cronProviders);
        $view->with('cronBanks', $cronBanks);
    }
}
