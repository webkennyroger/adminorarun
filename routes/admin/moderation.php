<?php

use App\Livewire\Activities\ActivityList;
use App\Livewire\Chat\ChatIndex;
use App\Livewire\Comments\CommentIndex;
use App\Livewire\Feed\FeedIndex;
use App\Livewire\Reports\ReportIndex;
use App\Livewire\Stories\StoryIndex;
use Illuminate\Support\Facades\Route;

// Moderação de conteúdo do app (banco Supabase). Incluído no grupo auth + check.admin.or.manager de routes/web.php.
Route::get('/admin/reports', ReportIndex::class)->name('admin.reports.index');
Route::get('/admin/feed', FeedIndex::class)->name('admin.feed.index');
Route::get('/activities', ActivityList::class)->name('admin.activities.index');
Route::get('/admin/comments', CommentIndex::class)->name('admin.comments.index');
Route::get('/admin/stories', StoryIndex::class)->name('admin.stories.index');
Route::get('/admin/chat', ChatIndex::class)->name('admin.chat.index');
