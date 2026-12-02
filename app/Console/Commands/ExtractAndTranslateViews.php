<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use App\Models\Translation;
use App\Services\TranslationService;

class ExtractAndTranslateViews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translate:extract-views {locale=en} {--source=vi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Extract Vietnamese text from blade views and create translations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $targetLocale = $this->argument('locale');
        $sourceLocale = $this->option('source');
        
        $this->info("Extracting Vietnamese text from views...");
        
        $viewsPath = resource_path('views/client');
        $vietnameseTexts = [];
        
        // Get all blade files
        $files = File::allFiles($viewsPath);
        
        foreach ($files as $file) {
            $content = File::get($file->getPathname());
            
            // Extract Vietnamese text (text between > and < that contains Vietnamese characters)
            preg_match_all('/>([^<]*[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ][^<]*)</u', $content, $matches);
            
            foreach ($matches[1] as $text) {
                $text = trim($text);
                // Skip empty, very short, or very long text
                if (strlen($text) < 2 || strlen($text) > 200) {
                    continue;
                }
                // Skip if contains PHP code or blade syntax
                if (strpos($text, '{{') !== false || strpos($text, '<?') !== false || strpos($text, '@') !== false) {
                    continue;
                }
                // Skip if already a translation key
                if (strpos($text, 'trans_db') !== false || strpos($text, '__(') !== false) {
                    continue;
                }
                
                if (!empty($text)) {
                    $vietnameseTexts[$text] = $text;
                }
            }
            
            // Also extract text from attributes like placeholder, title, alt, etc.
            preg_match_all('/(placeholder|title|alt|aria-label)="([^"]*[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ][^"]*)"/u', $content, $attrMatches);
            
            foreach ($attrMatches[2] as $text) {
                $text = trim($text);
                if (strlen($text) >= 2 && strlen($text) <= 200) {
                    $vietnameseTexts[$text] = $text;
                }
            }
        }
        
        $this->info("Found " . count($vietnameseTexts) . " Vietnamese texts");
        
        // Create translations
        $translationService = new TranslationService();
        $created = 0;
        
        foreach ($vietnameseTexts as $text) {
            // Create key from text (sanitize)
            $key = 'view.' . strtolower(preg_replace('/[^a-z0-9]+/i', '_', mb_substr($text, 0, 50)));
            
            // Check if already exists in Vietnamese
            $exists = Translation::where('key', $key)->where('locale', $sourceLocale)->exists();
            
            if (!$exists) {
                // Create Vietnamese translation
                Translation::create([
                    'key' => $key,
                    'locale' => $sourceLocale,
                    'value' => $text,
                    'group' => 'views',
                ]);
                $created++;
            }
        }
        
        $this->info("Created {$created} new Vietnamese translations");
        
        // Translate to target locale
        if ($targetLocale !== $sourceLocale) {
            $this->info("Translating to {$targetLocale}...");
            $translated = $translationService->translateToNewLanguage($targetLocale, $sourceLocale);
            $this->info("Translated {$translated} texts to {$targetLocale}");
        }
        
        return Command::SUCCESS;
    }
}

