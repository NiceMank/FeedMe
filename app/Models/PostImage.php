<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostImage extends Model
{
    use HasFactory;

    const UPDATED_AT = null; // No updated_at in schema

    protected $fillable = [
        'post_id',
        'url',
        'alt_text',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
