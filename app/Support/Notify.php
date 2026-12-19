<?php

namespace App\Support;

use App\Models\UserNotification;

// إنشاء تنبيه لمستخدم (FR-07) في سطر واحد
class Notify
{
    public static function user(?int $userId, string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null): void
    {
        if (! $userId) {
            return; // مثلًا مركبة صاحبها لسه ما ربطش هويته
        }

        UserNotification::create([
            'user_id' => $userId, 'type' => $type, 'title' => $title, 'message' => $message,
            'related_type' => $relatedType, 'related_id' => $relatedId,
        ]);
    }
}
