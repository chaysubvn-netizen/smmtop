<?php

namespace App\View\Composers;

use App\Models\Site;
use App\View\Legacy\LegacyTermsViewDataBuilder;
use Illuminate\View\View;

class LegacyTermsComposer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $site = $data['site'] ?? Site::getCurrentSite();
        $request = request();
        $built = (new LegacyTermsViewDataBuilder())->build($site, $request);
        foreach ($built as $key => $value) {
            $view->with($key, $value);
        }
    }
}
