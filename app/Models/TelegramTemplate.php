<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class TelegramTemplate extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'type',
        'template',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    /**
     * Get template by type or return default
     */
    public static function getTemplate($type, $default = null)
    {
        $template = self::where('type', $type)->where('enabled', true)->first();
        
        if ($template && $template->template) {
            return $template->template;
        }
        
        return $default;
    }

    /**
     * Replace variables in template
     * 
     * @param string $template The template string
     * @param array $variables Variables to replace
     * @param bool $escapeMarkdown Whether to escape Markdown special characters (for Telegram)
     * @return string
     */
    public static function replaceVariables($template, $variables, $escapeMarkdown = true)
    {
        foreach ($variables as $key => $value) {
            // Escape Markdown special characters only if needed (for Telegram)
            $escapedValue = $escapeMarkdown ? self::escapeMarkdown($value ?? '') : ($value ?? '');
            $template = str_replace('{' . $key . '}', $escapedValue, $template);
        }
        return $template;
    }

    /**
     * Escape Markdown special characters for Telegram
     */
    private static function escapeMarkdown($text)
    {
        if (empty($text)) {
            return '';
        }

        // Characters that need to be escaped in MarkdownV2: _ * [ ] ( ) ~ ` > # + - = | { } . !
        // We'll escape all of them to be safe
        $specialChars = ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'];
        
        $escaped = $text;
        foreach ($specialChars as $char) {
            $escaped = str_replace($char, '\\' . $char, $escaped);
        }
        
        return $escaped;
    }
}
