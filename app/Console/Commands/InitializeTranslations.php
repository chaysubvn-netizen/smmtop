<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TranslationService;

class InitializeTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:init';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialize default Vietnamese translations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Initializing default translations...');
        
        $translationService = new TranslationService();
        $translationService->initializeDefaultTranslations();
        
        $this->info('Default translations initialized successfully!');
        
        return Command::SUCCESS;
    }
}
