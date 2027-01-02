<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class MailDomainLogsQueueManager extends Component
{
    public MailDomain $record;

    public string $search = '';

    /** @var array<int, array{line: string, status: string}> */
    public array $logEntries = [];

    /** @var array<int, array{queue_id: string, sender: string, recipients: string, size: int, reason: string}> */
    public array $queueItems = [];

    public bool $isAdmin = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->isAdmin = $user && method_exists($user, 'isAdmin') && $user->isAdmin();
        $this->refreshAll();
    }

    public function updatedSearch(): void
    {
        $this->loadLogs();
    }

    public function refreshAll(): void
    {
        $this->loadLogs();
        if ($this->isAdmin) {
            $this->loadQueue();
        }
    }

    public function loadLogs(): void
    {
        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        $this->logEntries = [];
        if ($domain === '') {
            return;
        }

        $raw = '';
        $logPath = '/var/log/mail.log';
        if (is_file($logPath) && is_readable($logPath)) {
            $fp = @fopen($logPath, 'rb');
            if ($fp) {
                $size = filesize($logPath) ?: 0;
                $chunk = min($size, 524288); // last 512 KB
                if ($chunk > 0) {
                    fseek($fp, -$chunk, SEEK_END);
                }
                $raw = (string) fread($fp, $chunk ?: 1);
                fclose($fp);
            }
        }

        // Fallback for Ubuntu 24.04/26.04 & Debian 12/13 (systemd-journald without rsyslog mail.log)
        if (trim($raw) === '' && PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/bin/journalctl')) {
            $raw = (string) \rivo_shell_exec('/usr/bin/journalctl -u postfix -u postfix@- -u dovecot -u rspamd -n 600 --no-pager --output=short-iso 2>/dev/null');
        }

        if (trim($raw) === '') {
            return;
        }

        $lines = array_reverse(explode("\n", $raw));
        $needle = strtolower(trim($this->search));
        $entries = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $lower = strtolower($line);
            if (! str_contains($lower, '@' . $domain) && ! str_contains($lower, $domain)) {
                continue;
            }
            if ($needle !== '' && ! str_contains($lower, $needle)) {
                continue;
            }

            $status = 'info';
            if (str_contains($lower, 'status=sent')) {
                $status = 'sent';
            } elseif (str_contains($lower, 'status=deferred') || str_contains($lower, 'greylist')) {
                $status = 'deferred';
            } elseif (str_contains($lower, 'reject') || str_contains($lower, 'status=bounced')) {
                $status = 'rejected';
            } elseif (str_contains($lower, 'spam')) {
                $status = 'spam';
            }

            $entries[] = ['line' => $line, 'status' => $status];
            if (count($entries) >= 80) {
                break;
            }
        }

        $this->logEntries = $entries;
    }

    public function loadQueue(): void
    {
        $this->queueItems = [];
        if (! $this->isAdmin) {
            return;
        }

        $raw = \rivo_shell_exec('postqueue -j 2>/dev/null');
        if (! is_string($raw) || trim($raw) === '') {
            return;
        }

        foreach (explode("\n", trim($raw)) as $line) {
            $decoded = json_decode($line, true);
            if (! is_array($decoded) || empty($decoded['queue_id'])) {
                continue;
            }
            $rcpts = [];
            $reason = '';
            foreach ((array) ($decoded['recipients'] ?? []) as $r) {
                if (! empty($r['address'])) {
                    $rcpts[] = (string) $r['address'];
                }
                if ($reason === '' && ! empty($r['delay_reason'])) {
                    $reason = (string) $r['delay_reason'];
                }
            }
            $this->queueItems[] = [
                'queue_id' => (string) $decoded['queue_id'],
                'sender' => (string) ($decoded['sender'] ?? 'MAILER-DAEMON'),
                'recipients' => implode(', ', $rcpts),
                'size' => (int) ($decoded['message_size'] ?? 0),
                'reason' => $reason,
            ];
            if (count($this->queueItems) >= 50) {
                break;
            }
        }
    }

    public function flushQueue(): void
    {
        if (! $this->isAdmin) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_mail_queue_action',
                action: 'i',
                primaryField: 'domain_id',
                primaryId: (int) $this->record->domain_id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'operation' => 'postfix_queue_flush',
                    'domain' => (string) $this->record->domain,
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        Notification::make()
            ->title('Postfix-Warteschlange wird neu zugestellt (Flush eingereiht)')
            ->success()
            ->send();
    }

    public function deleteQueueItem(string $queueId): void
    {
        if (! $this->isAdmin || ! preg_match('/^[A-Za-z0-9]+$/', $queueId)) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_mail_queue_action',
                action: 'd',
                primaryField: 'queue_id',
                primaryId: $queueId,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'operation' => 'postfix_queue_delete',
                    'queue_id' => $queueId,
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        Notification::make()
            ->title("Queue-Eintrag {$queueId} zum Löschen vorgemerkt")
            ->warning()
            ->send();

        $this->loadQueue();
    }

    public function render()
    {
        return view('livewire.mail-domain-logs-queue-manager');
    }
}
