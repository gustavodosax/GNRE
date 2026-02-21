<?php

namespace App\Services\Plugins;

use App\Services\Plugins\Contracts\DocumentPluginInterface;
use App\Services\Plugins\Contracts\ScenarioPluginInterface;
use App\Services\Plugins\Documents\PluginCTeParser;
use App\Services\Plugins\Documents\PluginNFeParser;
use App\Services\Plugins\Scenarios\GnreScenarioDifalFcpPlugin;
use App\Services\Plugins\Scenarios\GnreScenarioIcmsStPlugin;
use App\Services\Plugins\Scenarios\GnreScenarioTransportPlugin;
use Illuminate\Contracts\Container\Container;

class PluginRegistry
{
    /**
     * @var array<string, class-string<DocumentPluginInterface>>
     */
    private array $documentPlugins = [
        'NFe' => PluginNFeParser::class,
        'CTe' => PluginCTeParser::class,
    ];

    /**
     * @var array<string, class-string<ScenarioPluginInterface>>
     */
    private array $scenarioPlugins = [
        'transporte' => GnreScenarioTransportPlugin::class,
        'difal_fcp' => GnreScenarioDifalFcpPlugin::class,
        'icms_st' => GnreScenarioIcmsStPlugin::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function documentPlugin(string $type): ?DocumentPluginInterface
    {
        $class = $this->documentPlugins[$type] ?? null;

        return $class ? $this->container->make($class) : null;
    }

    public function scenarioPlugin(string $slug): ?ScenarioPluginInterface
    {
        $class = $this->scenarioPlugins[$slug] ?? null;

        return $class ? $this->container->make($class) : null;
    }
}
