<?php

namespace App\Helpers;

use DOMDocument;
use DOMXPath;

class HtmlSanitizer
{
    /**
     * Allowed HTML tags for rich text content (notifications, descriptions)
     */
    private static $allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li',
        'a', 'blockquote', 'code', 'pre',
        'div', 'span',
        'img',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    /**
     * Allowed attributes
     */
    private static $allowedAttributes = [
        'a' => ['href', 'title', 'target'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => ['class', 'style'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
        'div' => ['class', 'style'],
        'span' => ['class', 'style'],
        'p' => ['class', 'style'],
    ];

    /**
     * Sanitize HTML content - remove dangerous tags and attributes
     * 
     * @param string $html
     * @param bool $allowScripts Allow script tags (for custom_script fields only)
     * @return string
     */
    public static function sanitize(string $html, bool $allowScripts = false): string
    {
        if (empty(trim($html))) {
            return '';
        }

        // If allowing scripts (for custom_script fields), use different approach
        if ($allowScripts) {
            // Still remove dangerous attributes and event handlers
            $html = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $html);
            $html = preg_replace('/javascript:/i', '', $html);
            return $html;
        }

        // Load HTML
        libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        
        // Remove dangerous container tags completely (including their children)
        $dangerousNodes = $xpath->query('//script | //style | //iframe | //object | //embed | //svg | //math | //template | //noscript | //form | //input | //button | //textarea | //select | //meta | //link | //base');
        foreach ($dangerousNodes as $danger) {
            if ($danger->parentNode) {
                $danger->parentNode->removeChild($danger);
            }
        }

        // Remove dangerous attributes
        $allNodes = $xpath->query('//*');
        foreach ($allNodes as $node) {
            $tagName = strtolower($node->nodeName);
            
            // Remove if tag is not allowed
            if (!in_array($tagName, self::$allowedTags, true)) {
                // Move children to parent
                while ($node->firstChild) {
                    $node->parentNode->insertBefore($node->firstChild, $node);
                }
                $node->parentNode->removeChild($node);
                continue;
            }

            // Remove dangerous attributes
            $attributesToRemove = [];
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->name);
                
                // Remove event handlers and style attributes
                $decodedAttrVal = html_entity_decode($attr->value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $normalizedAttrVal = preg_replace('/[\x00-\x20]+/', '', $decodedAttrVal);
                if (preg_match('/^on/i', $attrName) || $attrName === 'style') {
                    $attributesToRemove[] = $attr;
                    continue;
                }

                // Strict URL whitelist for href/src (only http, https, mailto, relative path, or anchor)
                if (in_array($attrName, ['href', 'src', 'action', 'formaction'], true)) {
                    $allowedUri = preg_match('/^(https?:\/\/|mailto:|\/(?!\/)|#)/i', $normalizedAttrVal);
                    if (!$allowedUri || preg_match('/^(javascript|vbscript|data):/i', $normalizedAttrVal)) {
                        $attributesToRemove[] = $attr;
                        continue;
                    }
                }

                // Check if attribute is allowed for this tag
                if (isset(self::$allowedAttributes[$tagName])) {
                    if (!in_array($attrName, self::$allowedAttributes[$tagName], true)) {
                        $attributesToRemove[] = $attr;
                    }
                } else {
                    // Tag not in allowed attributes list, remove all attributes
                    $attributesToRemove[] = $attr;
                }
            }

            foreach ($attributesToRemove as $attr) {
                $node->removeAttribute($attr->name);
            }

            // Prevent reverse tabnabbing on target="_blank" links
            if ($tagName === 'a' && strtolower((string) $node->getAttribute('target')) === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }

        // Get sanitized HTML
        $sanitized = $dom->saveHTML();
        
        // Clean up
        $sanitized = preg_replace('/<\?xml.*?\?>/i', '', $sanitized);
        $sanitized = preg_replace('/^<!DOCTYPE.*?>/i', '', $sanitized);
        $sanitized = preg_replace('/^<html.*?>/i', '', $sanitized);
        $sanitized = preg_replace('/^<body.*?>/i', '', $sanitized);
        $sanitized = preg_replace('/<\/body>.*?<\/html>$/is', '', $sanitized);
        $sanitized = trim($sanitized);

        return $sanitized;
    }

    /**
     * Sanitize for display in HTML (escape and allow safe tags)
     */
    public static function sanitizeForDisplay(string $html): string
    {
        return self::sanitize($html, false);
    }

    /**
     * Sanitize custom scripts (allow script tags but remove dangerous content)
     */
    public static function sanitizeCustomScript(string $html): string
    {
        if (empty(trim($html))) {
            return '';
        }

        // Remove dangerous patterns
        $html = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $html);
        $html = preg_replace('/javascript:/i', '', $html);
        $html = preg_replace('/data:text\/html/i', '', $html);
        $html = preg_replace('/vbscript:/i', '', $html);
        
        // Remove base64 encoded scripts in data URIs
        $html = preg_replace('/data:[^;]*;base64[^)]*/i', '', $html);
        
        // Remove eval() calls
        $html = preg_replace('/eval\s*\(/i', '', $html);
        
        // Remove Function() constructor
        $html = preg_replace('/new\s+Function\s*\(/i', '', $html);
        
        // Remove setTimeout/setInterval with string arguments
        $html = preg_replace('/(setTimeout|setInterval)\s*\(\s*["\']/i', '', $html);
        
        return trim($html);
    }
}

