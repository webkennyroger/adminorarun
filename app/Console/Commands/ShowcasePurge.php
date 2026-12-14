<?php

namespace App\Console\Commands;

use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ShowcasePurge extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'showcase:purge
        {--dry-run : Só mostra o que seria removido}
        {--i-know-this-is-production : Obrigatório para apagar em produção}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove tudo o que o showcase:seed criou (usuários demo, conteúdo, vínculos do dono e arquivos), sem tocar no resto';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && app()->isProduction() && ! $this->option('i-know-this-is-production')) {
            $this->error('showcase:purge apaga dados e não roda em produção sem --i-know-this-is-production (use --dry-run para só ver).');

            return self::FAILURE;
        }

        if (! Schema::hasTable('showcase_records')) {
            $this->info('A tabela showcase_records não existe: não há nada do showcase para remover.');

            return self::SUCCESS;
        }

        $ctx = new ShowcaseContext;
        $modules = ShowcaseModules::discover();
        $recorded = $ctx->trackedModules();

        if ($recorded === []) {
            $this->info('Nada do showcase registrado: não há o que remover.');

            return self::SUCCESS;
        }

        // Do último para o primeiro módulo (dependentes antes das dependências); módulos sem classe vão por último.
        $order = [...array_reverse(array_keys($modules)), ...array_diff($recorded, array_keys($modules))];

        if ($dryRun) {
            $this->line('Simulação: nada será apagado. O purge removeria:');
            foreach ($order as $name) {
                $counts = $ctx->trackedCounts($name);
                if ($counts !== []) {
                    $this->line("  {$name}: ".$this->format($counts));
                }
            }
            $this->info('Total: '.$this->format($ctx->trackedCounts()).'.');

            return self::SUCCESS;
        }

        foreach ($order as $name) {
            if ($ctx->trackedCounts($name) === []) {
                continue;
            }

            $before = $ctx->trackedCounts($name);
            $ctx->beginModule($name);

            try {
                if (isset($modules[$name])) {
                    $modules[$name]->purge($ctx);
                }
                // Qualquer registro que o purge do módulo não tenha removido (ou de módulo sem classe) sai aqui.
                $ctx->purgeTracked($name);
            } catch (\Throwable $e) {
                $this->error("Purge do módulo {$name} falhou: ".$e->getMessage());
                $this->line('Nada foi esquecido: rode o comando de novo para continuar do ponto em que parou.');

                return self::FAILURE;
            }

            $this->info("{$name}: removidos ".$this->format($before));
        }

        return self::SUCCESS;
    }

    /** @param  array<string, int>  $counts */
    private function format(array $counts): string
    {
        $parts = [];
        foreach ($counts as $table => $total) {
            $parts[] = ($table === ShowcaseContext::FILES ? 'arquivos' : $table).' '.$total;
        }

        return implode(', ', $parts);
    }
}
