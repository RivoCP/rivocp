<?php

namespace App\Livewire;

use App\Models\WebDomain;
use Livewire\Component;

class WebsiteLogsManager extends Component
{
    public WebDomain $record;

    public string $logType = 'error';

    public int $lines = 80;

    public string $filter = '';

    public function setLogType(string $type): void
    {
        if (in_array($type, ['error', 'access'], true)) {
            $this->logType = $type;
        }
    }

    /**
     * Safely resolve the website's log file path (prevents path traversal).
     */
    private function resolveLogPath(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        if ($domain === '' || str_contains($domain, '..') || str_contains($domain, '/')) {
            return null;
        }

        $docRoot = rtrim((string) ($this->record->document_root ?? ''), '/');
        $fileName = $this->logType === 'access' ? 'access.log' : 'error.log';

        $candidates = [];
        if ($docRoot !== '' && ! str_contains($docRoot, '..')) {
            $candidates[] = $docRoot . '/log/' . $fileName;
            $candidates[] = $docRoot . '/log/' . date('Ymd') . '-' . $fileName;
        }
        $candidates[] = "/var/log/rivocp/httpd/{$domain}/{$fileName}";
        $candidates[] = "/var/log/nginx/{$domain}.{$fileName}";

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function tailFile(string $path, int $maxLines): array
    {
        $maxLines = max(10, min(300, $maxLines));
        $fp = @fopen($path, 'rb');
        if (! $fp) {
            return [];
        }

        $size = @filesize($path) ?: 0;
        $chunkSize = min($size, 65536);
        if ($size > $chunkSize) {
            fseek($fp, -$chunkSize, SEEK_END);
        }
        $data = (string) fread($fp, max(1, $chunkSize));
        fclose($fp);

        $all = preg_split('/\r\n|\r|\n/', trim($data)) ?: [];
        if ($this->filter !== '') {
            $needle = strtolower($this->filter);
            $all = array_values(array_filter($all, fn (string $line): bool => str_contains(strtolower($line), $needle)));
        }

        return array_slice($all, -$maxLines);
    }

    public function render()
    {
        $path = $this->resolveLogPath();
        $entries = $path !== null ? $this->tailFile($path, $this->lines) : [];

        return view('livewire.website-logs-manager', [
            'logPath' => $path,
            'entries' => $entries,
        ]);
    }
}
