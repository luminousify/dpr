<?php

namespace Tests\Unit\Sync;

use App\Services\Sync\SyncPayloadHelper;
use PHPUnit\Framework\TestCase;

class SyncPayloadHelperTest extends TestCase
{
    public function test_is_authorized_session_accepts_operator_or_admin(): void
    {
        $this->assertTrue(SyncPayloadHelper::isAuthorizedSession(['nama_operator' => 'Budi']));
        $this->assertTrue(SyncPayloadHelper::isAuthorizedSession(['user_name' => 'admin01']));
        $this->assertFalse(SyncPayloadHelper::isAuthorizedSession([]));
        $this->assertFalse(SyncPayloadHelper::isAuthorizedSession(['nama_operator' => '', 'user_name' => '']));
        $this->assertFalse(SyncPayloadHelper::isAuthorizedSession(['nama_operator' => null, 'user_name' => null]));
    }

    public function test_parse_and_validate_payload_ok_and_trims_id_production(): void
    {
        $raw = (string) json_encode([
            'id_production' => '  260707080000001  ',
            'user' => ['operator' => 'Budi'],
            'detail' => [['nama' => 'NG1', 'qty' => 2]],
        ]);

        $result = SyncPayloadHelper::parseAndValidatePayload($raw);

        $this->assertTrue($result['ok']);
        $this->assertSame('260707080000001', $result['payload']['id_production']);
        $this->assertSame(['nama' => 'NG1', 'qty' => 2], $result['payload']['detail'][0]);
    }

    public function test_parse_and_validate_payload_rejects_malformed_or_non_object_json(): void
    {
        $empty = SyncPayloadHelper::parseAndValidatePayload('');
        $this->assertFalse($empty['ok']);
        $this->assertSame(400, $empty['http_code']);

        $invalid = SyncPayloadHelper::parseAndValidatePayload('{not json');
        $this->assertFalse($invalid['ok']);
        $this->assertSame(400, $invalid['http_code']);

        $list = SyncPayloadHelper::parseAndValidatePayload('[1,2,3]');
        $this->assertFalse($list['ok']);
        $this->assertSame(400, $list['http_code']);
    }

    public function test_parse_and_validate_payload_rejects_missing_or_invalid_id_production(): void
    {
        foreach ([
            (string) json_encode(['user' => ['operator' => 'Budi']]),
            (string) json_encode(['id_production' => '']),
            (string) json_encode(['id_production' => 12345]),
        ] as $raw) {
            $result = SyncPayloadHelper::parseAndValidatePayload($raw);
            $this->assertFalse($result['ok']);
            $this->assertSame(422, $result['http_code']);
        }
    }

    public function test_build_queue_row_builds_canonical_json_with_pending_status(): void
    {
        $payload = ['id_production' => 'P1', 'user' => ['operator' => 'Budi']];
        $row = SyncPayloadHelper::buildQueueRow($payload);

        $this->assertSame('P1', $row['id_production']);
        $this->assertSame('pending', $row['status']);
        $this->assertSame('{"id_production":"P1","user":{"operator":"Budi"}}', $row['payload']);
        $this->assertArrayNotHasKey('created_at', $row);
        $this->assertArrayNotHasKey('processed_at', $row);
    }
}
