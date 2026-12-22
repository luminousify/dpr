<?php

namespace App\Services\Scheduler;

/**
 * Safe default WebSocket transport that performs no outbound LAN connections
 * unless an explicit hardware transport is configured in production.
 */
class NullWebSocketTransport implements WebSocketTransportInterface
{
    public function sendAndReceive(string $serverUrl, string $message): string
    {
        return 'NOOP';
    }
}
