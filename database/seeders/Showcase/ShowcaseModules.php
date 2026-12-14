<?php

namespace Database\Seeders\Showcase;

use RuntimeException;

/**
 * Descobre os módulos (arquivos `Modules/*Module.php`) e os ordena por `dependsOn()`.
 */
final class ShowcaseModules
{
    public const NAMESPACE = 'Database\\Seeders\\Showcase\\Modules\\';

    /**
     * Todos os módulos da pasta, indexados pelo nome e já em ordem de execução.
     *
     * @return array<string, ShowcaseModule>
     */
    public static function discover(?string $directory = null): array
    {
        $directory ??= __DIR__.'/Modules';

        $modules = [];
        foreach (glob(rtrim($directory, '/\\').'/*Module.php') ?: [] as $file) {
            $class = self::NAMESPACE.basename($file, '.php');
            if (! class_exists($class, true)) {
                require_once $file;
            }
            if (! class_exists($class) || ! is_subclass_of($class, ShowcaseModule::class)) {
                continue;
            }

            $module = new $class;
            if (isset($modules[$module->name()])) {
                throw new RuntimeException("Dois módulos com o nome \"{$module->name()}\" ({$class}).");
            }
            $modules[$module->name()] = $module;
        }

        return self::order($modules);
    }

    /**
     * Ordenação topológica estável (empates em ordem alfabética do nome).
     *
     * @param  array<string, ShowcaseModule>  $modules
     * @return array<string, ShowcaseModule>
     */
    public static function order(array $modules): array
    {
        ksort($modules);

        foreach ($modules as $name => $module) {
            foreach ($module->dependsOn() as $dependency) {
                if (! isset($modules[$dependency])) {
                    throw new RuntimeException("O módulo \"{$name}\" depende de \"{$dependency}\", que não existe.");
                }
            }
        }

        $ordered = [];
        $pending = $modules;
        while ($pending !== []) {
            $progressed = false;
            foreach ($pending as $name => $module) {
                if (array_diff($module->dependsOn(), array_keys($ordered)) === []) {
                    $ordered[$name] = $module;
                    unset($pending[$name]);
                    $progressed = true;
                    break;
                }
            }

            if (! $progressed) {
                throw new RuntimeException('Dependência circular entre os módulos: '.implode(', ', array_keys($pending)).'.');
            }
        }

        return $ordered;
    }
}
