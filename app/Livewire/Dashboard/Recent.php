<?php

namespace App\Livewire\Dashboard;

use App\Models\Report;
use App\Models\User;
use Livewire\Component;

class Recent extends Component
{
    public function render()
    {
        return view('livewire.dashboard.recent', [
            'reports' => Report::with(['reporter', 'reportedUser'])
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
            'users' => User::with('profile')->latest()->limit(5)->get(),
        ]);
    }
}
