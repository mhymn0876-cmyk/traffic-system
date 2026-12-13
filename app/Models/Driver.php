<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// السائق: يرث من Citizen — مواطن ربط هويته (FR-05)
class Driver extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = ['user_id', 'national_id'];

    public function citizen()        { return $this->belongsTo(Citizen::class, 'user_id', 'user_id'); }
    public function user()           { return $this->belongsTo(User::class, 'user_id'); }
    public function drivingLicense() { return $this->hasOne(DrivingLicense::class, 'driver_id', 'user_id'); } // يحمل
    public function vehicles()       { return $this->hasMany(Vehicle::class, 'owner_id', 'user_id'); }        // يملك

    // مخالفات السائق = مخالفات مركباته (لا يوجد driver_id في المخالفات، تجنبًا للعلاقة الدائرية) (FR-11)
    public function violations()     { return $this->hasManyThrough(Violation::class, Vehicle::class, 'owner_id', 'vehicle_id', 'user_id', 'id'); }
}
