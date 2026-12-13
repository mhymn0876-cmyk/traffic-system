<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// سميناه UserNotification حتى لا يتعارض مع نظام Notifications الجاهز في Laravel
class UserNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = ['user_id', 'type', 'title', 'message', 'related_type', 'related_id', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function scopeUnread($query) { return $query->whereNull('read_at'); }
}
