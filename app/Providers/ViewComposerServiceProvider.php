<?php

namespace App\Providers;

use App\Models\Site;
use App\View\Client\ClientLayoutViewDataBuilder;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class ViewComposerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Client layout: inject shared data from ClientLayoutViewDataBuilder so $seo, $og, $site, etc. are always defined
        View::composer('client.layouts.app', function ($view) {
            $site = Site::getCurrentSite();
            $viewData = (new ClientLayoutViewDataBuilder())->build($site, request());
            $view->with($viewData);
        });

        // Auto translate all client views
        View::composer('client.*', function ($view) {
            $data = $view->getData();
            
            // Recursively translate all string values
            $translatedData = $this->translateArray($data);
            $view->with($translatedData);
        });
    }

    /**
     * Recursively translate array values
     */
    protected function translateArray($data, $isRoot = true)
    {
        if (!is_array($data)) {
            return $data;
        }

        $translated = [];
        foreach ($data as $key => $value) {
            // Bỏ qua các biến dữ liệu quá lớn để tránh lỗi Memory Limit Exhausted
            if ($isRoot && in_array($key, ['preloadedData', 'products', 'services', 'platforms', 'categories', 'deposits', 'orders', 'transactions', 'stats'])) {
                $translated[$key] = $value;
                continue;
            }

            if (is_string($value) && mb_strlen($value) > 0 && mb_strlen($value) < 500) {
                // Only translate if it looks like Vietnamese text (contains Vietnamese characters)
                if (preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ]/u', $value)) {
                    $translated[$key] = auto_trans($value);
                } else {
                    $translated[$key] = $value;
                }
            } elseif (is_array($value)) {
                $translated[$key] = $this->translateArray($value, false);
            } else {
                $translated[$key] = $value;
            }
        }

        return $translated;
    }
}

