<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hashtag extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'name',
        'usage_count',
    ];

    public function posts()
    {
        return $this->belongsToMany(Post::class, 'post_hashtags');
    }
}
