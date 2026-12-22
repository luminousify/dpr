<?php

namespace App\Services\Sync;

/**
 * Pure helper for the fast-accept PWA sync endpoint (POST api/Sync/submit).
 */
class SyncPayloadHelper
{
    public const ADMIN_SESSION_KEY = 'user_name';

    public const OPERATOR_SESSION_KEY = 'nama_operator';

    /**
     * @param  array<string, mixed>  $session
     */
    public static function isAuthorizedSession(array $session): bool
    {
        foreach ([self::ADMIN_SESSION_KEY, self::OPERATOR_SESSION_KEY] as $key) {
            if (isset($session[$key]) && is_string($session[$key]) && trim($session[$key]) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{ok: true, payload: array<string, mixed>}|array{ok: false, error: string, http_code: int}
     */
    public static function parseAndValidatePayload(string $rawBody): array
    {
        if (trim($rawBody) === '') {
            return self::fail('Empty request body', 400);
        }

        $decoded = json_decode($rawBody, true);

        if (! is_array($decoded) || array_is_list($decoded)) {
            return self::fail('Request body must be a JSON object', 400);
        }

        if (
            ! array_key_exists('id_production', $decoded)
            || ! is_string($decoded['id_production'])
            || trim($decoded['id_production']) === ''
        ) {
            return self::fail('Missing or empty id_production', 422);
        }

        /** @var array<string, mixed> $decoded */
        $decoded['id_production'] = trim($decoded['id_production']);

        return ['ok' => true, 'payload' => $decoded];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id_production: string, payload: string, status: string}
     */
    public static function buildQueueRow(array $payload): array
    {
        $idProduction = is_string($payload['id_production'] ?? null) ? $payload['id_production'] : '';

        return [
            'id_production' => $idProduction,
            'payload' => (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
        ];
    }

    /**
     * @return array{ok: false, error: string, http_code: int}
     */
    private static function fail(string $error, int $httpCode): array
    {
        return [
            'ok' => false,
            'error' => $error,
            'http_code' => $httpCode,
        ];
    }
}
