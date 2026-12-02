<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class FileUploadHelper
{
    /**
     * Allowed image MIME types
     */
    private static $allowedImageMimes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/x-icon',
        'image/vnd.microsoft.icon',
    ];

    /**
     * Allowed image extensions
     */
    private static $allowedImageExtensions = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'ico',
    ];

    /**
     * Validate and sanitize file upload
     * 
     * @param UploadedFile $file
     * @param string $type 'image', 'document', etc.
     * @param int $maxSize Max size in KB
     * @return array ['valid' => bool, 'error' => string|null, 'sanitized_name' => string|null]
     */
    public static function validateAndSanitize(UploadedFile $file, string $type = 'image', int $maxSize = 2048): array
    {
        // Check file size
        $fileSizeKB = $file->getSize() / 1024;
        if ($fileSizeKB > $maxSize) {
            return [
                'valid' => false,
                'error' => "File size exceeds maximum allowed size of {$maxSize}KB",
                'sanitized_name' => null
            ];
        }

        // Get real MIME type (not from client)
        $realMimeType = $file->getMimeType();
        $clientExtension = strtolower($file->getClientOriginalExtension());

        if ($type === 'image') {
            // Validate MIME type
            if (!in_array($realMimeType, self::$allowedImageMimes)) {
                return [
                    'valid' => false,
                    'error' => 'Invalid file type. Only images are allowed.',
                    'sanitized_name' => null
                ];
            }

            // Validate extension matches MIME type
            if (!in_array($clientExtension, self::$allowedImageExtensions)) {
                return [
                    'valid' => false,
                    'error' => 'Invalid file extension.',
                    'sanitized_name' => null
                ];
            }

            // Additional validation: check if file is actually an image
            // Skip for SVG and ICO files since getimagesize() doesn't support them
            if (!in_array($clientExtension, ['svg', 'ico'])) {
                $imageInfo = @getimagesize($file->getRealPath());
                if ($imageInfo === false) {
                    return [
                        'valid' => false,
                        'error' => 'File is not a valid image.',
                        'sanitized_name' => null
                    ];
                }
            }

            // Sanitize filename
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $sanitizedName = Str::slug($originalName);
            $sanitizedName = preg_replace('/[^a-z0-9\-_]/', '', $sanitizedName);
            $sanitizedName = substr($sanitizedName, 0, 50); // Limit length
            if (empty($sanitizedName)) {
                $sanitizedName = 'file';
            }

            // Generate safe filename with timestamp and random string
            $safeFilename = $sanitizedName . '_' . time() . '_' . Str::random(8) . '.' . $clientExtension;

            return [
                'valid' => true,
                'error' => null,
                'sanitized_name' => $safeFilename,
                'mime_type' => $realMimeType
            ];
        }

        // For other file types, add validation as needed
        return [
            'valid' => false,
            'error' => 'Unsupported file type',
            'sanitized_name' => null
        ];
    }

    /**
     * Move uploaded file to safe location
     * 
     * @param UploadedFile $file
     * @param string $sanitizedName
     * @param string $uploadPath
     * @return string|false Full path to saved file or false on failure
     */
    public static function moveToSafeLocation(UploadedFile $file, string $sanitizedName, string $uploadPath)
    {
        // Ensure upload directory exists
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Ensure directory is writable
        if (!is_writable($uploadPath)) {
            return false;
        }

        // Create .htaccess if it doesn't exist to prevent script execution (cPanel compatible)
        $htaccessPath = $uploadPath . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            $htaccessContent = "# Prevent execution of PHP and other scripts\n" .
                              "<FilesMatch \"\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$\">\n" .
                              "    Require all denied\n" .
                              "</FilesMatch>\n" .
                              "<FilesMatch \"\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$\">\n" .
                              "    Order allow,deny\n" .
                              "    Deny from all\n" .
                              "</FilesMatch>\n" .
                              "# Prevent directory listing\n" .
                              "Options -Indexes\n";
            @file_put_contents($htaccessPath, $htaccessContent);
        }

        $fullPath = $uploadPath . '/' . $sanitizedName;

        // Move file
        if ($file->move($uploadPath, $sanitizedName)) {
            // Set safe permissions (readable by web server, not executable)
            chmod($fullPath, 0644);
            
            // Double-check: verify file is actually an image after move
            if (strpos($sanitizedName, '.') !== false) {
                $extension = strtolower(pathinfo($sanitizedName, PATHINFO_EXTENSION));
                if (in_array($extension, self::$allowedImageExtensions)) {
                    $imageInfo = @getimagesize($fullPath);
                    if ($imageInfo === false) {
                        // File is not a valid image, delete it
                        @unlink($fullPath);
                        return false;
                    }
                }
            }
            
            return $fullPath;
        }

        return false;
    }

    /**
     * Delete file from public or storage path
     * 
     * @param string|null $filePath
     * @return bool
     */
    public static function deleteFile($filePath)
    {
        if (!$filePath) {
            return false;
        }

        $path = ltrim($filePath, '/');

        // Handle storage paths (linked to public/storage)
        if (str_starts_with($path, 'storage/')) {
            $fullPath = storage_path('app/public/' . substr($path, 8));
        } else {
            $fullPath = public_path($path);
        }

        if (file_exists($fullPath)) {
            return @unlink($fullPath);
        }

        return false;
    }
}


