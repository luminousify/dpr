<?php

namespace App\Services\Auth;

use App\Models\OperatorUser;
use App\Repositories\AuthRepository;
use Illuminate\Support\Facades\RateLimiter;

class OperatorAuthService
{
    public function __construct(
        private readonly AuthRepository $authRepository,
    ) {}

    /**
     * @return array{ok: true, operator: OperatorUser}|array{ok: false, error: string, locked: bool}
     */
    public function attempt(string $nik, string $password, ?string $divisi, string $ip): array
    {
        $throttleKey = $this->throttleKey($nik, $ip);
        $maxAttempts = (int) config('dpr.login_max_attempts', 5);
        $decaySeconds = (int) config('dpr.login_decay_seconds', 300);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return [
                'ok' => false,
                'error' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                'locked' => true,
            ];
        }

        $operator = $this->authRepository->findActiveOperatorByCredentials($nik, $password, $divisi);

        if ($operator === null) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            return [
                'ok' => false,
                'error' => 'Username atau password salah!',
                'locked' => false,
            ];
        }

        RateLimiter::clear($throttleKey);

        return ['ok' => true, 'operator' => $operator];
    }

    /**
     * @return array{ok: bool, flash_key: string, message: string}
     */
    public function changePassword(
        OperatorUser $operator,
        string $oldPassword,
        string $newPassword,
        string $confirmPassword,
    ): array {
        $fresh = $this->authRepository->findOperatorById((int) $operator->id_operator);
        $currentPassword = $fresh !== null ? (string) $fresh->password_op : '';

        if ($oldPassword !== $currentPassword) {
            return [
                'ok' => false,
                'flash_key' => 'salah',
                'message' => 'Kata sandi sebelumnya salah!',
            ];
        }

        if ($newPassword === $currentPassword) {
            return [
                'ok' => false,
                'flash_key' => 'sama',
                'message' => 'Kata sandi baru tidak boleh sama dengan kata sandi sebelumnya!',
            ];
        }

        if ($newPassword !== $confirmPassword) {
            return [
                'ok' => false,
                'flash_key' => 'tidak_sama',
                'message' => 'Kata sandi baru harus sama dengan kata sandi konfirmasi!',
            ];
        }

        $this->authRepository->updateOperatorPassword((int) $operator->id_operator, $newPassword);

        return [
            'ok' => true,
            'flash_key' => 'success_change_password',
            'message' => 'Berhasil edit pasword, silahkan login kembali!',
        ];
    }

    private function throttleKey(string $nik, string $ip): string
    {
        return 'operator-login:'.strtolower(trim($nik)).'|'.$ip;
    }
}
