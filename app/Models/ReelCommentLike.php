<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReelCommentLike extends Model
{
    protected $fillable = ['reel_comment_id', 'user_id', 'emoji'];
}
