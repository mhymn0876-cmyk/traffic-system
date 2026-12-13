<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Impoundment extends Model
{
    protected $fillable = ['violation_id', 'impounded_at', 'location', 'status', 'released_at'];

    protected $casts = ['impounded_at' => 'datetime', 'released_at' => 'datetime'];

    public function violation() { return $this->belongsTo(Violation::class); }
}
