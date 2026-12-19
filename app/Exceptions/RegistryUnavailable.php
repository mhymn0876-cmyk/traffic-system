<?php

namespace App\Exceptions;

use RuntimeException;

// منظومة تسجيل المركبات ما ردّتش (مطفية أو بطيئة)
class RegistryUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('منظومة تسجيل المركبات لا تستجيب حاليًا. تأكد من تشغيلها وحاول مرة أخرى.');
    }
}
