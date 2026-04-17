<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RegistrationTokenService
{
    protected string $prefix = 'business_admin_register_';

    public function generate(string $email): string
    {
        $token = Str::random(64);

        Cache::put(
            $this->prefix . $token,
            $email,
            now()->addHours(2)
        );

        return $token;
    }

    public function getEmailByToken(string $token): ?string
    {
        return Cache::get($this->prefix . $token);
    }

    public function delete(string $token): void
    {
        Cache::forget($this->prefix . $token);
    }
}