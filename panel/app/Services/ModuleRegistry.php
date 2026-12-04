<?php

namespace App\Services;

use App\Contracts\RivoModule;
use App\Models\Server;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Central registry for all RivoCP service modules.
 *
 * Handles module discovery, enable/disable toggles, multi-server capability
 * resolution (matching each service to the cluster nodes that run it),
 * and automatic OpenAPI v1 route registration.
 */
class ModuleRegistry
{
    /** @var array<string, RivoModule> */
    private array $modules = [];

    public function __construct()
    {
        foreach (config('rivocp.modules', []) as $class) {
            if (is_string($class) && class_exists($class)) {
                $instance = app($class);
                if ($instance instanceof RivoModule) {
                    $this->register($instance);
                }
            }
        }
    }

    public function register(RivoModule $module): void
    {
        $this->modules[$module->id()] = $module;
    }

    /**
     * @return Collection<string, RivoModule>
     */
    public function all(): Collection
    {
        return collect($this->modules);
    }

    /**
     * @return Collection<string, RivoModule>
     */
    public function enabled(): Collection
    {
        $disabled = array_unique(array_merge(
            config('rivocp.disabled_modules', []),
            app(ExtensionCatalogService::class)->disabledModuleIds()
        ));

        return $this->all()->reject(
            fn (RivoModule $m) => in_array($m->id(), $disabled, true)
        );
    }

    public function get(string $id): ?RivoModule
    {
        return $this->modules[$id] ?? null;
    }

    public function isEnabled(string $id): bool
    {
        return $this->enabled()->has($id);
    }

    /**
     * Returns active cluster servers that provide at least one of the given
     * RivoCP server role columns (e.g. ['mail_server'] or ['file_server', 'web_server']).
     *
     * @param  array<int, string>  $capabilities
     * @return Collection<int, Server>
     */
    public function serversForCapabilities(array $capabilities): Collection
    {
        if (empty($capabilities)) {
            return Server::query()->where('active', 1)->orderBy('server_id')->get();
        }

        return Server::query()
            ->where('active', 1)
            ->where(function ($query) use ($capabilities) {
                foreach ($capabilities as $column) {
                    $query->orWhere($column, 1);
                }
            })
            ->orderBy('server_id')
            ->get();
    }

    /**
     * Key/value options [server_id => server_name] for Filament Select fields,
     * filtered strictly to nodes supporting the module's server role(s).
     *
     * @return array<int, string>
     */
    public function serverOptionsForModule(string $moduleId): array
    {
        $module = $this->get($moduleId);
        $capabilities = $module ? $module->serverCapabilities() : [];

        return $this->serversForCapabilities($capabilities)
            ->pluck('server_name', 'server_id')
            ->all();
    }

    /**
     * Mounts every enabled module's REST API routes under `/api/v1/{prefix}`.
     */
    public function registerApiRoutes(): void
    {
        foreach ($this->enabled() as $module) {
            $path = $module->apiRoutesPath();
            if ($path !== null && is_file($path)) {
                Route::prefix('v1/' . trim($module->apiPrefix(), '/'))
                    ->name('api.v1.' . $module->id() . '.')
                    ->group($path);
            }
        }
    }

    /**
     * Boots all observers declared by enabled modules.
     */
    public function bootObservers(): void
    {
        foreach ($this->enabled() as $module) {
            $module->registerObservers();
        }
    }
}
