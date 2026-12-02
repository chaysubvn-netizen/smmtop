<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TelegramFeedController extends Controller
{
    public function show()
    {
        $site = Site::getCurrentSite();
        $handle = $this->channelHandle((string) ($site?->telegram_announcement_channel ?? ''));
        $channelUrl = $handle !== '' ? 'https://t.me/'.$handle : '';
        $configuredSource = trim((string) ($site?->telegram_announcement_embed_url ?? ''));
        $url = $configuredSource !== ''
            ? $configuredSource
            : ($handle !== '' ? 'https://t.me/s/'.$handle : '');

        if ($url === '') {
            return $this->unavailable(404);
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $isWorkersSource = Str::endsWith($host, '.workers.dev');
        $isConfiguredChannelSource = $host === 't.me'
            && $handle !== ''
            && trim((string) ($parts['path'] ?? ''), '/') === 's/'.$handle;

        if (($parts['scheme'] ?? null) !== 'https' || (!$isWorkersSource && !$isConfiguredChannelSource)) {
            return $this->unavailable(503);
        }

        try {
            $html = Cache::remember('telegram-feed.'.hash('sha256', $url), now()->addMinute(), function () use ($url) {
                $response = Http::accept('text/html')
                    ->timeout(12)
                    ->withOptions(['allow_redirects' => false])
                    ->get($url);

                if (!$response->successful() || !str_contains(strtolower((string) $response->header('Content-Type')), 'text/html')) {
                    throw new \RuntimeException('Telegram feed source did not return HTML.');
                }

                return $response->body();
            });
            $baseUrl = rtrim($url, '/').'/';
            $html = preg_replace('/<head([^>]*)>/i', '<head$1><base href="'.e($baseUrl).'">', $html, 1) ?? $html;
            $html = $this->rewriteTelegramLinks($html, $channelUrl);

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "default-src https: http: data: blob: 'unsafe-inline' 'unsafe-eval'; script-src https: http: 'unsafe-inline' 'unsafe-eval'; style-src https: http: 'unsafe-inline'; img-src https: http: data: blob:; frame-ancestors 'self';",
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return $this->unavailable(502);
        }
    }

    private function rewriteTelegramLinks(string $html, string $channelUrl): string
    {
        if ($channelUrl === '') {
            return $html;
        }

        return preg_replace_callback(
            '/(<a\b[^>]*\bhref\s*=\s*)(["\'])(.*?)\2([^>]*)(>)/is',
            function (array $match) use ($channelUrl): string {
                $href = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $normalized = str_starts_with($href, '//') ? 'https:'.$href : $href;
                $parts = parse_url($normalized);
                $host = strtolower((string) ($parts['host'] ?? ''));
                $isTelegramLink = in_array($host, ['t.me', 'www.t.me', 'telegram.me', 'www.telegram.me'], true)
                    || ($host === '' && str_starts_with((string) ($parts['path'] ?? ''), '/s/'));

                if (!$isTelegramLink) {
                    return $match[0];
                }

                $attributes = preg_replace('/\s+target\s*=\s*(["\']).*?\1/i', '', $match[4]);
                $attributes = preg_replace('/\s+rel\s*=\s*(["\']).*?\1/i', '', (string) $attributes);

                return $match[1].'"'.e($channelUrl).'"'.(string) $attributes.' target="_blank" rel="noopener noreferrer">';
            },
            $html,
        ) ?? $html;
    }

    private function channelHandle(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $parts = parse_url($value);
            if (!in_array(strtolower((string) ($parts['host'] ?? '')), ['t.me', 'www.t.me'], true)) {
                return '';
            }
            $path = trim((string) ($parts['path'] ?? ''), '/');
        } else {
            $path = ltrim($value, '@/');
            if (str_contains($path, 't.me/')) {
                $path = trim((string) parse_url('https://'.ltrim($path, '/'), PHP_URL_PATH), '/');
            }
        }

        $segments = array_values(array_filter(explode('/', $path)));
        $handle = ($segments[0] ?? '') === 's' ? ($segments[1] ?? '') : ($segments[0] ?? '');

        return preg_match('/^[A-Za-z0-9_]{5,}$/', $handle) ? $handle : '';
    }

    private function unavailable(int $status)
    {
        return response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Telegram feed unavailable</title><body style="margin:0;padding:24px;background:#111;color:#ddd;font:15px system-ui,sans-serif">Telegram announcement feed is temporarily unavailable.</body></html>', $status, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self';",
        ]);
    }
}
