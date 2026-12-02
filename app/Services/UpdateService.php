<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Exception;
use ZipArchive;

class UpdateService
{
    protected $updateUrl = 'https://api.cmsbvq.com/update.php';

    public function checkUpdate()
    {
        try {
            $response = Http::timeout(10)->get($this->updateUrl);
            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['status']) && $data['status'] === 'success' && isset($data['version'])) {
                    return $data;
                }
            }
        } catch (Exception $e) {
            logger()->error('AutoUpdate check failed: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Perform the update.
     *
     * @param string $downloadUrl
     * @param float|string $newVersion
     * @return array
     */
    public function update($downloadUrl, $newVersion)
    {
        $tempPath = storage_path('app/temp_update.zip');

        try {
            $official = $this->checkUpdate();
            $officialUrl = $official['url'] ?? $official['download_url'] ?? '';
            $officialVersion = (string) ($official['version'] ?? '');

            if (!$official || empty($officialUrl) || empty($officialVersion)) {
                throw new Exception('Unable to verify update package from official update server.');
            }

            if ($downloadUrl !== $officialUrl || (string) $newVersion !== $officialVersion) {
                throw new Exception('Update URL or version does not match official release manifest.');
            }

            if (!filter_var($downloadUrl, FILTER_VALIDATE_URL) || parse_url($downloadUrl, PHP_URL_SCHEME) !== 'https') {
                throw new Exception('Invalid update URL.');
            }

            if (!preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][0-9A-Za-z.-]+)?$/', (string) $newVersion)) {
                throw new Exception('Invalid version.');
            }

            $currentVersion = (string) config('updater.version', '0.0.0');
            if (version_compare((string) $newVersion, $currentVersion, '<=')) {
                throw new Exception('The server is already up to date.');
            }

            // Tạo backup sau khi xác định phiên bản hiện tại.
            $backup = $this->createBackup($currentVersion);

            $response = Http::withOptions(['sink' => $tempPath])
                ->timeout(300)
                ->retry(2, 1000)
                ->get($downloadUrl);

            if (!$response->successful() || !File::exists($tempPath) || File::size($tempPath) < 1) {
                throw new Exception('Download failed.');
            }

            $this->extractUpdate($tempPath);
            File::delete($tempPath);
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
            Artisan::call('optimize:clear');

            $this->saveVersion($newVersion);
            $this->saveUpdateHistory([
                'version' => $newVersion,
                'previous_version' => $currentVersion,
                'backup' => $backup,
                'migrations' => trim(Artisan::output()),
                'status' => 'success',
                'created_at' => now()->toDateTimeString(),
            ]);

            // Xóa OPcache nếu được bật trên server để nạp lại code mới
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            return ['status' => 'success', 'message' => 'Updated to version ' . $newVersion];
        } catch (Exception $e) {
            logger()->error('AutoUpdate failed: ' . $e->getMessage());
            if (File::exists($tempPath)) {
                File::delete($tempPath);
            }
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getUpdateHistory(): array
    {
        $path = storage_path('app/update-history.json');
        return File::exists($path) ? (json_decode(File::get($path), true) ?: []) : [];
    }

    public function deleteUpdateHistory(?int $index = null): void
    {
        $history = $this->getUpdateHistory();
        if ($index === null) {
            foreach ($history as $item) if (!empty($item['backup']) && File::exists($item['backup'])) File::delete($item['backup']);
            $history = [];
        } elseif (isset($history[$index])) {
            if (!empty($history[$index]['backup']) && File::exists($history[$index]['backup'])) File::delete($history[$index]['backup']);
            array_splice($history, $index, 1);
        }
        File::put(storage_path('app/update-history.json'), json_encode(array_values($history), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function restoreUpdate(int $index): void
    {
        $history = $this->getUpdateHistory();
        $item = $history[$index] ?? null;
        if (!$item || empty($item['backup']) || !File::exists($item['backup'])) throw new Exception('Backup không tồn tại.');
        $this->extractUpdate($item['backup']);
        $this->saveVersion($item['previous_version']);
        Artisan::call('optimize:clear');
    }

    protected function saveUpdateHistory(array $item): void
    {
        $history = $this->getUpdateHistory();
        array_unshift($history, $item);
        File::put(storage_path('app/update-history.json'), json_encode(array_slice($history, 0, 20), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    protected function createBackup(string $version): string
    {
        $dir = storage_path('app/update-backups');
        File::ensureDirectoryExists($dir);
        $path = $dir . DIRECTORY_SEPARATOR . date('Ymd_His') . '_v' . preg_replace('/[^0-9.]+/', '-', $version) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new Exception('Không thể tạo backup.');
        $base = realpath(base_path());
        $exclude = array_merge(config('updater.exclude', []), ['storage/update-backups', 'storage/update-history.json']);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file->isFile()) continue;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            if ($this->shouldExclude($relative, $exclude)) continue;
            $zip->addFile($file->getPathname(), $relative);
        }
        $zip->close();
        return $path;
    }

    /**
     * Extract zip carefully.
     */
    protected function extractUpdate($zipPath)
    {
        logger()->info("AutoUpdate: Starting extraction from: " . $zipPath);
        $zip = new ZipArchive;
        if ($zip->open($zipPath) === true) {
            $basePath = base_path();
            $excludes = config('updater.exclude', []);
            $rootFolder = '';
            
            logger()->info("AutoUpdate: ZIP opened successfully. Total files: " . $zip->numFiles);

            if ($zip->numFiles > 0) {
                // Get the first item's name to test for a possible root folder (e.g. "repo-master/")
                $firstItem = $zip->getNameIndex(0);
                $slashPos = strpos($firstItem, '/');
                if ($slashPos !== false) {
                    $possibleRoot = substr($firstItem, 0, $slashPos + 1);
                    $allMatch = true;
                    // Check if *all* files inside the zip start with this exact root folder
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        if (strpos($zip->getNameIndex($i), $possibleRoot) !== 0) {
                            $allMatch = false;
                            break;
                        }
                    }
                    if ($allMatch) {
                        $rootFolder = $possibleRoot;
                        logger()->info("AutoUpdate: Detected root folder inside ZIP: " . $rootFolder);
                    }
                }
            }

            $extractedCount = 0;
            $skippedCount = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $originalPath = $zip->getNameIndex($i);
                if ($rootFolder && strpos($originalPath, $rootFolder) === 0) {
                    $relativePath = substr($originalPath, strlen($rootFolder));
                } else {
                    $relativePath = $originalPath;
                }

                if (empty($relativePath) || $relativePath === '.' || $relativePath === '..') {
                    continue;
                }

                // Không cho phép ZIP ghi file ra ngoài thư mục ứng dụng.
                $normalized = str_replace('\\', '/', $relativePath);
                if (str_starts_with($normalized, '/') || preg_match('#(^|/)\.\.?(/|$)#', $normalized)) {
                    throw new Exception('Unsafe path in update archive: ' . $relativePath);
                }

                if ($this->shouldExclude($relativePath, $excludes)) {
                    $skippedCount++;
                    continue;
                }

                $fullPath = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);

                try {
                    if (str_ends_with($originalPath, '/')) {
                        if (!File::exists($fullPath)) {
                            File::makeDirectory($fullPath, 0755, true);
                        }
                    } else {
                        File::ensureDirectoryExists(dirname($fullPath));
                        $content = $zip->getFromIndex($i);
                        File::put($fullPath, $content);
                    }
                    $extractedCount++;
                } catch (\Exception $e) {
                    logger()->error("AutoUpdate: Failed to extract file: " . $relativePath . " - Error: " . $e->getMessage());
                    throw $e; // Re-throw to handle in update method fail
                }
            }
            $zip->close();
            logger()->info("AutoUpdate: Extraction completed. Extracted: " . $extractedCount . ", Skipped: " . $skippedCount);
        } else {
            logger()->error("AutoUpdate: Could not open ZIP file: " . $zipPath);
            throw new Exception('Could not open zip file.');
        }
    }

    /**
     * Pattern matching for exclusion.
     */
    protected function shouldExclude($filename, $excludes)
    {
        foreach ($excludes as $pattern) {
            if (fnmatch($pattern, $filename)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Persist version change.
     */
    protected function saveVersion($version)
    {
        $path = config_path('updater.php');
        $content = File::get($path);

        $newContent = preg_replace(
            "/'version'\s*=>\s*[\d.]+,|'version'\s*=>\s*'[\d.]+',/",
            "'version' => '$version',",
            $content
        );

        File::put($path, $newContent);
    }

    /**
     * Recreate storage symbolic link (Hostinger compatible).
     */
    public function recreateStorageLink()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            return false;
        }

        $linkPath = public_path('storage');
        $escapedLink = \escapeshellarg($linkPath);

        try {
            if (function_exists('exec')) {
                @\exec("rm -rf $escapedLink");
                @\exec("ln -s ../storage/app/public $escapedLink", $output, $returnCode);

                if ($returnCode === 0) {
                    return true;
                }
            }

            try {
                @Artisan::call('storage:link');
            } catch (Exception $e) {
            }

            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Check if the current environment is local.
     */
    protected function isLocal()
    {
        $localHosts = ['localhost', '127.0.0.1', '::1'];
        $currentHost = request()->getHost();

        if (in_array($currentHost, $localHosts)) {
            return true;
        }

        return false;
    }
}
