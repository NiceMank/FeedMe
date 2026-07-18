<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\ConversationController;
use App\Http\Controllers\Web\ExploreController;
use App\Http\Controllers\Web\FeedController;
use App\Http\Controllers\Web\GroupController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PostController;
use App\Http\Controllers\Web\UserProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('feed');
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

// Compatibilité Breeze (tests, redirections post-login) : le « dashboard »
// est le fil d'actualité.
Route::get('/dashboard', fn () => redirect()->route('feed'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/feed', [FeedController::class, 'index'])->name('feed');

    Route::get('/explore', [ExploreController::class, 'index'])->name('explore');
    Route::get('/hashtags/{name}', [ExploreController::class, 'hashtag'])->name('hashtags.show');

    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');

    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');

    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('messages.show');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::get('/u/{user:username}', [UserProfileController::class, 'show'])->name('users.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
