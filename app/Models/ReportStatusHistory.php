<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportStatusHistory extends Model
{
    protected $table = 'report_status_history';

    public $timestamps = false; // الجدول فيه created_at فقط

    protected $fillable = ['report_id', 'old_status', 'new_status', 'note'];

    protected $casts = ['created_at' => 'datetime'];

    public function report() { return $this->belongsTo(Report::class); }
}
