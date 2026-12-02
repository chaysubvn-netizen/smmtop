<?php

namespace App\View\Composers;

use Illuminate\View\View;

class Errors403Composer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $errorMessage = $data['errorMessage'] ?? null;
        $exception = $data['exception'] ?? null;

        $displayMessage = null;
        if (!empty($errorMessage)) {
            $displayMessage = $errorMessage;
        } elseif (isset($exception) && $exception && method_exists($exception, 'getMessage')) {
            $msg = $exception->getMessage();
            if ($msg !== '') {
                $displayMessage = $msg;
            }
        }

        $mainMessage = '';
        $reason = '';
        if ($displayMessage) {
            $parts = explode('Lý do:', $displayMessage);
            $mainMessage = trim($parts[0] ?? '');
            $reason = isset($parts[1]) ? trim($parts[1]) : '';
        }

        $view->with('displayMessage', $displayMessage);
        $view->with('mainMessage', $mainMessage);
        $view->with('reason', $reason);
    }
}
