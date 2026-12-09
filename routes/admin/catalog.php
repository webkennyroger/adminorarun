<?php

use App\Livewire\Categories\CategoryIndex;
use App\Livewire\Challenges\ChallengeIndex;
use Illuminate\Support\Facades\Route;

// Catálogo (o administrador gere, o app só lê) e moderação de conteúdo criado por usuários do app.
// Incluído por routes/web.php dentro do grupo de middleware de administração.

Route::get('/admin/challenges', ChallengeIndex::class)->name('admin.challenges.index');
Route::get('/categories', CategoryIndex::class)->name('admin.categories.index');
