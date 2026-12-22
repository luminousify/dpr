<?php

namespace Tests\Feature\Import;

use App\Services\Export\DprExportMapper;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class DprCsvImportTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_download_template_and_import_fixes_reverse_cavity_and_release_bugs(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'admin']);
        $productId = $this->createProduct(['kode_product' => '189674500', 'nama_product' => 'Cover CSV']);
        $bomId = $this->createBom($productId, ['nama_bom' => 'BOM CSV']);
        $toolId = $this->createCuttingTool(['code' => 'CT-IMP-1']);

        $this->actingAs($admin, 'admin');

        $this->get('/c_import_csv')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('import-csv/index'));

        $tpl = $this->get('/c_import_csv/download_template')->assertOk();
        $this->assertStringContainsString('Product ID', $tpl->streamedContent());

        // Build CSV using canonical export headers
        $headers = DprExportMapper::headers();
        $rowMap = array_fill_keys($headers, '');
        $rowMap['No.'] = '1';
        $rowMap['Tanggal'] = '2026-10-22';
        $rowMap['Mesin'] = '4';
        $rowMap['Shift'] = '1';
        $rowMap['Group Shift'] = 'A';
        $rowMap['Shift Hr'] = '8';
        $rowMap['W H'] = '7,5';
        $rowMap['O T'] = '0';
        $rowMap['Total LT'] = '0,5';
        $rowMap['Product ID'] = '189.674.500';
        $rowMap['Product Name'] = 'Cover CSV';
        $rowMap['Matl Lot No'] = 'LOT-99';
        $rowMap['Tool'] = '1';
        // 2880 pcs at CT Actual = 20s over 8h -> reverse cavity = (2880*20)/(8*3600) = 2 (tests CI3 $ct_mc_aktual bug fix!)
        $rowMap['OK'] = '2.880';
        $rowMap['Target Qty'] = '3.000';
        $rowMap['Total Defect'] = '15'; // intentional mismatch vs NG-Flash=10 to verify reconciliation warning
        $rowMap['CT Std'] = '20';
        $rowMap['CT Actual'] = '20';
        $rowMap['N-Prod'] = '20';
        $rowMap['G-Prod'] = '22';
        $rowMap['NG-Flash'] = '10';
        $rowMap['LT-Set Up Mold'] = '0,5';
        $rowMap['Runner'] = '1,25';
        $rowMap['Operator'] = 'Op CSV';
        $rowMap['Kanit'] = 'Marjoko';
        $rowMap['Customer'] = 'PT. Indonesia Epson Industry';
        $rowMap['Cutting Tool'] = 'CT-IMP-1';
        $rowMap['Verif. Kanit'] = 'V';

        $csvStream = fopen('php://temp', 'r+');
        $this->assertIsResource($csvStream);
        fputcsv($csvStream, $headers);
        fputcsv($csvStream, array_values($rowMap));
        rewind($csvStream);
        $csvContent = (string) stream_get_contents($csvStream);
        fclose($csvStream);

        $file = UploadedFile::fake()->createWithContent('import_test.csv', $csvContent);

        $this->post('/c_import_csv/upload_csv', ['csv_file' => $file])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('import-csv/preview')
                ->where('previewData.0.OK', 2880));

        $this->post('/c_import_csv/process_import')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('import-csv/result')
                ->where('result.success', 1)
                ->where('result.failed', 0)
                ->has('result.warnings', 1));

        $imported = DB::table('t_production_op')
            ->where('tanggal', '2026-10-22')
            ->where('id_bom', $bomId)
            ->first();
        $this->assertNotNull($imported);
        // Bug fix 1: reverse cavity computed AFTER parsing $ct_mc_aktual -> cavity = 2 (was stuck at 1 in CI3)
        $this->assertSame(2, (int) $imported->cavity);
        $this->assertSame(2880, (int) $imported->qty_ok);
        $this->assertSame(1, (int) $imported->cek_kanit);

        // Bug fix 2: $id_bom passed to importReleaseData -> t_production_op_release populated!
        $this->assertDatabaseHas('t_production_op_release', [
            'id_production' => $imported->id_production,
            'id_bom' => $bomId,
            'id_product' => $productId,
            'qty' => 2880,
        ]);

        // Defect, LT, and Cutting tool imported
        $this->assertDatabaseHas('t_production_op_dl', [
            'id_production' => $imported->id_production,
            'nama' => 'Flash',
            'type' => 'NG',
            'qty' => 10,
        ]);
        $this->assertDatabaseHas('t_production_op_dl', [
            'id_production' => $imported->id_production,
            'nama' => 'Set Up Mold',
            'type' => 'LT',
            'qty' => 0.5,
        ]);
        $this->assertDatabaseHas('t_production_op_cutting_tools_usage', [
            'id_production' => $imported->id_production,
            'cutting_tools_id' => $toolId,
        ]);
    }
}
