<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RegistrationTokenService
{
    protected string $prefix = 'business_admin_register_';

    public function generate(string $email, int $organizationId): string
    {
        $token = Str::random(64);

        Cache::put(
            $this->prefix . $token,
            [
                'email' => $email,
                'organization_id' => $organizationId,
            ],
            now()->addHours(2)
        );

        return $token;
    }

    public function getPayloadByToken(string $token): ?array
    {
        $payload = Cache::get($this->prefix . $token);

        if (! is_array($payload)) {
            return null;
        }

        if (
            ! isset($payload['email']) ||
            ! isset($payload['organization_id'])
        ) {
            return null;
        }

        return $payload;
    }

    public function getEmailByToken(string $token): ?string
    {
        $payload = $this->getPayloadByToken($token);

        return $payload['email'] ?? null;
    }

    public function getOrganizationIdByToken(string $token): ?int
    {
        $payload = $this->getPayloadByToken($token);

        if (! $payload) {
            return null;
        }

        return (int) $payload['organization_id'];
    }

    public function delete(string $token): void
    {
        Cache::forget($this->prefix . $token);
    }
}