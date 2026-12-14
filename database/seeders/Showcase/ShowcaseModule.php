<?php

namespace Database\Seeders\Showcase;

/**
 * Um módulo do seeder de demonstração. As subclasses ficam em `Modules/<Nome>Module.php` e são descobertas
 * automaticamente (ver ShowcaseModules): não há lista central para editar.
 *
 * `run()` deve ser idempotente (rodar duas vezes não duplica) e registrar tudo o que cria em `$ctx->track()`,
 * `$ctx->insertTracked()` ou `$ctx->trackFile()`. O `purge()` padrão apaga o que o módulo registrou, do mais novo
 * para o mais antigo; só sobrescreva se precisar de algo além disso.
 */
abstract class ShowcaseModule
{
    /** Nome curto e único em minúsculas (ex.: `users`, `activities`); é o valor de `--only` e de `dependsOn()`. */
    abstract public function name(): string;

    abstract public function run(ShowcaseContext $ctx): void;

    /**
     * Nomes dos módulos que precisam ter rodado antes deste.
     *
     * @return list<string>
     */
    public function dependsOn(): array
    {
        return [];
    }

    public function purge(ShowcaseContext $ctx): void
    {
        $ctx->purgeTracked($this->name());
    }
}
