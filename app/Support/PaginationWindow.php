<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaginationWindow
{
    private const ON_EACH_SIDE = 2;

    /**
     * Build pagination window (page number => URL) and prev/next URLs with query string preserved.
     *
     * @return array{window: array<int|string, string|null>, prevUrl: string|null, nextUrl: string|null}
     */
    public static function build(LengthAwarePaginator $paginator): array
    {
        $queryParams = request()->except('page');
        $appendQuery = fn (string $url, array $params): string => self::appendQueryParams($url, $params);

        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $window = self::buildWindow($paginator, $lastPage, $currentPage, $queryParams, $appendQuery);

        $prevUrl = $paginator->onFirstPage()
            ? null
            : $appendQuery($paginator->previousPageUrl(), $queryParams);

        $nextUrl = $paginator->hasMorePages()
            ? $appendQuery($paginator->nextPageUrl(), $queryParams)
            : null;

        return [
            'window' => $window,
            'prevUrl' => $prevUrl,
            'nextUrl' => $nextUrl,
        ];
    }

    private static function appendQueryParams(string $url, array $params): string
    {
        if (empty($params)) {
            return $url;
        }
        $separator = str_contains($url, '?') ? '&' : '?';
        return $url . $separator . http_build_query($params);
    }

    /**
     * @param callable(string, array): string $appendQuery
     * @return array<int|string, string|null>
     */
    private static function buildWindow(
        LengthAwarePaginator $paginator,
        int $lastPage,
        int $currentPage,
        array $queryParams,
        callable $appendQuery
    ): array {
        $onEachSide = self::ON_EACH_SIDE;
        $window = [];

        if ($lastPage < ($onEachSide * 2) + 7) {
            for ($i = 1; $i <= $lastPage; $i++) {
                $window[$i] = $appendQuery($paginator->url($i), $queryParams);
            }
            return $window;
        }

        if ($currentPage <= $onEachSide + 3) {
            for ($i = 1; $i <= $onEachSide * 2 + 4; $i++) {
                $window[$i] = $appendQuery($paginator->url($i), $queryParams);
            }
            $window['...'] = null;
            $window[$lastPage] = $appendQuery($paginator->url($lastPage), $queryParams);
            return $window;
        }

        if ($currentPage >= $lastPage - ($onEachSide + 2)) {
            $window[1] = $appendQuery($paginator->url(1), $queryParams);
            $window['...'] = null;
            for ($i = $lastPage - ($onEachSide * 2 + 3); $i <= $lastPage; $i++) {
                $window[$i] = $appendQuery($paginator->url($i), $queryParams);
            }
            return $window;
        }

        $window[1] = $appendQuery($paginator->url(1), $queryParams);
        $window['...'] = null;
        for ($i = $currentPage - $onEachSide; $i <= $currentPage + $onEachSide; $i++) {
            $window[$i] = $appendQuery($paginator->url($i), $queryParams);
        }
        $window['...'] = null;
        $window[$lastPage] = $appendQuery($paginator->url($lastPage), $queryParams);
        return $window;
    }
}
