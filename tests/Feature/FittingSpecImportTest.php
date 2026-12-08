<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FittingSpecImportTest extends TestCase
{
    use DatabaseTransactions;

    private $fitting;
    private $symbolD;
    private $symbolL;
    private $size;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::get()->first(function ($candidate) {
            return $candidate->canManageModule('view-master_fitting');
        });
        if (!$user) {
            $this->markTestSkipped('Butuh user yang boleh mengelola master (permission view-master_fitting atau role admin).');
        }
        $this->actingAs($user);

        $this->fitting = MasterFitting::create([
            'code' => 'IMPORT-TEST', 'name' => 'IMPORT TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $this->symbolD = MasterFittingSymbol::create([
            'fitting_id' => $this->fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $this->symbolL = MasterFittingSymbol::create([
            'fitting_id' => $this->fitting->id, 'symbol' => 'L', 'order' => 2,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $this->size = MasterFittingSize::create([
            'fitting_id' => $this->fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);
    }

    /**
     * Berkas unggahan sungguhan dari browser tersimpan di path sementara TANPA
     * ekstensi, jadi file uji juga dibuat tanpa ekstensi. Dulu versi test
     * memakai nama berakhiran .csv sehingga lolos, padahal di browser maatwebsite
     * gagal menebak jenis berkasnya dan endpoint balas 500.
     */
    private function csv(array $lines): UploadedFile
    {
        $content = "jenis,ukuran,simbol,min,toleransi,max\n" . implode("\n", $lines) . "\n";
        $path = tempnam(sys_get_temp_dir(), 'fitting');
        file_put_contents($path, $content);

        return new UploadedFile($path, 'spec.csv', 'text/csv', null, true);
    }

    public function test_preview_reports_counts_and_writes_nothing()
    {
        $response = $this->postJson(route('previewFittingSpecImport'), [
            'upload_file' => $this->csv([
                'IMPORT TEST,63,D,63.0,0.3,63.3',
                'IMPORT TEST,63,TIDAKADA,1,2,3',
                'JENIS NGAWUR,63,D,1,2,3',
                'IMPORT TEST,63,L,70,0,60',
            ]),
        ])->assertOk();

        $this->assertSame(1, $response->json('data.valid'));
        $this->assertCount(3, $response->json('data.issues'));
        // dibatasi ke jenis milik test ini: tabel yang sama dipakai data lain
        $written = MasterFittingSpec::where('size_id', $this->size->id)->whereNotNull('min')->count();
        $this->assertSame(0, $written, 'pratinjau tidak boleh menulis');
    }

    public function test_import_upserts_and_logs_with_import_action()
    {
        $this->postJson(route('importFittingSpec'), [
            'upload_file' => $this->csv(['IMPORT TEST,63,D,63.0,0.3,63.3']),
        ])->assertOk();

        $spec = MasterFittingSpec::where('size_id', $this->size->id)
            ->where('symbol_id', $this->symbolD->id)->firstOrFail();
        $this->assertSame(63.3, (float) $spec->max);

        $log = MasterFittingLog::where('fitting_id', $this->fitting->id)
            ->where('action', 'import')->where('field', 'max')->firstOrFail();
        $this->assertSame('63.3', $log->new_value);
    }

    public function test_import_does_not_wipe_rows_absent_from_the_file()
    {
        MasterFittingSpec::create([
            'size_id' => $this->size->id, 'symbol_id' => $this->symbolL->id,
            'min' => 124, 'toleransi' => 3, 'max' => 127, 'user_id' => 1,
        ]);

        $this->postJson(route('importFittingSpec'), [
            'upload_file' => $this->csv(['IMPORT TEST,63,D,63.0,0.3,63.3']),
        ])->assertOk();

        $untouched = MasterFittingSpec::where('size_id', $this->size->id)
            ->where('symbol_id', $this->symbolL->id)->firstOrFail();
        $this->assertSame(124.0, (float) $untouched->min, 'baris di luar file tidak boleh terhapus');
    }

    /**
     * D dan d adalah dimensi berbeda di lembar QC, jadi baris import untuk "d"
     * tidak boleh diam-diam mendarat di simbol "D".
     */
    public function test_symbol_matching_is_case_sensitive()
    {
        $response = $this->postJson(route('previewFittingSpecImport'), [
            'upload_file' => $this->csv(['IMPORT TEST,63,d,1,2,3']),
        ])->assertOk();

        $this->assertSame(0, $response->json('data.valid'));
        $this->assertStringContainsString('simbol "d" tidak ada', $response->json('data.issues.0.message'));
    }

    public function test_template_download_lists_every_size_and_symbol()
    {
        $response = $this->get(route('downloadFittingSpecTemplateCsv'))->assertOk();
        $body = $response->streamedContent();

        // fputcsv mengutip field yang mengandung spasi, jadi nama jenis berkutip
        $this->assertStringContainsString('"IMPORT TEST",63,D', $body);
        $this->assertStringContainsString('"IMPORT TEST",63,L', $body);
        $this->assertStringContainsString('jenis,ukuran,simbol,min,toleransi,max', $body);
    }
}
