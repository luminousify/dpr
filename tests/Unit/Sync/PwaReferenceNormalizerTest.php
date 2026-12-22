<?php

namespace Tests\Unit\Sync;

use App\Services\Sync\PwaReferenceNormalizer;
use PHPUnit\Framework\TestCase;

class PwaReferenceNormalizerTest extends TestCase
{
    public function test_normalize_bom_list_maps_raw_row_to_cache_shape(): void
    {
        $rows = [[
            'id_bom' => 'B001',
            'nama_bom' => 'Part A',
            'kode_product' => 'KP1',
            'nama_product' => 'Product A',
            'nama_proses' => 'Injection',
            'cyt_mc_bom' => '30',
            'cyt_mp_bom' => '25',
            'cyt_quo' => '28',
            'target_shift' => '1000',
            'id_product' => 'P1',
            'cavity' => '4',
            'customer' => 'Cust A',
            'kode_proses' => 'INJ',
        ]];

        $out = PwaReferenceNormalizer::normalizeBomList($rows);

        $this->assertCount(1, $out);
        $this->assertSame('B001', $out[0]['id_bom']);
        $this->assertSame('Part A', $out[0]['nama_bom']);
        $this->assertSame('B001 ( Part A )', $out[0]['label']);
        $this->assertSame('KP1 ( Product A - Injection )', $out[0]['kp_pr']);
        $this->assertSame('Cust A', $out[0]['customer']);
        $this->assertSame('INJ', $out[0]['kode_proses']);
    }

    public function test_normalize_bom_list_coerces_null_cavity_to_one(): void
    {
        $rows = [['id_bom' => 'B1', 'nama_bom' => 'X', 'cavity' => null]];
        $out = PwaReferenceNormalizer::normalizeBomList($rows);

        $this->assertSame('1', $out[0]['cavity_product']);
    }

    public function test_normalize_bom_list_dedupes_by_id_bom(): void
    {
        $rows = [
            ['id_bom' => 'B1', 'nama_bom' => 'Part A', 'cavity' => '2'],
            ['id_bom' => 'B1', 'nama_bom' => 'Part A', 'cavity' => '2'],
            ['id_bom' => 'B2', 'nama_bom' => 'Part B', 'cavity' => '4'],
        ];

        $out = PwaReferenceNormalizer::normalizeBomList($rows);

        $this->assertCount(2, $out);
        $this->assertSame('B1', $out[0]['id_bom']);
        $this->assertSame('B2', $out[1]['id_bom']);
    }

    public function test_normalize_bom_list_skips_rows_without_id_bom(): void
    {
        $rows = [
            ['id_bom' => '', 'nama_bom' => 'No id'],
            ['nama_bom' => 'Missing key entirely'],
            ['id_bom' => 'B1', 'nama_bom' => 'Valid'],
        ];

        $out = PwaReferenceNormalizer::normalizeBomList($rows);

        $this->assertCount(1, $out);
        $this->assertSame('B1', $out[0]['id_bom']);
    }

    public function test_normalize_kanit_list_extracts_sorted_unique_operator_names(): void
    {
        $rows = [
            ['nama_operator' => 'Budi', 'jabatan' => 'kanit'],
            ['nama_operator' => 'Andi', 'jabatan' => 'kanit'],
            ['nama_operator' => 'Budi', 'jabatan' => 'kanit'],
            ['nama_operator' => '  Siti  '],
            ['nama_operator' => '   '],
        ];

        $out = PwaReferenceNormalizer::normalizeKanitList($rows);

        $this->assertSame(['Andi', 'Budi', 'Siti'], $out);
    }

    public function test_normalize_cutting_tools_maps_id_and_code_and_skips_empties(): void
    {
        $rows = [
            ['id' => 1, 'code' => ''],
            ['id' => 7, 'code' => 'CT-001'],
            ['id' => 8, 'code' => 'CT-002'],
            ['id' => 9],
        ];

        $out = PwaReferenceNormalizer::normalizeCuttingTools($rows);

        $this->assertCount(2, $out);
        $this->assertSame(7, $out[0]['id']);
        $this->assertSame('CT-001', $out[0]['code']);
        $this->assertSame('CT-001', $out[0]['label']);
        $this->assertSame('CT-001', $out[0]['value']);
    }

    public function test_normalize_session_identity_picks_safe_fields_and_drops_password(): void
    {
        $raw = [
            'id_operator' => 42,
            'nik' => '04050508',
            'password_op' => 'secret',
            'jabatan' => 'operator',
            'nama_operator' => 'Budi',
            'divisi' => 'Injection',
            'nama_kanit' => 'Andi',
            'status' => 'login',
            'extra_field' => 'ignored',
        ];

        $out = PwaReferenceNormalizer::normalizeSessionIdentity($raw);

        $this->assertSame('42', $out['id_operator']);
        $this->assertSame('Budi', $out['nama_operator']);
        $this->assertSame('Injection', $out['divisi']);
        $this->assertArrayNotHasKey('password_op', $out);
        $this->assertArrayNotHasKey('extra_field', $out);
    }

    public function test_normalize_session_identity_defaults_missing_fields_to_empty_string(): void
    {
        $out = PwaReferenceNormalizer::normalizeSessionIdentity([]);

        foreach (['id_operator', 'nik', 'nama_operator', 'jabatan', 'divisi', 'nama_kanit', 'status'] as $k) {
            $this->assertArrayHasKey($k, $out);
            $this->assertSame('', $out[$k]);
        }
    }
}
