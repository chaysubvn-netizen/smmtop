<?php

namespace App\Traits;

use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;

trait HasSiteScope
{
    /**
     * Boot the trait to apply the site_id global scope.
     */
    protected static function bootHasSiteScope()
    {
        static::addGlobalScope('site', function (Builder $builder) {
            $site = Site::getCurrentSite();
            if ($site) {
                $builder->where($builder->getQuery()->from . '.site_id', $site->id);
            } elseif (!app()->runningInConsole() && !request()->is('install*') && !request()->is('CronJobs/*') && !request()->is('webhook/*')) {
                // Chặn rò rỉ dữ liệu liên site nếu HTTP_HOST bị giả mạo trước khi CheckDomain chạy
                $builder->whereRaw('1 = 0');
            }
        });

        // Tự động gán site_id khi đang tạo mới model
        static::creating(function ($model) {
            if (!$model->site_id) {
                $site = Site::getCurrentSite();
                if ($site) {
                    $model->site_id = $site->id;
                }
            }
        });
    }
}
