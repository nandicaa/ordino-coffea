<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatPresence extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'session_key';
    protected $keyType = 'string';

    protected $fillable = ['session_key', 'nickname', 'role_label', 'source', 'is_typing', 'last_seen_at'];
    protected $casts = ['is_typing' => 'boolean', 'last_seen_at' => 'datetime'];
}
