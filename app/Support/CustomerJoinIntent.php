<?php

namespace App\Support;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CustomerJoinIntent
{
    private function __construct(private readonly string $signedToken) {}

    public static function issue(User $user, Barbershop $barbershop): self
    {
        $persistedUser = User::query()->find($user->getKey());
        $persistedBarbershop = Barbershop::query()->find($barbershop->getKey());

        if ($persistedUser === null || $persistedUser->email_verified_at === null) {
            self::fail('email_not_verified');
        }

        if ($persistedBarbershop === null || $persistedBarbershop->status !== Barbershop::STATUS_ACTIVE) {
            self::fail('barbershop_inactive');
        }

        $payload = [
            'purpose' => 'customer_join',
            'user_id' => (int) $persistedUser->getKey(),
            'barbershop_id' => (int) $persistedBarbershop->getKey(),
            'email' => CustomerEmail::normalize($persistedUser->email),
            'expires_at' => now()->addMinutes(15)->getTimestamp(),
            'nonce' => Str::random(32),
        ];

        return new self(self::sign($payload));
    }

    public static function fromToken(string $token): self
    {
        return new self($token);
    }

    public function token(): string
    {
        return $this->signedToken;
    }

    public function barbershopId(): ?int
    {
        $payload = $this->verifiedPayload();

        return is_int($payload['barbershop_id'] ?? null) ? $payload['barbershop_id'] : null;
    }

    public function isValidFor(User $user, Barbershop $barbershop): bool
    {
        $payload = $this->verifiedPayload();

        return is_array($payload)
            && ($payload['purpose'] ?? null) === 'customer_join'
            && ($payload['user_id'] ?? null) === (int) $user->getKey()
            && ($payload['barbershop_id'] ?? null) === (int) $barbershop->getKey()
            && is_string($payload['email'] ?? null)
            && hash_equals(CustomerEmail::normalize($user->email), $payload['email'])
            && is_int($payload['expires_at'] ?? null)
            && $payload['expires_at'] > now()->getTimestamp()
            && is_string($payload['nonce'] ?? null)
            && strlen($payload['nonce']) === 32;
    }

    /** @return array<string, mixed>|null */
    private function verifiedPayload(): ?array
    {
        [$encodedPayload, $signature] = array_pad(explode('.', $this->signedToken, 2), 2, '');
        $expectedSignature = hash_hmac('sha256', $encodedPayload, (string) config('app.key'));

        if ($encodedPayload === '' || ! hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $decoded = base64_decode(strtr($encodedPayload, '-_', '+/'), true);

        if (! is_string($decoded)) {
            return null;
        }

        try {
            $payload = json_decode($decoded, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }

    /** @param array<string, mixed> $payload */
    private static function sign(array $payload): string
    {
        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return $encodedPayload.'.'.hash_hmac('sha256', $encodedPayload, (string) config('app.key'));
    }

    private static function fail(string $failure): never
    {
        throw ValidationException::withMessages(['join' => [$failure]]);
    }
}
