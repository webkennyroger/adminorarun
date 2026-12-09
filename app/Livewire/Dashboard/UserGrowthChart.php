<?php

namespace App\Livewire\Dashboard;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Component;

// Configurar Carbon para português
Carbon::setLocale('pt_BR');

class UserGrowthChart extends Component
{
    public $period = 'monthly'; // 'monthly', 'quarterly', 'yearly'

    // Users data
    public $totalUsers;

    public $currentPeriodUsers;

    public $usersGrowthPercentage;

    // Activities data
    public $totalActivities;

    public $currentPeriodActivities;

    public $activitiesGrowthPercentage;

    // Chart data arrays
    public $chartLabels = [];

    public $usersChartValues = [];

    public $activitiesChartValues = [];

    public function mount()
    {
        $this->loadChartData();
    }

    public function updatedPeriod()
    {
        $this->loadChartData();
    }

    public function setPeriod($period)
    {
        if (in_array($period, ['monthly', 'quarterly', 'yearly'], true)) {
            $this->period = $period;
            $this->loadChartData();
        }
    }

    public function loadChartData()
    {
        $this->totalUsers = User::count();
        $this->totalActivities = Activity::count();

        [$current, $previous] = $this->periodRanges();

        $this->currentPeriodUsers = User::whereBetween('created_at', $current)->count();
        $this->usersGrowthPercentage = $this->growth($this->currentPeriodUsers, User::whereBetween('created_at', $previous)->count());

        $this->currentPeriodActivities = Activity::whereBetween('created_at', $current)->count();
        $this->activitiesGrowthPercentage = $this->growth($this->currentPeriodActivities, Activity::whereBetween('created_at', $previous)->count());

        $buckets = $this->chartBuckets();
        $this->chartLabels = array_column($buckets, 'label');
        $this->usersChartValues = array_map(fn ($b) => User::whereBetween('created_at', $b['range'])->count(), $buckets);
        $this->activitiesChartValues = array_map(fn ($b) => Activity::whereBetween('created_at', $b['range'])->count(), $buckets);
    }

    /** Período atual (mês, trimestre ou ano) e o imediatamente anterior, como [início, fim]. */
    private function periodRanges(): array
    {
        $now = Carbon::now();

        return match ($this->period) {
            'quarterly' => [
                [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()],
                [$now->copy()->startOfQuarter()->subQuarter()->startOfQuarter(), $now->copy()->startOfQuarter()->subQuarter()->endOfQuarter()],
            ],
            'yearly' => [
                [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
                [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            ],
            default => [
                [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
                [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            ],
        };
    }

    /** 12 pontos do gráfico: últimos 12 dias, 12 semanas ou 12 meses, do mais antigo para hoje. */
    private function chartBuckets(): array
    {
        $buckets = [];

        for ($i = 11; $i >= 0; $i--) {
            $buckets[] = match ($this->period) {
                'quarterly' => $this->bucket(Carbon::now()->subWeeks($i)->startOfWeek(), Carbon::now()->subWeeks($i)->endOfWeek(), 'd M'),
                'yearly' => $this->bucket(Carbon::now()->subMonthsNoOverflow($i)->startOfMonth(), Carbon::now()->subMonthsNoOverflow($i)->endOfMonth(), 'M'),
                default => $this->bucket(Carbon::now()->subDays($i)->startOfDay(), Carbon::now()->subDays($i)->endOfDay(), 'd M'),
            };
        }

        return $buckets;
    }

    private function bucket(Carbon $start, Carbon $end, string $format): array
    {
        return ['label' => ucfirst($start->translatedFormat($format)), 'range' => [$start, $end]];
    }

    private function growth($current, $previous): float
    {
        if ($previous > 0) {
            return (($current - $previous) / $previous) * 100;
        }

        return $current > 0 ? 100 : 0;
    }

    public function render()
    {
        return view('livewire.dashboard.charts.user-growth-chart');
    }
}
