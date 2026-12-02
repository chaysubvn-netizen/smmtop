<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Http;

class PretranslateApplication extends Command
{
    protected $signature = 'translate:preload {locale=en} {--source=vi} {--dry-run}';

    protected $description = 'Extract static UI text and prebuild translations before pages render';

    public function handle(): int
    {
        $targetLocale = (string) $this->argument('locale');
        $sourceLocale = (string) $this->option('source');
        $texts = $this->extractTexts();

        $this->info('Found '.count($texts).' static Vietnamese UI strings.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        foreach ($texts as $text) {
            Translation::updateOrCreate(
                ['key' => $this->keyFor($text), 'locale' => $sourceLocale],
                ['value' => $text, 'group' => 'preloaded_ui']
            );
        }

        if ($targetLocale === $sourceLocale) {
            return self::SUCCESS;
        }

        $missing = collect($texts)->reject(function (string $text) use ($targetLocale): bool {
            return Translation::where('key', $this->keyFor($text))
                ->where('locale', $targetLocale)
                ->exists();
        })->values();

        $this->info('Translating '.$missing->count().' missing strings to '.$targetLocale.'...');
        $translated = 0;

        foreach ($missing->chunk(8) as $chunk) {
            $items = $chunk->values();
            $responses = Http::pool(fn (Pool $pool): array => $items->map(
                fn (string $text) => $pool->timeout(10)->get(
                    'https://translate.googleapis.com/translate_a/single',
                    ['client' => 'gtx', 'sl' => $sourceLocale, 'tl' => $targetLocale, 'dt' => 't', 'q' => $text]
                )
            )->all());

            foreach ($responses as $index => $response) {
                if (!$response->successful()) {
                    continue;
                }

                $value = collect($response->json()[0] ?? [])
                    ->map(fn ($segment) => is_array($segment) ? ($segment[0] ?? '') : '')
                    ->implode('');

                if (trim($value) === '') {
                    continue;
                }

                $sourceText = $items[$index];
                Translation::updateOrCreate(
                    ['key' => $this->keyFor($sourceText), 'locale' => $targetLocale],
                    ['value' => trim($value), 'group' => 'preloaded_ui']
                );
                $translated++;
            }

            $this->output->write('.');
        }

        $this->newLine();
        Cache::forget("translations_{$sourceLocale}");
        Cache::forget("translations_{$targetLocale}");
        $this->info("Stored {$translated} new {$targetLocale} translations.");

        return self::SUCCESS;
    }

    private function extractTexts(): array
    {
        $process = new Process(['node', base_path('scripts/extract-ui-strings.cjs')]);
        $process->setTimeout(60);
        $process->mustRun();

        $texts = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($texts)) {
            throw new \RuntimeException('The UI string extractor returned invalid data.');
        }

        return array_values(array_unique(array_filter($texts, 'is_string')));
    }
    private function keyFor(string $text): string
    {
        return 'preloaded_ui.'.sha1($text);
    }
}
