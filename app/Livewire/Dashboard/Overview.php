<?php

namespace App\Livewire\Dashboard;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

/**
 * Visão geral do app Ora: contagens lidas direto do Supabase. Falha de conexão vira aviso na tela.
 */
class Overview extends Component
{
    /** Dias do gráfico de novos cadastros. */
    private const CHART_DAYS = 30;

    public bool $unavailable = false;

    /** @var array<string, int> */
    public array $stats = [];

    /** @var list<string> */
    public array $chartLabels = [];

    /** @var list<int> */
    public array $chartValues = [];

    public function mount(): void
    {
        try {
            $this->load();
        } catch (Throwable $e) {
            report($e);
            $this->unavailable = true;
        }
    }

    private function load(): void
    {
        $db = DB::connection('supabase');
        $now = now();

        $this->stats = [
            'users' => $db->table('profiles')->count(),
            'active_7d' => $db->table('private.admin_auth_users')->where('last_sign_in_at', '>=', $now->copy()->subDays(7))->count(),
            'new_7d' => $db->table('profiles')->where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'new_30d' => $db->table('profiles')->where('created_at', '>=', $now->copy()->subDays(30))->count(),
            'activities' => $db->table('activities')->count(),
            'posts' => $db->table('posts')->count(),
            'clubs' => $db->table('clubs')->whereNull('deleted_at')->count(),
            'open_reports' => $db->table('reports')->where('status', 'pending')->count(),
        ];

        // Cadastros por dia (no fuso do painel); dias sem cadastro entram com zero.
        $since = $now->copy()->startOfDay()->subDays(self::CHART_DAYS - 1);
        $perDay = $db->table('profiles')
            ->selectRaw('(created_at at time zone ?)::date as day, count(*) as total', [config('app.timezone')])
            ->where('created_at', '>=', $since)
            ->groupByRaw('1')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];
        for ($day = $since->copy(); $day->lte($now); $day->addDay()) {
            $labels[] = $day->format('d/m');
            $values[] = (int) ($perDay[$day->toDateString()] ?? 0);
        }

        $this->chartLabels = $labels;
        $this->chartValues = $values;
    }

    public function render()
    {
        return view('livewire.dashboard.overview');
    }
}
