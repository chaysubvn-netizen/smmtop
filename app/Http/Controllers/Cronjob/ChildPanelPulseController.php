<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\ChildPanel;
use Illuminate\Support\Facades\Http;

class ChildPanelPulseController extends Controller
{
    /** Gửi pulse tới tất cả site con để kích cron. Chỉ chạy trên site mẹ. Gọi: /CronJobs/PulseChildPanels */
    public function pulse()
    {
        $mainSite = Site::getMainSite();
        $currentSite = Site::getCurrentSite();

        if (!$mainSite || !$currentSite || $currentSite->id !== $mainSite->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'This cron job can only be executed on the mother site.'
            ], 403);
        }

        // 1. Deactivate expired panels
        $expiredPanels = ChildPanel::withoutGlobalScope('site')
            ->whereNotIn('status', [ChildPanel::STATUS_EXPIRED, ChildPanel::STATUS_CANCELLED])
            ->where('expires_at', '<', now())
            ->get();

        $deactivatedCount = 0;
        foreach ($expiredPanels as $panel) {
            $panel->status = ChildPanel::STATUS_EXPIRED;
            $panel->save();

            if ($panel->created_site_id) {
                $site = Site::find($panel->created_site_id);
                if ($site) {
                    $site->is_active = false;
                    $site->save();
                    $deactivatedCount++;
                }
            }
        }

        // Get all active child panels
        $panels = ChildPanel::withoutGlobalScope('site')
            ->where('status', ChildPanel::STATUS_ACTIVE)
            ->where('expires_at', '>', now())
            ->get();

        if ($panels->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No active child panels to pulse.',
                'pulsed_count' => 0
            ]);
        }

        $results = [];
        $pulsedCount = 0;

        foreach ($panels as $panel) {
            $site = Site::find($panel->created_site_id);
            if (!$site || !$site->is_active)
                continue;

            $domain = $panel->domain;
            $secret = $site->cron_job_secret;
            $baseUrl = "https://{$domain}/CronJobs";

            $individualPulsed = 0;
            try {
                $url = "{$baseUrl}/RunAll";
                $params = [];
                if ($secret) {
                    $params['secret'] = $secret;
                }

                Http::timeout(20)->get($url, $params);
                $individualPulsed++;
            } catch (\Exception $e) {
            }

            $results[] = [
                'domain' => $domain,
                'pulsed' => $individualPulsed
            ];
            $pulsedCount++;
        }

        return response()->json([
            'status' => 'success',
            'message' => "Pulsed {$pulsedCount} child panel(s). Deactivated {$deactivatedCount} expired panel(s).",
            'pulsed_count' => $pulsedCount,
            'deactivated_count' => $deactivatedCount,
            'details' => $results
        ]);
    }
}
