<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['username', 'email', 'password', 'first_name', 'last_name', 'avatar', 'bio', 'birth_date', 'location', 'website', 'phone', 'privacy_level', 'show_online', 'allow_messages', 'is_verified', 'is_active', 'last_seen'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = ['avatar_url', 'full_name'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'show_online' => 'boolean',
            'allow_messages' => 'boolean',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'last_seen' => 'datetime',
        ];
    }

    /**
     * Public URL of the user's avatar (null when not set).
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar
            ? Storage::disk('uploads')->url($this->avatar)
            : null);
    }

    /**
     * "Prénom Nom" helper for display.
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /**
     * Get the friend requests sent by the user.
     */
    public function sentFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'requester_id');
    }

    /**
     * Get the friend requests received by the user.
     */
    public function receivedFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'addressee_id');
    }

    /**
     * Get the posts created by the user.
     */
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Get the posts the user has liked.
     */
    public function likedPosts()
    {
        return $this->belongsToMany(Post::class, 'post_likes');
    }

    /**
     * Get the posts the user has saved.
     */
    public function savedPosts()
    {
        return $this->belongsToMany(Post::class, 'post_saves');
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['role', 'joined_at', 'left_at']);
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot(['role', 'joined_at']);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Sous-requête des IDs des amis acceptés (dans les deux directions).
     * Utilisable dans whereIn() — reste une sous-requête SQL, pas de fetch.
     */
    public function friendIdsQuery()
    {
        $sent = Friendship::query()
            ->where('status', 'accepted')
            ->where('requester_id', $this->id)
            ->select('addressee_id');

        $received = Friendship::query()
            ->where('status', 'accepted')
            ->where('addressee_id', $this->id)
            ->select('requester_id');

        return $sent->union($received);
    }

    /**
     * Relation d'amitié (tout statut) entre cet utilisateur et un autre.
     */
    public function friendshipWith(User $user): ?Friendship
    {
        return Friendship::query()
            ->where(function ($q) use ($user) {
                $q->where(fn ($s) => $s->where('requester_id', $this->id)->where('addressee_id', $user->id))
                    ->orWhere(fn ($s) => $s->where('requester_id', $user->id)->where('addressee_id', $this->id));
            })
            ->first();
    }

    public function isFriendWith(User $user): bool
    {
        return $this->friendshipWith($user)?->status === 'accepted';
    }

    /**
     * Nombre d'amis (amitiés acceptées dans les deux sens).
     * NB : ne pas compter friendIdsQuery() — count() ne se compose pas avec UNION.
     */
    public function friendsCount(): int
    {
        return Friendship::query()
            ->where('status', 'accepted')
            ->where(fn ($q) => $q->where('requester_id', $this->id)->orWhere('addressee_id', $this->id))
            ->count();
    }
}
