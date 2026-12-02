<?php

namespace App\View\Composers;

use App\Support\PaginationWindow;
use Illuminate\View\View;

class PaginationComposer
{
    public function compose(View $view): void
    {
        $paginator = $view->getData()['paginator'] ?? null;
        if (!$paginator || !method_exists($paginator, 'getUrlRange')) {
            $view->with('window', [])->with('prevUrl', null)->with('nextUrl', null);
            return;
        }

        $data = PaginationWindow::build($paginator);
        $view->with('window', $data['window'])->with('prevUrl', $data['prevUrl'])->with('nextUrl', $data['nextUrl']);
    }
}
