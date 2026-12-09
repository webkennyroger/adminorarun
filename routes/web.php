<?php

use App\Livewire\Audit\AuditIndex;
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

    // Profile Settings Routes
    Volt::route('profile/edit', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');
    Volt::route('settings/two-factor', 'settings.two-factor')
        ->name('two-factor.show')
        ->middleware('password.confirm');

    // Catálogo sobre o Supabase (desafios, categorias, planos de treino, segmentos, clubes, termos bloqueados)
    require __DIR__.'/admin/catalog.php';

    // Moderação sobre o Supabase (denúncias, feed, atividades, comentários, stories e chat)
    require __DIR__.'/admin/moderation.php';
});
