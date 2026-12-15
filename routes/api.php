<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\ActivityImportController;
use App\Http\Controllers\Api\AppleAuthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientErrorController;
use App\Http\Controllers\Api\ClubController;
use App\Http\Controllers\Api\ClubEventController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PollController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaveController;
use App\Http\Controllers\Api\SegmentController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\StoryController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TrainingPlanController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserDataController;
use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:api-auth');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-auth');
Route::post('/auth/google', [AuthController::class, 'googleLogin'])->middleware('throttle:api-auth');
Route::post('/auth/apple', [AppleAuthController::class, 'login'])->middleware('throttle:api-auth');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:api-auth');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:api-auth');

// Relatório de erros não tratados do app (auth opcional; só grava em log)
Route::post('/client-errors', [ClientErrorController::class, 'store'])
    ->middleware('throttle:client-errors');

// App Version Check
Route::get('/app-version', function (Request $request) {
    $ios = $request->query('platform') === 'ios';

    return response()->json([
        'version' => config($ios ? 'mobile.ios_version' : 'mobile.android_version'), // Versão atual no servidor
        'build' => config('mobile.build'),
        'url' => config($ios ? 'mobile.store_url' : 'mobile.play_url') ?: null, // Onde baixar a nova versão
        'message' => config('mobile.update_message'),
        'update_required' => (bool) config('mobile.update_required'),
    ]);
})->middleware('throttle:api');

Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/user/password', [PasswordResetController::class, 'update']);
    Route::delete('/user', [AuthController::class, 'deleteAccount']);

    Route::get('/user', function (Request $request) {
        $user = $request->user();
        $user->load('profile');
        $data = $user->toArray();
        // Append additional fields expected by mobile app
        $data['image_url'] = $user->image_url;
        $data['cover_url'] = $user->cover_url;
        $data['surname'] = $user->profile->last_name ?? '';
        $data['bio'] = $user->profile->bio ?? '';
        $data['city'] = $user->profile->city ?? '';
        $data['phone'] = $user->profile->phone ?? '';
        $data['gender'] = $user->profile->gender ?? '';
        $data['birthDate'] = $user->profile->birth_date ?? '';
        $data['height'] = $user->profile->height ?? '';
        $data['weight'] = $user->profile->weight ?? '';
        $data['settings'] = $user->profile->settings ?? [];

        return $data;
    });

    // Mobile App Subscription Routes
    Route::get('/plans', [SubscriptionController::class, 'index']);
    Route::get('/subscription/status', [SubscriptionController::class, 'status']);
    Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);

    // Stories API
    Route::get('/stories', [StoryController::class, 'index']);
    Route::post('/stories', [StoryController::class, 'store'])->middleware(['throttle:api-write', 'throttle:api-upload']);

    // Polls API
    Route::post('/polls', [PollController::class, 'store'])->middleware('throttle:api-write');
    Route::put('/polls/{id}', [PollController::class, 'update'])->middleware('throttle:api-write');
    Route::delete('/polls/{id}', [PollController::class, 'destroy'])->middleware('throttle:api-write');
    Route::post('/polls/{id}/vote', [PollController::class, 'vote'])->middleware('throttle:api-write');
    Route::post('/polls/{id}/like', [LikeController::class, 'toggleItemLike'])->middleware('throttle:api-write');
    Route::post('/polls/{id}/save', [SaveController::class, 'toggleSave'])->middleware('throttle:api-write');
    Route::get('/polls/{id}/comments', [CommentController::class, 'index']);

    // Posts API
    Route::post('/posts', [PostController::class, 'store'])->middleware(['throttle:api-write', 'throttle:api-upload']);
    Route::put('/posts/{id}', [PostController::class, 'update'])->middleware('throttle:api-write');
    Route::delete('/posts/{id}', [PostController::class, 'destroy'])->middleware('throttle:api-write');
    Route::post('/posts/{id}/like', [LikeController::class, 'toggleItemLike'])->middleware('throttle:api-write');
    Route::post('/posts/{id}/save', [SaveController::class, 'toggleSave'])->middleware('throttle:api-write');
    Route::get('/posts/{id}/comments', [CommentController::class, 'index']);
    Route::post('/posts/{id}/comment', [CommentController::class, 'store'])->middleware('throttle:api-write'); // Para compatibilidade
    Route::post('/posts/{id}/comments', [CommentController::class, 'store'])->middleware('throttle:api-write'); // Para compatibilidade
    Route::post('/polls/{id}/comments', [CommentController::class, 'store'])->middleware('throttle:api-write'); // Para compatibilidade
    Route::post('/post-comments/{id}/like', [LikeController::class, 'toggleCommentLike'])->middleware('throttle:api-write'); // Para compatibilidade
    Route::delete('/post-comments/{id}', [CommentController::class, 'destroy'])->middleware('throttle:api-write'); // Para compatibilidade

    // Activities API
    Route::get('/activities', [ActivityController::class, 'index']);
    Route::post('/activities', [ActivityController::class, 'store'])->middleware('throttle:api-write');
    Route::post('/activities/upload', [ActivityController::class, 'upload'])->middleware('throttle:api-upload');
    Route::post('/activities/import', [ActivityImportController::class, 'store'])->middleware('throttle:api-upload');
    Route::get('/activities/history', [ActivityController::class, 'history']);
    Route::put('/activities/{id}', [ActivityController::class, 'update'])->middleware('throttle:api-write');
    Route::delete('/activities/{id}', [ActivityController::class, 'destroy'])->middleware('throttle:api-write');
    Route::post('/activities/{id}/like', [LikeController::class, 'toggleItemLike'])->middleware('throttle:api-write');
    Route::post('/activities/{id}/save', [SaveController::class, 'toggleSave'])->middleware('throttle:api-write');
    Route::get('/activities/{id}/comments', [CommentController::class, 'index']);
    Route::post('/activities/{id}/comment', [CommentController::class, 'store'])->middleware('throttle:api-write');
    Route::post('/comments/{id}/like', [LikeController::class, 'toggleCommentLike'])->middleware('throttle:api-write');
    Route::put('/comments/{id}', [CommentController::class, 'update'])->middleware('throttle:api-write');
    Route::delete('/comments/{id}', [CommentController::class, 'destroy'])->middleware('throttle:api-write');

    // User/Social API
    Route::get('/users/suggested', [UserController::class, 'suggested']);
    Route::post('/users/{id}/follow', [UserController::class, 'toggleFollow'])->middleware('throttle:api-write');
    Route::post('/users/{id}/block', [UserController::class, 'toggleBlock'])->middleware('throttle:api-write');
    Route::post('/report', [ReportController::class, 'store'])->middleware('throttle:api-report');
    Route::get('/users/following', [UserController::class, 'following']);
    Route::get('/users/{id}', [UserController::class, 'profile']);
    Route::post('/user/profile', [UserController::class, 'updateProfile'])->middleware(['throttle:api-write', 'throttle:api-upload']);

    // Chat/Messages API
    Route::get('/messages/{userId}', [MessageController::class, 'getMessages']);
    Route::post('/messages', [MessageController::class, 'sendMessage'])->middleware('throttle:api-write');
    Route::post('/messages/{userId}/read', [MessageController::class, 'markAsRead']);
    Route::get('/conversations', [MessageController::class, 'getConversations']);
    Route::delete('/conversations/all', [MessageController::class, 'destroyAll']);
    Route::post('/conversations/archive/all', [MessageController::class, 'archiveAll']);
    Route::delete('/conversations/{userId}', [MessageController::class, 'destroy']);
    Route::post('/conversations/{userId}/archive', [MessageController::class, 'archive']);
    Route::delete('/conversations/{userId}/everyone', [MessageController::class, 'clearForEveryone']);

    // Notifications API
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Stats & Dashboard API
    Route::get('/stats/dashboard', [StatsController::class, 'dashboard']);
    Route::get('/stats/challenges/active', [StatsController::class, 'activeChallenges']);
    Route::get('/stats/challenges/available', [StatsController::class, 'availableChallenges']);
    Route::get('/stats/tier', [StatsController::class, 'userTier']);
    Route::post('/challenges/{challenge}/join', [StatsController::class, 'joinChallenge']);
    Route::post('/challenges/{challenge}/leave', [StatsController::class, 'leaveChallenge']);
    Route::get('/challenges/{challenge}/ranking', [StatsController::class, 'challengeRanking']);

    // Training Plans API
    Route::get('/training-plans', [TrainingPlanController::class, 'index']);
    Route::get('/training-plans/today', [TrainingPlanController::class, 'todayWorkout']);
    Route::post('/training-plans/complete-today', [TrainingPlanController::class, 'completeToday']);
    Route::get('/training-plans/{trainingPlan}', [TrainingPlanController::class, 'show']);
    Route::post('/training-plans/{trainingPlan}/enroll', [TrainingPlanController::class, 'enroll']);
    Route::post('/training-plans/{trainingPlan}/unenroll', [TrainingPlanController::class, 'unenroll']);

    // Segments API
    Route::get('/segments', [SegmentController::class, 'index']);
    Route::post('/segments', [SegmentController::class, 'store'])->middleware('throttle:api-write');
    Route::get('/segments/{segment}', [SegmentController::class, 'show']);

    // Clubs API
    Route::get('/clubs', [ClubController::class, 'index']);
    Route::get('/clubs/my', [ClubController::class, 'myClubs']);
    Route::get('/clubs/categories', [ClubController::class, 'categories']);
    Route::get('/clubs/{id}', [ClubController::class, 'show']);
    Route::post('/clubs', [ClubController::class, 'store'])->middleware('throttle:api-write');
    Route::put('/clubs/{id}', [ClubController::class, 'update']);
    Route::delete('/clubs/{id}', [ClubController::class, 'destroy']);
    Route::post('/clubs/{id}/join', [ClubController::class, 'join'])->middleware('throttle:api-write');
    Route::post('/clubs/{id}/leave', [ClubController::class, 'leave'])->middleware('throttle:api-write');
    Route::delete('/clubs/{id}/join-request', [ClubController::class, 'cancelJoinRequest'])->middleware('throttle:api-write');
    Route::get('/clubs/{id}/join-requests', [ClubController::class, 'joinRequests']);
    Route::post('/clubs/{id}/join-requests/{requestId}/approve', [ClubController::class, 'approveJoinRequest'])->middleware('throttle:api-write');
    Route::post('/clubs/{id}/join-requests/{requestId}/reject', [ClubController::class, 'rejectJoinRequest'])->middleware('throttle:api-write');
    Route::get('/clubs/{id}/members', [ClubController::class, 'members']);

    // Club group workouts API
    Route::controller(ClubEventController::class)->group(function () {
        Route::get('/clubs/{club}/events', 'index');
        Route::post('/clubs/{club}/events', 'store')->middleware('throttle:api-write');
        Route::put('/club-events/{event}', 'update')->middleware('throttle:api-write');
        Route::delete('/club-events/{event}', 'destroy')->middleware('throttle:api-write');
        Route::post('/club-events/{event}/rsvp', 'rsvp')->middleware('throttle:api-write');
        Route::post('/club-events/{event}/check-in', 'checkIn')->middleware('throttle:api-write');
    });
});

// Documentos do usuário sincronizados pelo app (tênis, metas, treinos salvos).
Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->prefix('user/data')->group(function () {
    Route::get('/{key}', [UserDataController::class, 'show'])->whereIn('key', UserDocument::KEYS);
    Route::put('/{key}', [UserDataController::class, 'update'])->whereIn('key', UserDocument::KEYS)->middleware('throttle:api-write');
});
