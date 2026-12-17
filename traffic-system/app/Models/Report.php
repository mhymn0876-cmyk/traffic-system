<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    public const STATUSES = ['new', 'under_review', 'forwarded', 'accepted', 'rejected', 'closed'];

    protected $fillable = ['reference_no', 'reporter_id', 'handled_by', 'assigned_officer_id', 'type', 'description', 'area',
                           'location', 'occurred_at', 'status', 'decision_note'];

    protected $casts = ['occurred_at' => 'datetime'];

    public function reporter()      { return $this->belongsTo(Citizen::class, 'reporter_id', 'user_id'); }       // يرسل
    public function handler()       { return $this->belongsTo(Admin::class, 'handled_by', 'user_id'); }          // يعالج
    public function officer()       { return $this->belongsTo(PoliceOfficer::class, 'assigned_officer_id', 'user_id'); } // يُحال إليه
    public function attachments()   { return $this->hasMany(ReportAttachment::class); }
    public function statusHistory() { return $this->hasMany(ReportStatusHistory::class)->orderBy('created_at'); }

    // بلاغات جديدة لم يستلمها أي مدير بعد
    // رقم مرجعي جديد بالشكل RP-2026-000123 (يستخدمه نموذج البلاغ في FR-08)
    public static function nextReference(): string
    {
        $prefix = 'RP-'.now()->year.'-';
        $last = static::where('reference_no', 'like', $prefix.'%')->max('reference_no');

        return $prefix.str_pad((string) ($last ? ((int) substr($last, -6)) + 1 : 1), 6, '0', STR_PAD_LEFT);
    }

    public function scopeUnhandled($query) { return $query->where('status', 'new')->whereNull('handled_by'); }
}
