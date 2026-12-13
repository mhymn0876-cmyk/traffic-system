<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// الشرطي: يرث من User
class PoliceOfficer extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = ['user_id', 'badge_number', 'rank', 'station'];

    public function user()             { return $this->belongsTo(User::class); }
    public function assignedReports()  { return $this->hasMany(Report::class, 'assigned_officer_id', 'user_id'); } // البلاغات المحوَّلة إليه (FR-09)
    public function issuedViolations() { return $this->hasMany(Violation::class, 'officer_id', 'user_id'); }       // يحرّر (FR-10)
}
