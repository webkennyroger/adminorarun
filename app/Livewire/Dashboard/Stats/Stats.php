<?php

namespace App\Livewire\Dashboard\Stats;

use App\Models\Activity;
use App\Models\Message;
use App\Models\Report;
use App\Models\Support;
use App\Models\User;
use Livewire\Component;

class Stats extends Component
{
    public $totalUsers;

    public $newUsers;

    public $freeUsers;

    public $premiumUsers;

    public $totalActivities;

    public $newActivities;

    public $pendingReports;

    public $openTickets;

    public $unreadMessages;

    public function mount()
    {
        $week = now()->subDays(7);

        $this->totalUsers = User::count();
        $this->newUsers = User::where('created_at', '>=', $week)->count();

        // Assinantes: usuários com plano diferente de gratuito no perfil
        $this->premiumUsers = User::whereHas('profile', function ($query) {
            $query->whereNotNull('plan')
                ->where('plan', '!=', '')
                ->where('plan', '!=', 'free');
        })->count();

        // Gratuitos: plano 'free', vazio ou sem perfil
        $this->freeUsers = $this->totalUsers - $this->premiumUsers;

        $this->totalActivities = Activity::count();
        $this->newActivities = Activity::where('created_at', '>=', $week)->count();

        $this->pendingReports = Report::where('status', 'pending')->count();
        $this->openTickets = Support::whereIn('status', ['pending', 'open'])->count();
        $this->unreadMessages = Message::where('receiver_id', auth()->id())->whereNull('read_at')->count();
    }

    public function render()
    {
        return view('livewire.dashboard.stats.stats');
    }
}
