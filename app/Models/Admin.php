<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// مدير النظام: يرث من User — ويمثّل غرفة العمليات في معالجة البلاغات
class Admin extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = ['user_id', 'employee_number'];

    public function user()           { return $this->belongsTo(User::class); }
    public function handledReports() { return $this->hasMany(Report::class, 'handled_by', 'user_id'); } // يعالج (FR-09)
}
