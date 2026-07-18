<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    public $timestamps = false; // created_at et last_activity sont gérés manuellement (cf. casts).

    protected $fillable = [
        'type',
        'name',
        'created_by',
        'last_message_id',
        'last_activity',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'last_activity' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'last_message_id');
    }

    /**
     * Nombre de messages non lus pour un utilisateur donné.
     */
    public function unreadCountFor(User $user): int
    {
        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->count();
    }

    /**
     * Marque tous les messages de la conversation comme lus (upsert idempotent).
     */
    public function markReadBy(User $user): void
    {
        $messageIds = $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->pluck('id');

        if ($messageIds->isEmpty()) {
            return;
        }

        $now = now();

        MessageRead::upsert(
            $messageIds->map(fn ($id) => [
                'message_id' => $id,
                'user_id' => $user->id,
                'read_at' => $now,
            ])->all(),
            ['message_id', 'user_id'],
            ['read_at'],
        );
    }
}
