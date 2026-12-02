<?php

namespace App\Helpers;

class InputSanitizer
{
    /**
     * Sanitize string input - remove dangerous characters and limit length
     * 
     * @param string $input
     * @param int $maxLength
     * @param bool $allowNewlines
     * @return string
     */
    public static function sanitizeString(string $input, int $maxLength = 10000, bool $allowNewlines = false): string
    {
        // Remove null bytes
        $input = str_replace("\0", '', $input);
        
        // Limit length
        $input = mb_substr($input, 0, $maxLength);
        
        // Remove control characters except newlines if allowed
        if ($allowNewlines) {
            $input = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', '', $input);
        } else {
            $input = preg_replace('/[\x00-\x1F\x7F]/', '', $input);
        }
        
        // Trim whitespace
        $input = trim($input);
        
        return $input;
    }

    /**
     * Sanitize URL - validate and clean
     * 
     * @param string $url
     * @return string|false
     */
    public static function sanitizeUrl(string $url)
    {
        // Remove dangerous protocols
        $url = preg_replace('/^(javascript|data|vbscript|file|about):/i', '', $url);
        
        // Validate URL format
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // Only allow http and https
        $parsed = parse_url($url);
        if (!isset($parsed['scheme']) || !in_array(strtolower($parsed['scheme']), ['http', 'https'])) {
            return false;
        }
        
        return $url;
    }

    /**
     * Sanitize username/hashtag - alphanumeric, underscore, dash, dot
     * 
     * @param string $input
     * @param int $maxLength
     * @return string
     */
    public static function sanitizeUsername(string $input, int $maxLength = 255): string
    {
        // Remove all except alphanumeric, underscore, dash, dot
        $input = preg_replace('/[^a-zA-Z0-9_\-.]/', '', $input);
        
        // Limit length
        $input = mb_substr($input, 0, $maxLength);
        
        return trim($input);
    }

    /**
     * Sanitize comments - allow text, newlines, basic punctuation
     * 
     * @param string $input
     * @param int $maxLength
     * @return string
     */
    public static function sanitizeComments(string $input, int $maxLength = 10000): string
    {
        // Remove null bytes and control characters (except newlines and tabs)
        $input = str_replace("\0", '', $input);
        $input = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // Limit length
        $input = mb_substr($input, 0, $maxLength);
        
        return trim($input);
    }

    /**
     * Sanitize keywords - allow alphanumeric, spaces, commas, hashtags
     * 
     * @param string $input
     * @param int $maxLength
     * @return string
     */
    public static function sanitizeKeywords(string $input, int $maxLength = 500): string
    {
        // Allow alphanumeric, spaces, commas, hashtags, underscores
        $input = preg_replace('/[^a-zA-Z0-9\s,#_\-]/', '', $input);
        
        // Limit length
        $input = mb_substr($input, 0, $maxLength);
        
        return trim($input);
    }

    /**
     * Sanitize usernames list (newline-separated)
     * 
     * @param string $input
     * @param int $maxLength
     * @return string
     */
    public static function sanitizeUsernamesList(string $input, int $maxLength = 5000): string
    {
        $lines = explode("\n", $input);
        $sanitizedLines = [];
        
        foreach ($lines as $line) {
            $line = self::sanitizeUsername(trim($line), 100);
            if (!empty($line)) {
                $sanitizedLines[] = $line;
            }
        }
        
        $result = implode("\n", $sanitizedLines);
        
        // Limit total length
        if (mb_strlen($result) > $maxLength) {
            $result = mb_substr($result, 0, $maxLength);
        }
        
        return $result;
    }

    /**
     * Sanitize groups list (newline-separated)
     * 
     * @param string $input
     * @param int $maxLength
     * @return string
     */
    public static function sanitizeGroupsList(string $input, int $maxLength = 5000): string
    {
        return self::sanitizeUsernamesList($input, $maxLength);
    }

    /**
     * Sanitize integer input
     * 
     * @param mixed $input
     * @param int|null $min
     * @param int|null $max
     * @return int|false
     */
    public static function sanitizeInteger($input, ?int $min = null, ?int $max = null)
    {
        $value = filter_var($input, FILTER_VALIDATE_INT);
        
        if ($value === false) {
            return false;
        }
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return $value;
    }
}

