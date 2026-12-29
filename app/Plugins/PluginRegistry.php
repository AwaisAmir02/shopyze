<?php

namespace App\Plugins;

/** The plugins a store can turn on, in the order they are offered. */
class PluginRegistry
{
    /** @var list<class-string<Plugin>> */
    private const PLUGINS = [
        SeoTools\SeoToolsPlugin::class,
    ];

    /** @var array<string, Plugin> */
    private array $plugins = [];

    public function __construct()
    {
        foreach (self::PLUGINS as $class) {
            $plugin = new $class();
            $this->plugins[$plugin->key()] = $plugin;
        }
    }

    /** @return array<string, Plugin> key => plugin */
    public function all(): array
    {
        return $this->plugins;
    }

    public function find(?string $key): ?Plugin
    {
        return $this->plugins[$key] ?? null;
    }
}
