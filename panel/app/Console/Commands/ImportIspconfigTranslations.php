<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportIspconfigTranslations extends Command
{
    protected $signature = 'rivocp:import-translations {--source= : Path to legacy interface/ directory}';

    protected $description = 'Import all existing ISPConfig *.lng translations into Laravel lang/<locale>/rivocp.php files';

    public function handle(): int
    {
        $source = $this->option('source') ?: realpath(base_path('../interface'));
        if (! $source || ! is_dir($source)) {
            $this->error("Legacy interface directory not found: {$source}");

            return self::FAILURE;
        }

        $locales = [];

        // 1. Global language files: interface/lib/lang/<locale>.lng
        foreach (glob($source.'/lib/lang/*.lng') ?: [] as $file) {
            $locale = pathinfo($file, PATHINFO_FILENAME);
            if (! preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $locale)) {
                continue;
            }
            $wb = $this->loadLngFile($file);
            $locales[$locale] = array_merge($locales[$locale] ?? [], $wb);
        }

        // 2. Module language files: interface/web/*/lib/lang/<locale>*.lng
        foreach (glob($source.'/web/*/lib/lang/*.lng') ?: [] as $file) {
            $basename = pathinfo($file, PATHINFO_FILENAME);
            if (preg_match('/^([a-z]{2})(?:_|$)/', $basename, $m)) {
                $locale = $m[1];
                $wb = $this->loadLngFile($file);
                $locales[$locale] = array_merge($locales[$locale] ?? [], $wb);
            }
        }

        ksort($locales);

        foreach ($locales as $locale => $translations) {
            ksort($translations);
            $dir = lang_path($locale);
            File::ensureDirectoryExists($dir);

            $export = "<?php\n\n// Auto-imported from legacy ISPConfig language files ({$locale})\nreturn ".var_export($translations, true).";\n";
            File::put($dir.'/rivocp.php', $export);
        }

        $this->info('Imported '.count($locales).' locales ('.implode(', ', array_keys($locales)).') into panel/lang/.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function loadLngFile(string $file): array
    {
        $wb = [];
        try {
            include $file;
        } catch (\Throwable) {
            return [];
        }

        $clean = [];
        if (is_array($wb)) {
            foreach ($wb as $k => $v) {
                if (is_string($k) && is_scalar($v)) {
                    $clean[$k] = (string) $v;
                }
            }
        }

        return $clean;
    }
}
