<?php

use App\Livewire\BlockedTerms\BlockedTermIndex;
use App\Livewire\Categories\CategoryIndex;
use App\Livewire\Challenges\ChallengeIndex;
use App\Livewire\Clubs\ClubIndex;
use App\Livewire\Plans\PlanIndex;
use App\Livewire\Plans\PlanShow;
use App\Livewire\Segments\SegmentIndex;
use Illuminate\Support\Facades\Route;

// Catálogo (o administrador gere, o app só lê) e moderação de conteúdo criado por usuários do app.
// Incluído por routes/web.php dentro do grupo de middleware de administração.

Route::get('/admin/challenges', ChallengeIndex::class)->name('admin.challenges.index');
Route::get('/categories', CategoryIndex::class)->name('admin.categories.index');

Route::get('/plans', PlanIndex::class)->name('admin.plans.index');
Route::get('/plans/{plan}', PlanShow::class)->whereNumber('plan')->name('admin.plans.show');

Route::get('/admin/segments', SegmentIndex::class)->name('admin.segments.index');
Route::get('/admin/clubs', ClubIndex::class)->name('admin.clubs.index');
Route::get('/admin/blocked-terms', BlockedTermIndex::class)->name('admin.blocked-terms.index');
