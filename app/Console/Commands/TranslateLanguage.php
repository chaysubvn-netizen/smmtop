<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TranslationService;
use App\Models\Language;

class TranslateLanguage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translate:language {locale} {--source=vi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Translate all existing translations to a new language';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $targetLocale = $this->argument('locale');
        $sourceLocale = $this->option('source');

        $this->info("Translating from {$sourceLocale} to {$targetLocale}...");
        
        $translationService = new TranslationService();
        $translated = $translationService->translateToNewLanguage($targetLocale, $sourceLocale);
        
        $this->info("Successfully translated {$translated} translations!");
        
        return Command::SUCCESS;
    }
}
