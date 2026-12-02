<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Site;
use App\Support\DomainResolver;

class CheckDomain
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();

        // Lấy MAIN_SITE từ .env
        $mainSiteDomain = DomainResolver::mainDomain();

        // Lấy domain hiện tại (ưu tiên HTTP_HOST vì cPanel Parked Domain có thể gây nhiễu SERVER_NAME)
        $host = $_SERVER['HTTP_HOST'] ?? $request->getHost();
        $currentDomain = DomainResolver::normalize($host);
        $siteDomain = DomainResolver::siteDomain($host);

        // Các domain alias của site chính chỉ dùng để chuyển hướng về domain chuẩn.
        // Giữ nguyên path và query string, ví dụ: alias.top/login?x=1 -> main.top/login?x=1.
        if ($currentDomain !== ''
            && $currentDomain !== $mainSiteDomain
            && in_array($currentDomain, DomainResolver::mainDomains(), true)
        ) {
            $scheme = $request->isSecure() ? 'https' : 'http';
            return redirect()->to($scheme . '://' . $mainSiteDomain . $request->getRequestUri(), 301);
        }

        // Chuẩn hóa MAIN_SITE từ .env

        // ─── Bước 1: Nếu MAIN_SITE chưa cấu hình trong .env ──────────────────
        // Cho phép truy cập install, còn lại 403
        if (empty($mainSiteDomain)) {
            if ($request->is('install*') || $path === 'up') {
                return $next($request);
            }
            abort(403, 'Website chưa được cấu hình. Vui lòng cài đặt MAIN_SITE trong .env.');
        }

        // Bỏ qua check cho install và các route hệ thống cơ bản
        if ($request->is('install*') || $path === 'up' || str_starts_with($path, 'webhook/')) {
            return $next($request);
        }

        // Tìm site khớp domain hiện tại (không lọc is_active để không chặn child sites)
        $site = Site::where('domain', $siteDomain)->first();

        // Nếu domain là localhost/127.0.0.1 (Local Dev), fallback về MAIN_SITE nếu domain chưa đăng ký
        if (!$site && config('app.env') === 'local') {
            $localAliases = ['localhost', '127.0.0.1'];
            if (in_array($currentDomain, $localAliases)) {
                $site = Site::where('domain', $mainSiteDomain)->first();
            }
        }

        // Domain không tồn tại trong hệ thống (Site table)
        if (!$site) {
            // Trường hợp 1: Nếu là MAIN_SITE mà chưa có trong DB, cho phép truy cập để redirect đến install
            if (DomainResolver::isMainDomain($currentDomain)) {
                return redirect('/install');
            }

            // Trường hợp 2: Kiểm tra xem domain này có phải là Child Panel đang chờ cài đặt không
            try {
                $pendingChildPanel = \Illuminate\Support\Facades\DB::table('child_panels')
                    ->where('domain', $currentDomain)
                    ->whereNull('created_site_id')
                    ->first();

                if ($pendingChildPanel) {
                    // Cho phép truy cập /install trên domain này
                    if ($request->is('install*')) {
                        return $next($request);
                    }
                    // Nếu truy cập các trang khác, redirect về /install tuyệt đối
                    $scheme = $request->isSecure() ? 'https' : 'http';
                    return redirect("{$scheme}://{$currentDomain}/install");
                }
            }
            catch (\Exception $e) {
            // Ignore errors
            }

            // Domain chưa đăng ký được xem là alias của site chính.
            // Không cần thêm từng domain vào MAIN_SITE_ALIASES; giữ nguyên path/query.
            $scheme = $request->isSecure() ? 'https' : 'http';
            return redirect()->to($scheme . '://' . $mainSiteDomain . $request->getRequestUri(), 301);

        }

        // ─── Bước 2: Kiểm tra trạng thái hoạt động và hết hạn ───────────────

        // Nếu là site con, kiểm tra ngày hết hạn từ bảng child_panels
        if (!$site->main_site) {
            $childPanel = \App\Models\ChildPanel::withoutGlobalScope('site')
                ->where('created_site_id', $site->id)
                ->first();

            if ($childPanel) {
                if ($childPanel->status === \App\Models\ChildPanel::STATUS_EXPIRED || $childPanel->isExpired() || $childPanel->status === \App\Models\ChildPanel::STATUS_CANCELLED) {
                    // Tự động cập nhật trạng thái nếu cần để đồng bộ is_active
                    if ($site->is_active) {
                        $site->is_active = false;
                        $site->save();

                        if ($childPanel->status !== \App\Models\ChildPanel::STATUS_CANCELLED) {
                            $childPanel->status = \App\Models\ChildPanel::STATUS_EXPIRED;
                            $childPanel->save();
                        }
                    }
                    abort(403, "Website này đã hết hạn hoặc bị khóa. Vui lòng liên hệ quản trị viên để gia hạn.");
                }
            }
        }

        // Nếu site bị tắt (is_active = false) → 403
        if (!$site->is_active) {
            abort(403, "Website này đã bị vô hiệu hóa hoặc hết hạn.");
        }

        // Lưu site vào request để dùng sau
        $request->attributes->set('site', $site);

        // ─── Bước 3: Kiểm tra install/setup ──────────────────────────────────

        // Nếu đã cài xong mà vẫn vào /install → văng ra ngoài
        if ($request->is('install*')) {
            // Nếu là main site, check Site table
            if ($site->main_site) {
                return redirect()->route('login');
            }
            // Nếu là child site, cũng redirect
            return redirect('/');
        }

        return $next($request);
    }
}
