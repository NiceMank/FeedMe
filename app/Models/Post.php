<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasFactory, SoftDeletes;

    // Note sécurité : user_id n'est PAS mass-assignable. Il est toujours
    // renseigné explicitement depuis l'utilisateur authentifié.
    protected $fillable = [
        'content',
        'privacy',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PostShare::class);
    }

    public function saves(): HasMany
    {
        return $this->hasMany(PostSave::class);
    }

    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'post_hashtags');
    }

    /**
     * Scope : posts visibles dans un feed (privacy-aware).
     */
    public function scopeVisibleTo($query, ?User $viewer)
    {
        return $query->where(function ($q) use ($viewer) {
            $q->where('privacy', 'public');

            if ($viewer) {
                $q->orWhere('user_id', $viewer->id)
                    ->orWhere(function ($f) use ($viewer) {
                        $f->where('privacy', 'friends')
                            ->whereIn('user_id', $viewer->friendIdsQuery());
                    });
            }
        });
    }
}
