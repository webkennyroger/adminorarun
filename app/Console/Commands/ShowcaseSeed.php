<?php

namespace App\Console\Commands;

use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\ShowcaseModules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ShowcaseSeed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'showcase:seed
        {--only=* : Roda só estes módulos (ex.: --only=users,activities); sem a opção, roda todos em ordem de dependência}
        {--i-know-this-is-production : Obrigatório para rodar em produção}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Popula o app com dados fictícios de demonstração (usuários, atividades, feed, clubes...). Desfaça com showcase:purge';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('i-know-this-is-production')) {
            $this->error('showcase:seed cria dados fictícios de demonstração e não roda em produção sem --i-know-this-is-production.');

            return self::FAILURE;
        }

        if (! Schema::hasTable('showcase_records')) {
            $this->error('A tabela showcase_records não existe: rode as migrations antes.');

            return self::FAILURE;
        }

        $modules = ShowcaseModules::discover();
        $selected = $this->selectModules($modules);
        if ($selected === null) {
            return self::FAILURE;
        }

        if ($selected === []) {
            $this->warn('Nenhum módulo encontrado.');

            return self::SUCCESS;
        }

        if (app()->isProduction()) {
            $this->warn('Rodando em PRODUÇÃO por pedido explícito: os dados demo ficam visíveis para os usuários reais.');
        }

        $ctx = new ShowcaseContext;
        if ($ctx->usesFixedPassword()) {
            $this->warn('SHOWCASE_PASSWORD definida: todos os usuários demo usarão essa senha (uso local).');
        } elseif ((string) env('SHOWCASE_PASSWORD', '') !== '') {
            $this->warn('SHOWCASE_PASSWORD ignorada em produção: os usuários demo recebem senhas aleatórias.');
        }

        foreach ($selected as $name => $module) {
            $missing = array_filter($module->dependsOn(), fn ($dependency) => ! isset($selected[$dependency]));
            if ($missing !== []) {
                $this->line("  ({$name} depende de ".implode(', ', $missing).' e assume que já rodaram antes)');
            }

            $ctx->beginModule($name);
            $before = $ctx->trackedCounts($name);
            $started = microtime(true);

            try {
                $module->run($ctx);
            } catch (\Throwable $e) {
                $this->error("Módulo {$name} falhou: ".$e->getMessage());
                $this->line('Os módulos são idempotentes: corrija e rode de novo, ou use showcase:purge para limpar.');

                return self::FAILURE;
            }

            $this->info(sprintf('%s: %s (%.1fs)', $name, $this->describe($before, $ctx->trackedCounts($name)), microtime(true) - $started));
        }

        $stats = $ctx->images()->stats();
        $this->line(sprintf(
            'Imagens: %d baixadas, %d do cache, %d de reserva (GD)%s.',
            $stats['downloaded'], $stats['cached'], $stats['fallbacks'], $stats['offline'] ? ', sem rede' : '',
        ));
        if ($ctx->images()->isPlaceholder()) {
            $this->warn('images.json ainda é o manifesto provisório (picsum): as fotos não são de pessoas nem de corrida.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, ShowcaseModule>  $modules
     * @return array<string, ShowcaseModule>|null null se algum nome de --only não existe
     */
    private function selectModules(array $modules): ?array
    {
        $only = [];
        foreach ((array) $this->option('only') as $value) {
            foreach (explode(',', (string) $value) as $name) {
                if (trim($name) !== '') {
                    $only[] = strtolower(trim($name));
                }
            }
        }

        if ($only === []) {
            return $modules;
        }

        $unknown = array_diff($only, array_keys($modules));
        if ($unknown !== []) {
            $this->error('Módulo(s) desconhecido(s): '.implode(', ', $unknown).'. Disponíveis: '.implode(', ', array_keys($modules)).'.');

            return null;
        }

        return array_filter($modules, fn ($module, $name) => in_array($name, $only, true), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Resumo "tabela: +N" do que o módulo registrou nesta execução (sem segredos: só contagens).
     *
     * @param  array<string, int>  $before
     * @param  array<string, int>  $after
     */
    private function describe(array $before, array $after): string
    {
        $parts = [];
        foreach ($after as $table => $total) {
            $added = $total - ($before[$table] ?? 0);
            $label = $table === ShowcaseContext::FILES ? 'arquivos' : $table;
            $parts[] = $added > 0 ? "{$label} +{$added}" : "{$label} {$total} (já existiam)";
        }

        return $parts === [] ? 'nada novo' : implode(', ', $parts);
    }
}
