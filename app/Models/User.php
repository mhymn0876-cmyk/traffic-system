<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// المستخدم (الأب): خصائصه مشتركة، وكل نوع له جدوله الخاص بنفس المعرف
// citizens / police_officers / admins، والسائق في drivers (يرث من citizens)
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'type', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    // نفس القيم الافتراضية اللي في قاعدة البيانات، باش تكون موجودة حتى قبل ما ينقرا المستخدم من القاعدة
    protected $attributes = ['type' => 'citizen', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // الوراثة
    public function citizen()       { return $this->hasOne(Citizen::class); }
    public function policeOfficer() { return $this->hasOne(PoliceOfficer::class); }
    public function admin()         { return $this->hasOne(Admin::class); }

    public function isCitizen(): bool { return $this->type === 'citizen'; }
    public function isPolice(): bool  { return $this->type === 'police'; }
    public function isAdmin(): bool   { return $this->type === 'admin'; }
    public function isDriver(): bool  { return $this->isCitizen() && Driver::whereKey($this->id)->exists(); }

    // مشترك بين الجميع
    public function userNotifications() { return $this->hasMany(UserNotification::class); }
    public function auditLogs()         { return $this->hasMany(AuditLog::class); }
}
