<?php

namespace App\Services\Scheduler;

interface WebSocketTransportInterface
{
    public function sendAndReceive(string $serverUrl, string $message): string;
}
