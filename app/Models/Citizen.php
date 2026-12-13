<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// المواطن: يرث من User
class Citizen extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = ['user_id', 'city'];

    public function user()    { return $this->belongsTo(User::class); }
    public function driver()  { return $this->hasOne(Driver::class, 'user_id'); }                 // إذا ربط هويته
    public function reports() { return $this->hasMany(Report::class, 'reporter_id', 'user_id'); } // يرسل (FR-08)
}
