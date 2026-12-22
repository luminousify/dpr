<?php

namespace Tests\Unit\Master;

use App\Services\Master\MasterAllowlist;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MasterAllowlistTest extends TestCase
{
    public function test_allows_canonical_c_new_tables_and_primary_keys(): void
    {
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 't_product', 'id_product'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 't_no_mesin', 'id_no_mesin'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 't_nama_mesin', 'id_nama_mesin'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 't_operator', 'id_operator'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 't_defectdanlosstime', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'user', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'year_day', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'target_produksi', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'ppm_target', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'f_cost_target', 'id'));
        $this->assertTrue(MasterAllowlist::isAllowedForScope('c_new', 'master_supply', 'id'));
    }

    public function test_rejects_unlisted_table_or_mismatched_primary_key(): void
    {
        $this->assertFalse(MasterAllowlist::isAllowedForScope('c_new', 't_production_op', 'id_production_op'));
        $this->assertFalse(MasterAllowlist::isAllowedForScope('c_new', 't_sync_queue', 'id'));
        $this->assertFalse(MasterAllowlist::isAllowedForScope('c_new', 'user', 'user_name'));
        $this->assertFalse(MasterAllowlist::isAllowedForScope('c_machine', 'user', 'id'));
    }

    public function test_filter_writable_row_strips_unknown_columns_primary_key_and_control_chars(): void
    {
        $filtered = MasterAllowlist::filterWritableRow('master_supply', [
            'id' => 999,
            'kode_product' => " KP-01\t\r\n ",
            'nama_product' => "Cover\nPart",
            'atas' => '100',
            'bawah' => '20',
            'sql_injected_col' => 'DROP TABLE user',
        ]);

        $this->assertSame([
            'kode_product' => 'KP-01',
            'nama_product' => 'CoverPart',
            'atas' => '100',
            'bawah' => '20',
        ], $filtered);
    }

    public function test_validate_redirect_rejects_open_redirects(): void
    {
        $this->assertSame('master_supply', MasterAllowlist::validateRedirect('c_new', 'master_supply'));

        $this->expectException(InvalidArgumentException::class);
        MasterAllowlist::validateRedirect('c_new', 'https://evil.example/phish');
    }
}
