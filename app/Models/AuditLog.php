<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'ip_address'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    // استخدام: AuditLog::record('violation_created', $violation, null, $violation->toArray());
    public static function record(string $action, Model $entity, ?array $old = null, ?array $new = null): self
    {
        return static::create([
            'user_id'     => auth()->id(),
            'action'      => $action,
            'entity_type' => class_basename($entity),
            'entity_id'   => $entity->getKey(),
            'old_values'  => $old,
            'new_values'  => $new,
            'ip_address'  => request()->ip(),
        ]);
    }
}
