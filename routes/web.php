<?php

use App\Livewire\Activities\ActivityList;
use App\Livewire\Audit\AuditIndex;
use App\Livewire\Categories\CategoryIndex;
use App\Livewire\Challenges\ChallengeIndex;
use App\Livewire\Chat\ChatIndex;
use App\Livewire\Clubs\ClubIndex;
use App\Livewire\Comments\CommentIndex;
use App\Livewire\Feed\FeedIndex;
use App\Livewire\Plans\PlanIndex;
use App\Livewire\Reports\ReportIndex;
use App\Livewire\Segments\SegmentIndex;
use App\Livewire\Stories\StoryIndex;
use App\Livewire\Users\UserIndex;
use App\Livewire\Users\UserShow;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})
    ->middleware(['auth', 'verified', 'check.admin.or.manager'])
    ->name('dashboard');

// Esta aplicação web é exclusiva para administradores e gerentes do painel. O app Ora (mobile) fala
// direto com o Supabase: não há API nem cadastro público aqui.
Route::middleware(['auth', 'check.admin.or.manager'])->group(function () {
    // Usuários do app (Supabase) e auditoria das ações do administrador
    Route::get('/users', UserIndex::class)->name('admin.users.index');
    Route::get('/users/{user}', UserShow::class)->name('admin.users.show');
    Route::get('/admin/audit', AuditIndex::class)->name('admin.audit.index');

    // Rota de Gerenciamento de Desafios Mensais (Admin)
    Route::get('/admin/challenges', ChallengeIndex::class)->name('admin.challenges.index');

    // Sincronização total com o app — feed, moderação e comunidade (Admin)
    Route::get('/admin/feed', FeedIndex::class)->name('admin.feed.index');
    Route::get('/admin/comments', CommentIndex::class)->name('admin.comments.index');
    Route::get('/admin/clubs', ClubIndex::class)->name('admin.clubs.index');
    Route::get('/admin/chat', ChatIndex::class)->name('admin.chat.index');
    Route::get('/admin/stories', StoryIndex::class)->name('admin.stories.index');
    Route::get('/admin/segments', SegmentIndex::class)->name('admin.segments.index');
    Route::get('/admin/reports', ReportIndex::class)->name('admin.reports.index');

    // Rota de Gerenciamento de Categorias (create/edit vivem no modal do próprio CategoryIndex)
    Route::get('/categories', CategoryIndex::class)->name('categories.index');

    // Subscription Plans Management
    Route::get('/plans', PlanIndex::class)->name('plans.index');

    // Rota de Gerenciamento de Atividades
    Route::get('/activities', ActivityList::class)->name('activities.index');

    // Profile Settings Routes
    Volt::route('profile/edit', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');
    Volt::route('settings/two-factor', 'settings.two-factor')
        ->name('two-factor.show')
        ->middleware('password.confirm');
});
