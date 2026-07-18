<?php

use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\FriendshipController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\GroupMemberController;
use App\Http\Controllers\Api\HashtagController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PostCommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\UserController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    /*
     * Utilisateur courant
     */
    Route::get('/user', fn (Request $request) => UserResource::make($request->user()));

    /*
     * Utilisateurs (recherche + profil public) — pas de CRUD exposé (M2) :
     * l'inscription passe par /register, l'édition/suppression par le profil web.
     */
    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);

    /*
     * Amitiés
     */
    Route::get('friendships', [FriendshipController::class, 'index']);
    Route::post('users/{user}/friend-request', [FriendshipController::class, 'store']);
    Route::post('friendships/{friendship}/accept', [FriendshipController::class, 'accept']);
    Route::post('friendships/{friendship}/decline', [FriendshipController::class, 'decline']);
    Route::delete('friendships/{friendship}', [FriendshipController::class, 'destroy']);

    /*
     * Posts & interactions
     */
    Route::apiResource('posts', PostController::class);
    Route::post('posts/{post}/like', [PostController::class, 'like']);
    Route::post('posts/{post}/save', [PostController::class, 'save']);
    Route::post('posts/{post}/share', [PostController::class, 'share']);
    Route::get('posts/{post}/comments', [PostCommentController::class, 'index']);
    Route::post('posts/{post}/comments', [PostCommentController::class, 'store']);
    Route::delete('comments/{comment}', [PostCommentController::class, 'destroy']);

    /*
     * Hashtags
     */
    Route::get('hashtags/trending', [HashtagController::class, 'trending']);

    /*
     * Groupes & membres
     */
    Route::apiResource('groups', GroupController::class);
    Route::get('groups/{group}/members', [GroupMemberController::class, 'index']);
    Route::post('groups/{group}/join', [GroupMemberController::class, 'store']);
    Route::post('groups/{group}/leave', [GroupMemberController::class, 'destroy']);
    Route::patch('groups/{group}/members/{user}', [GroupMemberController::class, 'update']);
    Route::delete('groups/{group}/members/{user}', [GroupMemberController::class, 'remove']);

    /*
     * Conversations & messages
     */
    Route::apiResource('conversations', ConversationController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('conversations/{conversation}/read', [ConversationController::class, 'markAsRead']);
    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store']);
    Route::delete('messages/{message}', [MessageController::class, 'destroy']);

    /*
     * Notifications
     */
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy']);
});
