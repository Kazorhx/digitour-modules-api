<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PasswordResetTokenService
{
    protected string $userPrefix = 'user_reset_';
    protected string $touristPrefix = 'tourist_reset_';

    // USERS (zona + negocio)

    public function generateUserToken(string $email): string
    {
        $token = Str::random(64);

        Cache::put(
            $this->userPrefix . $token,
            $email,
            now()->addHours(2)
        );

        return $token;
    }

    public function getUserEmailByToken(string $token): ?string
    {
        return Cache::get($this->userPrefix . $token);
    }

    public function deleteUserToken(string $token): void
    {
        Cache::forget($this->userPrefix . $token);
    }

    // TOURISTS

    public function generateTouristToken(string $email): string
    {
        $token = Str::random(64);

        Cache::put(
            $this->touristPrefix . $token,
            $email,
            now()->addHours(2)
        );

        return $token;
    }

    public function getTouristEmailByToken(string $token): ?string
    {
        return Cache::get($this->touristPrefix . $token);
    }

    public function deleteTouristToken(string $token): void
    {
        Cache::forget($this->touristPrefix . $token);
    }
}