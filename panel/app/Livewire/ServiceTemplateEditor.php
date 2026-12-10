<?php

namespace App\Livewire;

use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Templates\Models\ServiceTemplateOverride;
use RivoCP\Templates\Services\ServiceTemplateRegistry;

class ServiceTemplateEditor extends Component
{
    public int $serverId = 1;

    public string $categoryFilter = 'all';

    public string $selectedTemplate = 'nginx_vhost.conf.master';

    public string $viewMode = 'editor'; // editor | preview | diff

    public string $sampleDomain = 'example.org';

    public string $editorContent = '';

    /** @var list<string> */
    public array $validationErrors = [];

    public function mount(int $serverId = 1): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $this->serverId = $serverId;
        $this->loadTemplate($this->selectedTemplate);
    }

    public function selectTemplate(string $templateName): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! ServiceTemplateRegistry::isAllowed($templateName)) {
            return;
        }
        $this->selectedTemplate = $templateName;
        $this->viewMode = 'editor';
        $this->loadTemplate($templateName);
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['editor', 'preview', 'diff'], true)) {
            $this->viewMode = $mode;
            $this->validationErrors = ServiceTemplateRegistry::validate($this->selectedTemplate, $this->editorContent);
        }
    }

    public function insertVariable(string $varName): void
    {
        if (! preg_match('/^[a-z0-9_]+$/i', $varName)) {
            return;
        }
        $snippet = "<tmpl_var name='{$varName}'>";
        $this->editorContent = rtrim($this->editorContent, "\r\n")."\n{$snippet}\n";
    }

    public function saveOverride(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $this->validationErrors = ServiceTemplateRegistry::validate($this->selectedTemplate, $this->editorContent);
        if (! empty($this->validationErrors)) {
            Notification::make()
                ->title('Template-Validierung fehlgeschlagen')
                ->body(implode(' ', $this->validationErrors))
                ->danger()
                ->send();

            return;
        }

        $meta = ServiceTemplateRegistry::catalog()[$this->selectedTemplate];

        if (Schema::hasTable('rivo_service_template_overrides')) {
            $existing = ServiceTemplateOverride::query()
                ->where('server_id', $this->serverId)
                ->where('template_name', $this->selectedTemplate)
                ->first();

            ServiceTemplateOverride::query()->updateOrCreate(
                [
                    'server_id' => $this->serverId,
                    'template_name' => $this->selectedTemplate,
                ],
                [
                    'category' => $meta['category'],
                    'previous_content' => $existing?->content,
                    'content' => $this->editorContent,
                    'status' => 'pending',
                    'last_error' => null,
                    'updated_by' => auth()->user()?->username ?? 'admin',
                ]
            );
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_service_templates',
                action: 'u',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: [
                    'server_id' => $this->serverId,
                    'template_name' => $this->selectedTemplate,
                    'service' => $meta['service'],
                    'content' => $this->editorContent,
                ],
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title("Override für „{$this->selectedTemplate}“ gespeichert")
            ->body('rivocpd schreibt das Update-sichere Override nach /usr/local/rivocp/server/conf-custom/ und validiert die Dienst-Konfiguration (mit Auto-Rollback bei Fehler).')
            ->success()
            ->send();
    }

    public function resetToDefault(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        if (! ServiceTemplateRegistry::isAllowed($this->selectedTemplate)) {
            return;
        }
        $meta = ServiceTemplateRegistry::catalog()[$this->selectedTemplate];

        if (Schema::hasTable('rivo_service_template_overrides')) {
            ServiceTemplateOverride::query()
                ->where('server_id', $this->serverId)
                ->where('template_name', $this->selectedTemplate)
                ->delete();
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_service_templates',
                action: 'd',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [
                    'server_id' => $this->serverId,
                    'template_name' => $this->selectedTemplate,
                    'service' => $meta['service'],
                ],
                newRecord: [],
                serverId: $this->serverId,
            );
        }

        $this->editorContent = ServiceTemplateRegistry::readMaster($this->selectedTemplate);
        $this->validationErrors = [];

        Notification::make()
            ->title("„{$this->selectedTemplate}“ auf Standard zurückgesetzt")
            ->body('Das conf-custom-Override wurde entfernt und das mitgelieferte Master-Template ist wieder aktiv.')
            ->success()
            ->send();
    }

    private function loadTemplate(string $templateName): void
    {
        $override = null;
        if (Schema::hasTable('rivo_service_template_overrides')) {
            $override = ServiceTemplateOverride::query()
                ->where('server_id', $this->serverId)
                ->where('template_name', $templateName)
                ->first();
        }

        $this->editorContent = $override
            ? (string) $override->content
            : ServiceTemplateRegistry::readMaster($templateName);
        $this->validationErrors = [];
    }

    public function render()
    {
        $catalog = ServiceTemplateRegistry::catalog();
        $overrides = Schema::hasTable('rivo_service_template_overrides')
            ? ServiceTemplateOverride::query()
                ->where('server_id', $this->serverId)
                ->pluck('status', 'template_name')
                ->all()
            : [];

        $filtered = array_filter(
            $catalog,
            fn (array $meta): bool => $this->categoryFilter === 'all' || $meta['category'] === $this->categoryFilter
        );

        $currentMeta = $catalog[$this->selectedTemplate] ?? reset($catalog);
        $masterContent = ServiceTemplateRegistry::readMaster($this->selectedTemplate);
        $hasOverride = array_key_exists($this->selectedTemplate, $overrides);

        return view('livewire.service-template-editor', [
            'templates' => $filtered,
            'overrides' => $overrides,
            'currentMeta' => $currentMeta,
            'hasOverride' => $hasOverride,
            'previewOutput' => $this->viewMode === 'preview'
                ? ServiceTemplateRegistry::preview($this->selectedTemplate, $this->editorContent, $this->sampleDomain)
                : '',
            'diffLines' => $this->viewMode === 'diff'
                ? ServiceTemplateRegistry::diff($masterContent, $this->editorContent)
                : [],
        ]);
    }
}
