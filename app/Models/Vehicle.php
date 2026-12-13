<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = ['owner_id', 'owner_national_id', 'plate_number', 'make', 'model', 'color', 'manufacture_year', 'synced_at'];

    protected $casts = ['synced_at' => 'datetime'];

    public function owner()        { return $this->belongsTo(Driver::class, 'owner_id', 'user_id'); }
    public function violations()   { return $this->hasMany(Violation::class); }
    public function impoundments() { return $this->hasManyThrough(Impoundment::class, Violation::class); }

    public function isImpounded(): bool { return $this->impoundments()->where('impoundments.status', 'active')->exists(); }
}
