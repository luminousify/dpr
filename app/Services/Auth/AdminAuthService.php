<?php

namespace App\Services\Auth;

use App\Models\AdminUser;
use App\Repositories\AuthRepository;
use Illuminate\Support\Facades\RateLimiter;

class AdminAuthService
{
    public function __construct(
        private readonly AuthRepository $authRepository,
    ) {}

    /**
     * @return array{ok: true, user: AdminUser}|array{ok: false, error: string, locked: bool}
     */
    public function attempt(string $userName, string $password, ?string $divisi, string $ip): array
    {
        $throttleKey = $this->throttleKey($userName, $ip);
        $maxAttempts = (int) config('dpr.login_max_attempts', 5);
        $decaySeconds = (int) config('dpr.login_decay_seconds', 300);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return [
                'ok' => false,
                'error' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                'locked' => true,
            ];
        }

        $user = $this->authRepository->findAdminByCredentials($userName, $password, $divisi);

        if ($user === null) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            return [
                'ok' => false,
                'error' => 'Username, password, atau divisi salah.',
                'locked' => false,
            ];
        }

        RateLimiter::clear($throttleKey);

        return ['ok' => true, 'user' => $user];
    }

    private function throttleKey(string $userName, string $ip): string
    {
        return 'admin-login:'.strtolower(trim($userName)).'|'.$ip;
    }
}
