<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Centre de notifications in-app (table maison « notifications »).
 * Jamais d'auto-notification : un utilisateur n'est pas notifié de ses
 * propres actions. Chaque notification est poussée en temps réel (Reverb)
 * après le commit de la transaction courante.
 */
final class NotificationService
{
    public const TYPE_LIKE = 'post_like';
    public const TYPE_COMMENT = 'post_comment';
    public const TYPE_SHARE = 'post_share';
    public const TYPE_FRIEND_REQUEST = 'friend_request';
    public const TYPE_FRIEND_ACCEPT = 'friend_accept';
    public const TYPE_MESSAGE = 'message';
    public const TYPE_GROUP_INVITE = 'group_invite';

    public static function send(
        User $to,
        string $type,
        string $title,
        string $message,
        ?int $relatedId = null,
        ?User $from = null,
    ): ?Notification {
        if ($from !== null && $from->id === $to->id) {
            return null;
        }

        $notification = Notification::create([
            'user_id' => $to->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'related_id' => $relatedId,
            'related_user_id' => $from?->id,
        ]);

        // Hors transaction (ou commit réel en worker async DB) : garantit que
        // la ligne existe avant que le client ne la recharge.
        DB::afterCommit(fn () => broadcast(new NotificationCreated($notification)));

        return $notification;
    }
}
