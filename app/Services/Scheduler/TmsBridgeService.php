<?php

namespace App\Services\Scheduler;

use App\Repositories\OperationsRepository;
use Illuminate\Support\Facades\Http;

/**
 * Hardware bridge between machine_use rows, configurable TMS_BASE_URL,
 * and machine WebSocket controllers. Always protected by local.only middleware.
 */
class TmsBridgeService
{
    public function __construct(
        private readonly OperationsRepository $repository,
        private readonly WebSocketTransportInterface $wsTransport,
    ) {}

    /**
     * @return array{status: string, sent: int, responses: list<string>}
     */
    public function pingUnsent(?int $idMachineUse = null): array
    {
        $rows = $this->repository->listUnsentMachineUse($idMachineUse);

        return $this->dispatchRows($rows, true);
    }

    /**
     * @return array{status: string, sent: int, responses: list<string>}
     */
    public function pingControllerOrigin(): array
    {
        $rows = $this->repository->listUnsentControllerMachineUse();

        return $this->dispatchRows($rows, false);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{status: string, sent: int, responses: list<string>}
     */
    private function dispatchRows(array $rows, bool $markSent): array
    {
        if ($rows === []) {
            return [
                'status' => 'empty',
                'sent' => 0,
                'responses' => [],
            ];
        }

        $baseUrl = rtrim((string) config('dpr.tms_base_url', 'http://tms.invalid'), '/');
        $timeout = (int) config('dpr.tms_timeout_seconds', 15);
        $sent = 0;
        $responses = [];

        foreach ($rows as $row) {
            $mcNum = is_numeric($row['no_mesin'] ?? null) ? (int) $row['no_mesin'] : 0;
            $mcCode = sprintf('MC%02d', $mcNum);
            $ip = is_scalar($row['ip'] ?? null) ? trim((string) $row['ip']) : '';

            $httpRes = Http::timeout($timeout)->get("{$baseUrl}/Machine/get/{$mcCode}");
            $message = $httpRes->body();

            if ($ip !== '') {
                $responses[] = $this->wsTransport->sendAndReceive("ws://{$ip}", $message);
            }

            if ($markSent && is_numeric($row['id_machine_use'] ?? null)) {
                $this->repository->markMachineUseSent((int) $row['id_machine_use']);
            }
            $sent++;
        }

        return [
            'status' => 'ok',
            'sent' => $sent,
            'responses' => $responses,
        ];
    }
}
