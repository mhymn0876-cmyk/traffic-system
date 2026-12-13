<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportAttachment extends Model
{
    protected $fillable = ['report_id', 'file_path', 'file_type', 'file_size'];

    public function report() { return $this->belongsTo(Report::class); }
}
