<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MinifyHtml
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Kiểm tra có nên minify hay không
        // Ưu tiên: MINIFY_HTML_ENABLED > Production environment > Local
        $minifyEnabled = env('MINIFY_HTML_ENABLED', null);
        
        if ($minifyEnabled !== null) {
            // Nếu có set MINIFY_HTML_ENABLED trong .env thì dùng giá trị đó
            $shouldMinify = filter_var($minifyEnabled, FILTER_VALIDATE_BOOLEAN);
        } else {
            // Nếu không có, tự động chạy ở production, không chạy ở local
            $shouldMinify = app()->environment('production');
        }
        
        if (!$shouldMinify) {
            return $response;
        }

        // Kiểm tra response có phải HTML không
        if (!$this->isHtmlResponse($response)) {
            return $response;
        }

        $buffer = $response->getContent();
        
        // Bỏ qua nếu buffer rỗng hoặc quá nhỏ
        if (empty($buffer) || strlen($buffer) < 100) {
            return $response;
        }

        // Lưu nội dung của các thẻ đặc biệt để không bị nén (pre, textarea, script, style)
        $placeholders = [];
        
        // Sử dụng regex đơn giản và đáng tin cậy
        // Pattern sử dụng [\s\S] thay vì . để match cả newline
        $patterns = [
            '/<pre[^>]*>[\s\S]*?<\/pre>/is',
            '/<textarea[^>]*>[\s\S]*?<\/textarea>/is',
            '/<script[^>]*>[\s\S]*?<\/script>/is',
            '/<style[^>]*>[\s\S]*?<\/style>/is',
        ];

        // Thay thế các thẻ đặc biệt bằng placeholder
        $index = 0;
        foreach ($patterns as $pattern) {
            $buffer = preg_replace_callback($pattern, function($matches) use (&$placeholders, &$index) {
                if (isset($matches[0]) && !empty($matches[0])) {
                    $key = '___MINIFY_PLACEHOLDER_' . $index . '___';
                    $placeholders[$key] = $matches[0];
                    $index++;
                    return $key;
                }
                return $matches[0] ?? '';
            }, $buffer, -1, $count);
        }

        // Các pattern để nén HTML
        $search = [
            '/\n/',                // Xóa dòng mới
            '/\r/',                // Xóa xuống dòng
            '/\t/',                // Xóa tab
            '/(\s)+/s',            // Xóa khoảng trắng thừa (giữ lại 1 space)
            '//'    // Xóa các chú thích HTML
        ];

        $replace = ['', '', '', ' ', ''];

        // Nén HTML
        $buffer = preg_replace($search, $replace, $buffer);

        // Xóa khoảng trắng thừa giữa các thẻ HTML (nhưng giữ lại khoảng trắng trong text)
        $buffer = preg_replace('/>\s+</', '><', $buffer);

        // Khôi phục lại các thẻ đặc biệt
        // Đảm bảo khôi phục theo thứ tự ngược lại (từ cuối lên đầu) để tránh conflict
        $reversePlaceholders = array_reverse($placeholders, true);
        foreach ($reversePlaceholders as $key => $original) {
            // Kiểm tra xem key có tồn tại trong buffer không
            if (strpos($buffer, $key) !== false) {
                // Thay thế tất cả occurrences của key bằng original
                // (thường chỉ có 1, nhưng để an toàn)
                $buffer = str_replace($key, $original, $buffer);
            }
        }
        
        // Kiểm tra xem còn placeholder nào sót lại không
        // Nếu còn, có nghĩa là có vấn đề với regex hoặc khôi phục
        if (preg_match('/___MINIFY_PLACEHOLDER_\d+___/', $buffer, $leftoverMatches)) {
            // Thử khôi phục lại một lần nữa với placeholders còn lại
            foreach ($placeholders as $key => $original) {
                if (strpos($buffer, $key) !== false) {
                    $buffer = str_replace($key, $original, $buffer);
                }
            }
            
            // Nếu vẫn còn placeholder sau 2 lần thử, log warning
            if (preg_match('/___MINIFY_PLACEHOLDER_\d+___/', $buffer)) {
                \Log::warning('MinifyHtml: Vẫn còn placeholder sau khi khôi phục: ' . substr($buffer, 0, 200));
                // Cuối cùng, cố gắng loại bỏ placeholder bằng cách thay bằng chuỗi rỗng
                // Đây là fallback cuối cùng để không hiển thị placeholder cho user
                $buffer = preg_replace('/___MINIFY_PLACEHOLDER_\d+___/', '', $buffer);
            }
        }

        $response->setContent($buffer);

        return $response;
    }

    /**
     * Kiểm tra xem response có phải là HTML không
     *
     * @param  \Symfony\Component\HttpFoundation\Response  $response
     * @return bool
     */
    protected function isHtmlResponse($response)
    {
        // Kiểm tra Content-Type header
        $contentType = $response->headers->get('Content-Type');
        
        // Nếu Content-Type là application/json hoặc application/javascript, không minify
        if ($contentType) {
            $contentTypeLower = strtolower($contentType);
            if (str_contains($contentTypeLower, 'application/json') ||
                str_contains($contentTypeLower, 'application/javascript') ||
                str_contains($contentTypeLower, 'text/javascript') ||
                str_contains($contentTypeLower, 'application/xml')) {
                return false;
            }
            
            // Chỉ minify nếu Content-Type là text/html
            if (str_contains($contentTypeLower, 'text/html')) {
                return true;
            }
        }

        // Nếu không có Content-Type hoặc không phải text/html, kiểm tra nội dung response
        // Chỉ minify nếu response bắt đầu bằng <!DOCTYPE hoặc <html
        // KHÔNG minify nếu là JSON (bắt đầu bằng { hoặc [)
        $content = $response->getContent();
        if ($content) {
            $trimmedContent = trim($content);
            
            // Không minify JSON responses
            if ($trimmedContent[0] === '{' || $trimmedContent[0] === '[') {
                return false;
            }
            
            // Chỉ minify HTML responses
            if (stripos($trimmedContent, '<!DOCTYPE') === 0 || 
                stripos($trimmedContent, '<html') === 0 ||
                stripos($trimmedContent, '<!html') === 0) {
                return true;
            }
        }

        return false;
    }
}
