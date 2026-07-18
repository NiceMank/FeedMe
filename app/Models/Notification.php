<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory, MassPrunable;

    const UPDATED_AT = null;

    /**
     * Purge planifiée : notifications de plus de 90 jours (model:prune).
     */
    public function prunable()
    {
        return static::where('created_at', '<=', now()->subDays(90));
    }

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'related_id',
        'related_user_id',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function relatedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'related_user_id');
    }
}
