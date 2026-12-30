<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialToken extends Model
{
    protected $guarded = [];

    protected $hidden = ['state', 'verifier', 'access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'verifier' => 'encrypted',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'state_expires_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
