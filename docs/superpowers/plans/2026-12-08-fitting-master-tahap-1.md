# Modul Fitting Tahap 1 — Master Jenis/Simbol/Ukuran/Spec

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyediakan master fitting (jenis, simbol dimensi, ukuran, dan spesifikasi min/toleransi/max) lengkap dengan CRUD, import Excel/CSV, dan log perubahan per-field, sehingga QC bisa mulai mengisi spesifikasi sebelum modul transaksinya dibangun.

**Architecture:** Empat tabel master (`master_fittings` → `master_fitting_symbols` / `master_fitting_sizes` → `master_fitting_specs`) plus satu tabel audit `master_fitting_logs`. Semua penulisan — CRUD maupun import — lewat satu service `FittingMasterWriter` yang membandingkan nilai lama dan baru lalu mencatat setiap field yang berubah. Struktur jenis/simbol/ukuran di-seed dari `FITTING 2026.xlsx` sehingga QC tidak menyusun ulang 85 jenis dan 463 simbol.

**Tech Stack:** Laravel 8/9 (PHP 8.2), MySQL, Blade + jQuery + DataTables + select2 + toastr, maatwebsite/excel, PHPUnit lewat `php artisan test`.

## Global Constraints

- Spec sumber: `docs/superpowers/specs/2026-12-08-fitting-inspection-design.md`. Semua keputusan di sana berlaku.
- Bahasa kode & komentar mengikuti repo: komentar Bahasa Indonesia, nama kolom/route bahasa Inggris snake_case.
- Migrasi **hanya additive**. DB produksi `.136` tidak boleh di-drop/fresh.
- Tabel master dan log memakai kolom `user_id` dan `status` seperti master lain; `status` 1 = aktif, 0 = nonaktif.
- Penulisan ke empat tabel master WAJIB lewat `App\Services\FittingMasterWriter` — tidak boleh ada `Model::create/update/delete` langsung di controller atau importer.
- Import memakai **upsert**, bukan delete-then-create (jebakan `UploadMasterProduct` yang pernah menghapus nilai BE/TS karena kolomnya absen di file).
- Gate master memakai pola yang sudah ada: `auth()->user()->canManageModule('view-master_fitting')` untuk semua endpoint yang menulis.
- Nilai desimal disimpan ternormalisasi (koma → titik) lewat writer; input non-numerik ditolak.
- Setiap task diakhiri commit tersendiri. Jalankan `php artisan test` sebelum commit.
- Prasyarat test: migrasi Task 5 memberi permission `view-master_fitting` ke role yang sudah punya `view-master_product`. Jalankan `php artisan migrate` SEBELUM menjalankan feature test CRUD/import, kalau tidak semua test itu akan skip dengan pesan "Butuh user yang boleh mengelola master".

---

## File Structure

| File | Tanggung jawab |
|---|---|
| `database/migrations/2026_12_08_100001_create_master_fittings_table.php` | tabel jenis fitting |
| `database/migrations/2026_12_08_100002_create_master_fitting_symbols_table.php` | simbol dimensi per jenis |
| `database/migrations/2026_12_08_100003_create_master_fitting_sizes_table.php` | ukuran per jenis |
| `database/migrations/2026_12_08_100004_create_master_fitting_specs_table.php` | min/toleransi/max per ukuran × simbol |
| `database/migrations/2026_12_08_100005_create_master_fitting_logs_table.php` | audit per-field |
| `database/migrations/2026_12_08_100006_register_fitting_navigation.php` | permission + submenu Master Fitting |
| `app/Models/Master/MasterFitting.php` … `MasterFittingLog.php` | 5 model Eloquent + relasi |
| `database/seeders/data/fitting_master.json` | hasil ekstraksi Excel QC (jenis, simbol, ukuran) |
| `database/seeders/FittingMasterSeeder.php` | isi struktur master dari JSON, idempoten |
| `app/Services/FittingMasterWriter.php` | satu-satunya pintu tulis + pencatat log |
| `app/Services/FittingSpecImportParser.php` | baca & validasi file import jadi baris terstruktur |
| `app/Exports/Master/FittingSpecTemplateExport.php` | template import terisi (jenis×ukuran×simbol, nilai kosong) |
| `app/Http/Controllers/Master/FittingController.php` | endpoint halaman, CRUD, import, log |
| `app/Http/Requests/Master/Fitting/*.php` | validasi request |
| `resources/views/master/fitting/fitting-index.blade.php` | halaman master fitting |
| `public/lims/master/fitting/fitting.js` | perilaku halaman |
| `tests/Feature/FittingMasterSeederTest.php` | seeder idempoten & benar |
| `tests/Feature/FittingMasterWriterTest.php` | log per-field |
| `tests/Feature/FittingMasterCrudTest.php` | endpoint CRUD + guard hapus |
| `tests/Feature/FittingSpecImportTest.php` | preview, upsert, penolakan baris cacat |

---

### Task 1: Tabel & model master fitting

**Files:**
- Create: `database/migrations/2026_12_08_100001_create_master_fittings_table.php`
- Create: `database/migrations/2026_12_08_100002_create_master_fitting_symbols_table.php`
- Create: `database/migrations/2026_12_08_100003_create_master_fitting_sizes_table.php`
- Create: `database/migrations/2026_12_08_100004_create_master_fitting_specs_table.php`
- Create: `database/migrations/2026_12_08_100005_create_master_fitting_logs_table.php`
- Create: `app/Models/Master/MasterFitting.php`, `MasterFittingSymbol.php`, `MasterFittingSize.php`, `MasterFittingSpec.php`, `MasterFittingLog.php`
- Test: `tests/Feature/FittingMasterSchemaTest.php`

**Interfaces:**
- Consumes: —
- Produces:
  - `MasterFitting`: `code`, `name`, `measurement_count` (int, default 5), `status`, `user_id`; relasi `symbolsRelation()` (hasMany `MasterFittingSymbol`, `fitting_id`), `sizesRelation()` (hasMany `MasterFittingSize`, `fitting_id`).
  - `MasterFittingSymbol`: `fitting_id`, `symbol`, `order`, `uom`, `status`, `user_id`; relasi `fittingRelation()`.
  - `MasterFittingSize`: `fitting_id`, `size`, `status`, `user_id`; relasi `fittingRelation()`, `specsRelation()` (hasMany `MasterFittingSpec`, `size_id`).
  - `MasterFittingSpec`: `size_id`, `symbol_id`, `min`, `toleransi`, `max`, `user_id`; relasi `sizeRelation()`, `symbolRelation()`.
  - `MasterFittingLog`: `fitting_id`, `target_type`, `target_id`, `target_label`, `action`, `field`, `old_value`, `new_value`, `user_id`.

- [ ] **Step 1: Tulis test skema yang gagal**

`tests/Feature/FittingMasterSchemaTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fitting_tree_can_be_created_and_traversed()
    {
        $fitting = MasterFitting::create([
            'code' => 'TS-SOCKET-TEST', 'name' => 'TS SOCKET TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);
        $spec = MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $symbol->id,
            'min' => '63.0000', 'toleransi' => '0.3000', 'max' => '63.3000', 'user_id' => 1,
        ]);

        $this->assertSame(1, $fitting->symbolsRelation()->count());
        $this->assertSame(1, $fitting->sizesRelation()->count());
        $this->assertSame('D', $spec->symbolRelation->symbol);
        $this->assertSame('63', $spec->sizeRelation->size);
        $this->assertSame(5, $fitting->fresh()->measurement_count);
    }

    public function test_symbol_and_size_are_unique_per_fitting()
    {
        $fitting = MasterFitting::create([
            'code' => 'DUP-TEST', 'name' => 'DUP TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 2,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterSchemaTest`
Expected: FAIL — `Class "App\Models\Master\MasterFitting" not found`.

- [ ] **Step 3: Tulis lima migrasi**

`2026_12_08_100001_create_master_fittings_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fittings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name');
            // berapa kali satu entry diukur; lembar QC memakai 5
            $table->unsignedSmallInteger('measurement_count')->default(5);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fittings');
    }
}
```

`2026_12_08_100002_create_master_fitting_symbols_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSymbolsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_symbols', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // simbol apa adanya dari lembar QC: D, L1, "d x n", t1
            $table->string('symbol', 50);
            $table->unsignedSmallInteger('order')->default(1);
            $table->string('uom', 20)->default('mm');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['fitting_id', 'symbol']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_symbols');
    }
}
```

`2026_12_08_100003_create_master_fitting_sizes_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSizesTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_sizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // disimpan uppercase: 63, 8 X 6, 160 X 6", 2" X 63MM
            $table->string('size', 100);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['fitting_id', 'size']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_sizes');
    }
}
```

`2026_12_08_100004_create_master_fitting_specs_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSpecsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_specs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('size_id')->index();
            $table->unsignedBigInteger('symbol_id')->index();
            // dibiarkan null sampai QC mengisinya
            $table->decimal('min', 12, 4)->nullable();
            $table->decimal('toleransi', 12, 4)->nullable();
            $table->decimal('max', 12, 4)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['size_id', 'symbol_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_specs');
    }
}
```

`2026_12_08_100005_create_master_fitting_logs_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingLogsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // fitting | symbol | size | spec
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id')->nullable();
            // contoh: "TS SOCKET > 63 > D"
            $table->string('target_label');
            // create | update | delete | import
            $table->string('action', 20);
            $table->string('field', 60)->nullable();
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_logs');
    }
}
```

- [ ] **Step 4: Tulis lima model**

`app/Models/Master/MasterFitting.php`:

```php
<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFitting extends Model
{
    use HasFactory;

    protected $table = 'master_fittings';
    protected $guarded = [];
    protected $casts = [
        'measurement_count' => 'integer',
        'status' => 'integer',
    ];

    function symbolsRelation()
    {
        return $this->hasMany(MasterFittingSymbol::class, 'fitting_id', 'id');
    }

    function sizesRelation()
    {
        return $this->hasMany(MasterFittingSize::class, 'fitting_id', 'id');
    }
}
```

`app/Models/Master/MasterFittingSymbol.php`:

```php
<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSymbol extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_symbols';
    protected $guarded = [];
    protected $casts = [
        'order' => 'integer',
        'status' => 'integer',
    ];

    function fittingRelation()
    {
        return $this->hasOne(MasterFitting::class, 'id', 'fitting_id');
    }
}
```

`app/Models/Master/MasterFittingSize.php`:

```php
<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSize extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_sizes';
    protected $guarded = [];
    protected $casts = ['status' => 'integer'];

    function fittingRelation()
    {
        return $this->hasOne(MasterFitting::class, 'id', 'fitting_id');
    }

    function specsRelation()
    {
        return $this->hasMany(MasterFittingSpec::class, 'size_id', 'id');
    }
}
```

`app/Models/Master/MasterFittingSpec.php`:

```php
<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSpec extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_specs';
    protected $guarded = [];

    function sizeRelation()
    {
        return $this->hasOne(MasterFittingSize::class, 'id', 'size_id');
    }

    function symbolRelation()
    {
        return $this->hasOne(MasterFittingSymbol::class, 'id', 'symbol_id');
    }
}
```

`app/Models/Master/MasterFittingLog.php`:

```php
<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingLog extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_logs';
    protected $guarded = [];

    function userRelation()
    {
        return $this->hasOne(\App\Models\User::class, 'id', 'user_id');
    }
}
```

- [ ] **Step 5: Jalankan migrasi lalu test**

Run: `php artisan migrate && php artisan test --filter=FittingMasterSchemaTest`
Expected: PASS (2 tests).

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_12_08_1000*.php app/Models/Master/MasterFitting*.php tests/Feature/FittingMasterSchemaTest.php
git commit -m "feat(fitting): tabel & model master jenis, simbol, ukuran, spec, log"
```

---

### Task 2: Ekstraksi `FITTING 2026.xlsx` menjadi `fitting_master.json`

**Files:**
- Create: `database/seeders/data/fitting_master.json`
- Test: `tests/Feature/FittingMasterDataFileTest.php`

**Interfaces:**
- Consumes: —
- Produces: file JSON array of object:
  `{"code": "TS-SOCKET", "name": "TS SOCKET", "symbols": [{"symbol":"D","order":1},{"symbol":"L","order":2}], "sizes": ["63","110"]}`
  dipakai Task 3.

**Jebakan yang WAJIB ditangani saat mengekstrak** (sudah dibuktikan di file aslinya):
- Baris header tidak di nomor baris yang sama tiap sheet — cari baris yang memuat "TANGGAL" **atau** "TANGAL".
- Ejaan beragam: `STANDARD` / `STANDAR` / `STANDART`, `NO PP` / `NO.PP`, dan `OPERATOR` menggantikan `CUSTOMER` (sheet `FLANGE SOCKET`).
- Sebagian sheet tak punya kolom `NO PP`/`CUSTOMER` sama sekali — kolom simbol dimulai tepat setelah kolom standard.
- `DV ELBOW 45` punya dua kolom standard (`STANDARD` dan `STANDART`) berturut-turut.
- Sheet yang DILEWATI: `Sheet1`, `KOSONG`, `INSPECTION REPORT` (template/kosong).
- Sheet yang gagal dikenali harus DILAPORKAN ke layar, bukan dilewati diam-diam.

- [ ] **Step 1: Tulis test isi file yang gagal**

`tests/Feature/FittingMasterDataFileTest.php`:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Menjaga hasil ekstraksi FITTING 2026.xlsx tetap utuh: jumlah jenis,
 * kumpulan simbol per jenis, dan jenis-jenis bernama mirip yang mudah
 * tertukar.
 */
class FittingMasterDataFileTest extends TestCase
{
    private function data(): array
    {
        $path = database_path('seeders/data/fitting_master.json');
        $this->assertFileExists($path);

        return json_decode(file_get_contents($path), true);
    }

    public function test_file_contains_every_fitting_type()
    {
        $data = $this->data();
        $this->assertGreaterThanOrEqual(80, count($data));

        $names = array_column($data, 'name');
        foreach (['TS SOCKET', 'ALL BELL BEND 90', 'BELL BEND 90', 'DRESSER JOINT', 'SADLE BELL BRANCH 2026', 'FLANGE SOCKET'] as $expected) {
            $this->assertContains($expected, $names, $expected . ' hilang dari hasil ekstraksi');
        }
        $this->assertNotContains('KOSONG', $names);
        $this->assertNotContains('INSPECTION REPORT', $names);
    }

    public function test_symbol_sets_match_the_source_sheets()
    {
        $byName = collect($this->data())->keyBy('name');

        $this->assertSame(['D', 'L', 'Z', 't'], array_column($byName['TS SOCKET']['symbols'], 'symbol'));
        $this->assertSame(['D', 'Z', 'L', 't', 'R'], array_column($byName['ALL BELL BEND 90']['symbols'], 'symbol'));
        // jenis bernama mirip tapi simbolnya beda — jangan digabung
        $this->assertSame(['D', 'Z', 'L 1', 'L 2', 't', 'R'], array_column($byName['BELL BEND 90']['symbols'], 'symbol'));
        // jenis dengan simbol terbanyak
        $this->assertCount(12, $byName['ALL FLANGE TEE FLANGE BRANCH']['symbols']);
    }

    public function test_sizes_are_uppercase_and_unique()
    {
        foreach ($this->data() as $fitting) {
            $this->assertSame(array_values(array_unique($fitting['sizes'])), $fitting['sizes'], $fitting['name']);
            foreach ($fitting['sizes'] as $size) {
                $this->assertSame(mb_strtoupper($size), $size, $fitting['name'] . ' ukuran harus uppercase');
            }
        }
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterDataFileTest`
Expected: FAIL — file `fitting_master.json` belum ada.

- [ ] **Step 3: Tulis skrip ekstraksi sekali-pakai di scratchpad**

Simpan di scratchpad (JANGAN di-commit; yang di-commit hanya JSON-nya, mengikuti pola `bets_spec.json`):

```php
<?php
// scratchpad/extract_fitting.php — ekstrak struktur master dari lembar QC
require '/Users/f/Developer/pralon/lims/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = '/Users/f/Downloads/FITTING 2026.xlsx';
$skip = ['Sheet1', 'KOSONG', 'INSPECTION REPORT'];
$idColumns = ['NO', 'TANGGAL', 'TANGAL', 'PRODUK', 'SIZE', 'JUMLAH', 'STANDARD', 'STANDAR', 'STANDART', 'NOPP', 'NO.PP', 'CUSTOMER', 'OPERATOR'];

$reader = IOFactory::createReaderForFile($file);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($file);

$out = [];
$failed = [];
foreach ($spreadsheet->getAllSheets() as $sheet) {
    $title = trim($sheet->getTitle());
    if (in_array($title, $skip, true)) {
        continue;
    }

    $headerRow = null;
    $cells = [];
    for ($r = 1; $r <= 30; $r++) {
        $row = [];
        for ($c = 1; $c <= 24; $c++) {
            $row[$c] = trim((string) $sheet->getCellByColumnAndRow($c, $r)->getFormattedValue());
        }
        $joined = mb_strtoupper(implode('|', $row));
        if ((str_contains($joined, 'TANGGAL') || str_contains($joined, 'TANGAL')) && str_contains($joined, 'PRODUK')) {
            $headerRow = $r;
            $cells = $row;
            break;
        }
    }

    if (!$headerRow) {
        $failed[] = $title;
        continue;
    }

    // simbol = kolom setelah kolom identitas terakhir, berhenti di KETERANGAN
    $sizeColumn = null;
    $symbols = [];
    $seenIdentity = false;
    foreach ($cells as $c => $value) {
        if ($value === '') {
            continue;
        }
        $normalized = mb_strtoupper(preg_replace('/\s+/', '', $value));
        if ($normalized === 'SIZE') {
            $sizeColumn = $c;
        }
        if ($normalized === 'KETERANGAN') {
            break;
        }
        if (in_array($normalized, $idColumns, true)) {
            $seenIdentity = true;
            continue;
        }
        if ($seenIdentity) {
            $symbols[$c] = $value;
        }
    }

    if (!$symbols || !$sizeColumn) {
        $failed[] = $title;
        continue;
    }

    $sizes = [];
    for ($r = $headerRow + 1; $r <= $sheet->getHighestRow(); $r++) {
        $size = trim((string) $sheet->getCellByColumnAndRow($sizeColumn, $r)->getFormattedValue());
        if ($size !== '') {
            $sizes[mb_strtoupper($size)] = true;
        }
    }

    $order = 0;
    $out[] = [
        'code' => mb_strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $title)),
        'name' => $title,
        'symbols' => array_map(function ($symbol) use (&$order) {
            return ['symbol' => $symbol, 'order' => ++$order];
        }, array_values($symbols)),
        'sizes' => array_keys($sizes),
    ];
}

file_put_contents(
    '/Users/f/Developer/pralon/lims/database/seeders/data/fitting_master.json',
    json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo 'jenis=' . count($out)
    . ' simbol=' . array_sum(array_map(fn ($f) => count($f['symbols']), $out))
    . ' ukuran=' . array_sum(array_map(fn ($f) => count($f['sizes']), $out)) . PHP_EOL;
echo $failed ? ('SHEET GAGAL DIKENALI: ' . implode(', ', $failed) . PHP_EOL) : "semua sheet terbaca\n";
```

- [ ] **Step 4: Jalankan skrip & periksa laporannya**

Run: `php <scratchpad>/extract_fitting.php`
Expected: tercetak `jenis=85` (±1), `simbol≈463`, `ukuran≈308`, dan daftar sheet yang gagal dikenali **kosong**. Kalau ada yang gagal, perbaiki daftar sinonim lalu jalankan ulang — jangan biarkan sheet hilang diam-diam.

- [ ] **Step 5: Jalankan test**

Run: `php artisan test --filter=FittingMasterDataFileTest`
Expected: PASS (3 tests).

- [ ] **Step 6: Commit**

```bash
git add database/seeders/data/fitting_master.json tests/Feature/FittingMasterDataFileTest.php
git commit -m "feat(fitting): data struktur master hasil ekstraksi lembar QC"
```

---

### Task 3: Seeder struktur master

**Files:**
- Create: `database/seeders/FittingMasterSeeder.php`
- Test: `tests/Feature/FittingMasterSeederTest.php`

**Interfaces:**
- Consumes: `database/seeders/data/fitting_master.json` (Task 2), model dari Task 1.
- Produces: kelas `Database\Seeders\FittingMasterSeeder` dengan `run()`; mengisi `master_fittings`, `master_fitting_symbols`, `master_fitting_sizes`, dan satu baris `master_fitting_specs` **kosong** untuk tiap kombinasi ukuran × simbol.

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/FittingMasterSeederTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSpec;
use Database\Seeders\FittingMasterSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_fills_structure_and_blank_specs()
    {
        (new FittingMasterSeeder)->run();

        $socket = MasterFitting::where('name', 'TS SOCKET')->firstOrFail();
        $this->assertSame(5, $socket->measurement_count);
        $this->assertSame(1, $socket->status);
        $this->assertSame(
            ['D', 'L', 'Z', 't'],
            $socket->symbolsRelation()->orderBy('order')->pluck('symbol')->all()
        );

        $size = $socket->sizesRelation()->where('size', '63')->firstOrFail();
        $specs = MasterFittingSpec::where('size_id', $size->id)->get();
        $this->assertCount(4, $specs, 'satu baris spec per simbol');
        $this->assertNull($specs->first()->min);
        $this->assertNull($specs->first()->max);
    }

    public function test_seeder_is_idempotent_and_keeps_filled_specs()
    {
        (new FittingMasterSeeder)->run();

        $socket = MasterFitting::where('name', 'TS SOCKET')->firstOrFail();
        $size = $socket->sizesRelation()->where('size', '63')->firstOrFail();
        $spec = MasterFittingSpec::where('size_id', $size->id)->firstOrFail();
        $spec->update(['min' => 63, 'toleransi' => 0.3, 'max' => 63.3]);

        $fittingCount = MasterFitting::count();
        $specCount = MasterFittingSpec::count();

        (new FittingMasterSeeder)->run();

        $this->assertSame($fittingCount, MasterFitting::count(), 'jenis tidak boleh terduplikasi');
        $this->assertSame($specCount, MasterFittingSpec::count(), 'baris spec tidak boleh terduplikasi');
        $this->assertSame(63.0, (float) $spec->fresh()->min, 'nilai yang sudah diisi QC tidak boleh tertimpa');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterSeederTest`
Expected: FAIL — `Class "Database\Seeders\FittingMasterSeeder" not found`.

- [ ] **Step 3: Tulis seeder**

```php
<?php

namespace Database\Seeders;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Database\Seeder;

/**
 * Isi struktur master fitting (jenis, simbol, ukuran) dari lembar QC
 * FITTING 2026.xlsx yang sudah diekstrak ke fitting_master.json, lalu
 * siapkan baris spesifikasi KOSONG untuk tiap ukuran × simbol — angkanya
 * diisi QC lewat menu master atau import.
 *
 * Idempoten: dijalankan berulang tidak menduplikasi dan TIDAK menimpa
 * nilai spesifikasi yang sudah diisi.
 */
class FittingMasterSeeder extends Seeder
{
    public function run()
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/fitting_master.json')), true);
        $userId = 1;
        $created = 0;

        foreach ($rows as $row) {
            $fitting = MasterFitting::firstOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'measurement_count' => 5,
                    'status' => 1,
                    'user_id' => $userId,
                ]
            );

            $symbols = [];
            foreach ($row['symbols'] as $symbol) {
                $symbols[] = MasterFittingSymbol::firstOrCreate(
                    ['fitting_id' => $fitting->id, 'symbol' => $symbol['symbol']],
                    ['order' => $symbol['order'], 'uom' => 'mm', 'status' => 1, 'user_id' => $userId]
                );
            }

            foreach ($row['sizes'] as $sizevalue) {
                $size = MasterFittingSize::firstOrCreate(
                    ['fitting_id' => $fitting->id, 'size' => $sizevalue],
                    ['status' => 1, 'user_id' => $userId]
                );

                foreach ($symbols as $symbol) {
                    MasterFittingSpec::firstOrCreate(
                        ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                        ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => $userId]
                    );
                }
            }

            $created++;
        }

        $this->command and $this->command->info('Master fitting: ' . $created . ' jenis diproses.');
    }
}
```

Catatan: variabel loop ukuran ditulis `$sizevalue` konsisten di dua tempat — pakai nama itu persis, jangan `$size` (bentrok dengan model).

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=FittingMasterSeederTest`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add database/seeders/FittingMasterSeeder.php tests/Feature/FittingMasterSeederTest.php
git commit -m "feat(fitting): seeder struktur master dari lembar QC"
```

---

### Task 4: `FittingMasterWriter` — satu pintu tulis + log per-field

**Files:**
- Create: `app/Services/FittingMasterWriter.php`
- Test: `tests/Feature/FittingMasterWriterTest.php`

**Interfaces:**
- Consumes: model Task 1.
- Produces:

```php
final class FittingMasterWriter
{
    public function __construct(?int $userId = null);

    /** $context = ['fitting_id' => int, 'target_type' => 'fitting|symbol|size|spec', 'label' => string, 'action' => 'create|update|import'] */
    public function create(Model $model, array $attributes, array $context): Model;
    public function update(Model $model, array $attributes, array $context): Model;
    public function delete(Model $model, array $context): void;

    /** '63,3' -> '63.3'; '' / null -> null; non-numerik -> ValidationException */
    public static function normalizeDecimal($raw, string $field = 'value'): ?string;
}
```

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/FittingMasterWriterTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Services\FittingMasterWriter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FittingMasterWriterTest extends TestCase
{
    use DatabaseTransactions;

    private function writer(): FittingMasterWriter
    {
        return new FittingMasterWriter(1);
    }

    private function fitting(): MasterFitting
    {
        return MasterFitting::create([
            'code' => 'WRITER-TEST', 'name' => 'WRITER TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
    }

    public function test_update_logs_only_changed_fields_with_old_and_new_value()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->update($fitting, ['name' => 'WRITER TEST BARU', 'measurement_count' => 5], [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => 'WRITER TEST',
        ]);

        $logs = MasterFittingLog::where('fitting_id', $fitting->id)->get();
        $this->assertCount(1, $logs, 'measurement_count tidak berubah, tidak boleh ikut dicatat');
        $this->assertSame('name', $logs[0]->field);
        $this->assertSame('WRITER TEST', $logs[0]->old_value);
        $this->assertSame('WRITER TEST BARU', $logs[0]->new_value);
        $this->assertSame('update', $logs[0]->action);
        $this->assertSame(1, (int) $logs[0]->user_id);
        $this->assertSame('WRITER TEST BARU', $fitting->fresh()->name);
    }

    public function test_create_and_delete_are_recorded()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->delete($fitting, [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => 'WRITER TEST',
        ]);

        $log = MasterFittingLog::where('fitting_id', $fitting->id)->firstOrFail();
        $this->assertSame('delete', $log->action);
        $this->assertNull(MasterFitting::find($fitting->id));
    }

    public function test_import_action_is_labelled_differently()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->update($fitting, ['name' => 'DARI IMPORT'], [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting',
            'label' => 'WRITER TEST', 'action' => 'import',
        ]);

        $this->assertSame('import', MasterFittingLog::where('fitting_id', $fitting->id)->firstOrFail()->action);
    }

    public function test_decimal_is_normalised_and_rejects_rubbish()
    {
        $this->assertSame('63.3', FittingMasterWriter::normalizeDecimal('63,3'));
        $this->assertNull(FittingMasterWriter::normalizeDecimal(''));
        $this->assertNull(FittingMasterWriter::normalizeDecimal(null));

        $this->expectException(ValidationException::class);
        FittingMasterWriter::normalizeDecimal('enam puluh');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterWriterTest`
Expected: FAIL — `Class "App\Services\FittingMasterWriter" not found`.

- [ ] **Step 3: Tulis service**

```php
<?php

namespace App\Services;

use App\Models\Master\MasterFittingLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu tulis ke master fitting. Semua perubahan — lewat form
 * maupun import — melewati kelas ini supaya tidak ada jalur yang bisa
 * melewati pencatatan log. Log dicatat per FIELD: apa yang berubah, dari
 * nilai apa ke nilai apa, oleh siapa.
 */
final class FittingMasterWriter
{
    private int $userId;

    public function __construct(?int $userId = null)
    {
        $this->userId = $userId ?: (int) optional(auth()->user())->id;
    }

    public function create(Model $model, array $attributes, array $context): Model
    {
        return DB::transaction(function () use ($model, $attributes, $context) {
            $model->fill($attributes + ['user_id' => $this->userId])->save();

            foreach ($attributes as $field => $value) {
                $this->log($context, $model, $field, null, $value, $context['action'] ?? 'create');
            }

            return $model;
        });
    }

    public function update(Model $model, array $attributes, array $context): Model
    {
        return DB::transaction(function () use ($model, $attributes, $context) {
            $changes = [];
            foreach ($attributes as $field => $value) {
                $old = $model->getAttribute($field);
                if ($this->same($old, $value)) {
                    continue;
                }
                $changes[$field] = [$old, $value];
            }

            if (!$changes) {
                return $model;
            }

            $model->fill($attributes + ['user_id' => $this->userId])->save();

            foreach ($changes as $field => [$old, $new]) {
                $this->log($context, $model, $field, $old, $new, $context['action'] ?? 'update');
            }

            return $model;
        });
    }

    public function delete(Model $model, array $context): void
    {
        DB::transaction(function () use ($model, $context) {
            $this->log($context, $model, null, null, null, $context['action'] ?? 'delete');
            $model->delete();
        });
    }

    public static function normalizeDecimal($raw, string $field = 'value'): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = str_replace(',', '.', trim((string) $raw));
        if ($value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            throw ValidationException::withMessages([
                $field => ['Nilai "' . $raw . '" bukan angka.'],
            ]);
        }

        return $value;
    }

    private function same($old, $new): bool
    {
        if ($old === null || $new === null) {
            return $old === null && ($new === null || $new === '');
        }

        if (is_numeric($old) && is_numeric($new)) {
            return (float) $old === (float) $new;
        }

        return (string) $old === (string) $new;
    }

    private function log(array $context, Model $model, ?string $field, $old, $new, string $action): void
    {
        MasterFittingLog::create([
            'fitting_id' => $context['fitting_id'],
            'target_type' => $context['target_type'],
            'target_id' => $model->getKey(),
            'target_label' => $context['label'],
            'action' => $action,
            'field' => $field,
            'old_value' => $old === null ? null : (string) $old,
            'new_value' => $new === null ? null : (string) $new,
            'user_id' => $this->userId,
        ]);
    }
}
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=FittingMasterWriterTest`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/FittingMasterWriter.php tests/Feature/FittingMasterWriterTest.php
git commit -m "feat(fitting): service penulis master dengan log perubahan per-field"
```

---

### Task 5: Controller CRUD, route, permission & menu

**Files:**
- Create: `app/Http/Controllers/Master/FittingController.php`
- Create: `app/Http/Requests/Master/Fitting/SaveFittingRequest.php`
- Create: `app/Http/Requests/Master/Fitting/SaveFittingSymbolRequest.php`
- Create: `app/Http/Requests/Master/Fitting/SaveFittingSizeRequest.php`
- Create: `app/Http/Requests/Master/Fitting/SaveFittingSpecsRequest.php`
- Create: `database/migrations/2026_12_08_100006_register_fitting_navigation.php`
- Modify: `routes/web.php` (blok `// Master`, setelah blok Master Laboratory)
- Test: `tests/Feature/FittingMasterCrudTest.php`

**Penyimpangan dari spec yang disengaja:** spec menulis "jenis/ukuran/simbol yang sudah dipakai transaksi hanya bisa dinonaktifkan". Tabel transaksi baru ada di Tahap 2, jadi di tahap ini guard-nya memakai patokan yang sudah tersedia: **baris spesifikasi yang sudah berisi angka tidak boleh dihapus**. Saat Tahap 2 dikerjakan, tambahkan pengecekan pemakaian transaksi ke `refuseWhenSpecFilled`.

**Interfaces:**
- Consumes: `FittingMasterWriter` (Task 4), model (Task 1).
- Produces route bernama: `master_fitting` (GET halaman), `getFittings`, `getFittingDetail`, `saveFitting`, `saveFittingSymbol`, `saveFittingSize`, `saveFittingSpecs`, `deleteFittingRecord`, `getFittingLogs`.

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/FittingMasterCrudTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterCrudTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Endpoint master dijaga canManageModule(): butuh permission
     * view-master_fitting ATAU role yang namanya mengandung "admin".
     * User sembarangan akan kena 403 dan membuat test gagal menyesatkan.
     */
    private function actAsManager(): User
    {
        $user = User::get()->first(function ($candidate) {
            return $candidate->canManageModule('view-master_fitting');
        });

        if (!$user) {
            $this->markTestSkipped('Butuh user yang boleh mengelola master (permission view-master_fitting atau role admin).');
        }

        $this->actingAs($user);

        return $user;
    }

    public function test_fitting_can_be_created_and_change_is_logged()
    {
        $this->actAsManager();

        $response = $this->postJson(route('saveFitting'), [
            'code' => 'CRUD-TEST', 'name' => 'CRUD TEST', 'measurement_count' => 5, 'status' => 1,
        ])->assertOk();

        $id = $response->json('data.id');
        $this->assertNotEmpty($id);

        $this->postJson(route('saveFitting'), [
            'id' => $id, 'code' => 'CRUD-TEST', 'name' => 'CRUD TEST UBAH', 'measurement_count' => 3, 'status' => 1,
        ])->assertOk();

        $logs = MasterFittingLog::where('fitting_id', $id)->where('action', 'update')->get();
        $this->assertSame(
            ['measurement_count', 'name'],
            $logs->pluck('field')->sort()->values()->all()
        );
        $this->assertSame('CRUD TEST', $logs->firstWhere('field', 'name')->old_value);
        $this->assertSame('CRUD TEST UBAH', $logs->firstWhere('field', 'name')->new_value);
    }

    public function test_specs_are_saved_per_size_and_reject_min_above_max()
    {
        $this->actAsManager();

        $fitting = MasterFitting::create([
            'code' => 'SPEC-TEST', 'name' => 'SPEC TEST', 'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1, 'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);

        $this->postJson(route('saveFittingSpecs'), [
            'size_id' => $size->id,
            'specs' => [
                ['symbol_id' => $symbol->id, 'min' => '63,0', 'toleransi' => '0,3', 'max' => '63.3'],
            ],
        ])->assertOk();

        $spec = MasterFittingSpec::where('size_id', $size->id)->firstOrFail();
        $this->assertSame(63.0, (float) $spec->min, 'koma harus dinormalkan jadi titik');
        $this->assertSame(63.3, (float) $spec->max);

        $this->postJson(route('saveFittingSpecs'), [
            'size_id' => $size->id,
            'specs' => [
                ['symbol_id' => $symbol->id, 'min' => '70', 'toleransi' => '0.3', 'max' => '60'],
            ],
        ])->assertStatus(422);
    }

    public function test_used_fitting_cannot_be_deleted_but_can_be_deactivated()
    {
        $this->actAsManager();

        $fitting = MasterFitting::create([
            'code' => 'DEL-TEST', 'name' => 'DEL TEST', 'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1, 'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);
        MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $symbol->id,
            'min' => 63, 'toleransi' => 0.3, 'max' => 63.3, 'user_id' => 1,
        ]);

        // ukuran yang spec-nya sudah terisi tidak boleh dihapus
        $this->postJson(route('deleteFittingRecord'), [
            'target_type' => 'size', 'id' => $size->id,
        ])->assertStatus(422);

        $this->postJson(route('saveFittingSize'), [
            'id' => $size->id, 'fitting_id' => $fitting->id, 'size' => '63', 'status' => 0,
        ])->assertOk();
        $this->assertSame(0, $size->fresh()->status);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterCrudTest`
Expected: FAIL — route `saveFitting` tidak dikenal.

- [ ] **Step 3: Tulis empat form request**

`app/Http/Requests/Master/Fitting/SaveFittingRequest.php`:

```php
<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fittings,id',
            'code' => [
                'required', 'string', 'max:100',
                Rule::unique('master_fittings', 'code')->ignore($this->input('id')),
            ],
            'name' => 'required|string|max:255',
            'measurement_count' => 'required|integer|min:1|max:50',
            'status' => 'required|integer|in:0,1',
        ];
    }
}
```

`SaveFittingSymbolRequest.php`:

```php
<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingSymbolRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fitting_symbols,id',
            'fitting_id' => 'required|integer|exists:master_fittings,id',
            'symbol' => [
                'required', 'string', 'max:50',
                Rule::unique('master_fitting_symbols', 'symbol')
                    ->where('fitting_id', $this->input('fitting_id'))
                    ->ignore($this->input('id')),
            ],
            'order' => 'required|integer|min:1|max:99',
            'uom' => 'nullable|string|max:20',
            'status' => 'required|integer|in:0,1',
        ];
    }
}
```

`SaveFittingSizeRequest.php`:

```php
<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingSizeRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fitting_sizes,id',
            'fitting_id' => 'required|integer|exists:master_fittings,id',
            'size' => [
                'required', 'string', 'max:100',
                Rule::unique('master_fitting_sizes', 'size')
                    ->where('fitting_id', $this->input('fitting_id'))
                    ->ignore($this->input('id')),
            ],
            'status' => 'required|integer|in:0,1',
        ];
    }
}
```

`SaveFittingSpecsRequest.php`:

```php
<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;

class SaveFittingSpecsRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'size_id' => 'required|integer|exists:master_fitting_sizes,id',
            'specs' => 'required|array|min:1',
            'specs.*.symbol_id' => 'required|integer|exists:master_fitting_symbols,id',
            'specs.*.min' => 'nullable|string|max:30',
            'specs.*.toleransi' => 'nullable|string|max:30',
            'specs.*.max' => 'nullable|string|max:30',
        ];
    }
}
```

- [ ] **Step 4: Tulis controller**

`app/Http/Controllers/Master/FittingController.php`:

```php
<?php

namespace App\Http\Controllers\Master;

use App\Helper\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Fitting\SaveFittingRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSizeRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSpecsRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSymbolRequest;
use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Services\FittingMasterWriter;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FittingController extends Controller
{
    function index()
    {
        return view('master.fitting.fitting-index');
    }

    function getFittings(Request $request)
    {
        $query = MasterFitting::withCount([
            'symbolsRelation as symbol_count' => fn ($q) => $q->where('status', 1),
            'sizesRelation as size_count' => fn ($q) => $q->where('status', 1),
        ]);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    function getFittingDetail(Request $request)
    {
        $fitting = MasterFitting::with([
            'symbolsRelation' => fn ($q) => $q->orderBy('order'),
            'sizesRelation' => fn ($q) => $q->orderBy('size'),
        ])->findOrFail($request->id);

        $specs = MasterFittingSpec::whereIn('size_id', $fitting->sizesRelation->pluck('id'))->get();

        return response()->json(['data' => $fitting, 'specs' => $specs]);
    }

    function saveFitting(Request $request, SaveFittingRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $attributes = [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'measurement_count' => (int) $request->measurement_count,
            'status' => (int) $request->status,
        ];

        $writer = new FittingMasterWriter();
        if ($request->id) {
            $fitting = MasterFitting::findOrFail($request->id);
            $writer->update($fitting, $attributes, [
                'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => $fitting->name,
            ]);
        } else {
            $fitting = new MasterFitting();
            $writer->create($fitting, $attributes, [
                'fitting_id' => 0, 'target_type' => 'fitting', 'label' => $attributes['name'],
            ]);
            MasterFittingLog::where('fitting_id', 0)
                ->where('target_id', $fitting->id)
                ->update(['fitting_id' => $fitting->id]);
        }

        return ResponseFormatter::success(['id' => $fitting->id], 'Jenis fitting tersimpan');
    }

    function saveFittingSymbol(Request $request, SaveFittingSymbolRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $fitting = MasterFitting::findOrFail($request->fitting_id);
        $attributes = [
            'fitting_id' => $fitting->id,
            'symbol' => trim($request->symbol),
            'order' => (int) $request->order,
            'uom' => $request->uom ? trim($request->uom) : 'mm',
            'status' => (int) $request->status,
        ];
        $context = [
            'fitting_id' => $fitting->id,
            'target_type' => 'symbol',
            'label' => $fitting->name . ' > ' . $attributes['symbol'],
        ];

        $writer = new FittingMasterWriter();
        $symbol = $request->id ? MasterFittingSymbol::findOrFail($request->id) : new MasterFittingSymbol();
        $request->id ? $writer->update($symbol, $attributes, $context) : $writer->create($symbol, $attributes, $context);

        // simbol baru: siapkan baris spec kosong untuk semua ukuran jenis ini
        foreach ($fitting->sizesRelation as $size) {
            MasterFittingSpec::firstOrCreate(
                ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => auth()->user()->id]
            );
        }

        return ResponseFormatter::success(['id' => $symbol->id], 'Simbol tersimpan');
    }

    function saveFittingSize(Request $request, SaveFittingSizeRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $fitting = MasterFitting::findOrFail($request->fitting_id);
        $attributes = [
            'fitting_id' => $fitting->id,
            'size' => strtoupper(trim($request->size)),
            'status' => (int) $request->status,
        ];
        $context = [
            'fitting_id' => $fitting->id,
            'target_type' => 'size',
            'label' => $fitting->name . ' > ' . $attributes['size'],
        ];

        $writer = new FittingMasterWriter();
        $size = $request->id ? MasterFittingSize::findOrFail($request->id) : new MasterFittingSize();
        $request->id ? $writer->update($size, $attributes, $context) : $writer->create($size, $attributes, $context);

        foreach ($fitting->symbolsRelation as $symbol) {
            MasterFittingSpec::firstOrCreate(
                ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => auth()->user()->id]
            );
        }

        return ResponseFormatter::success(['id' => $size->id], 'Ukuran tersimpan');
    }

    function saveFittingSpecs(Request $request, SaveFittingSpecsRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $size = MasterFittingSize::findOrFail($request->size_id);
        $fitting = MasterFitting::findOrFail($size->fitting_id);
        $writer = new FittingMasterWriter();

        foreach ($request->specs as $index => $row) {
            $symbol = MasterFittingSymbol::findOrFail($row['symbol_id']);
            $values = [
                'min' => FittingMasterWriter::normalizeDecimal($row['min'] ?? null, 'specs.' . $index . '.min'),
                'toleransi' => FittingMasterWriter::normalizeDecimal($row['toleransi'] ?? null, 'specs.' . $index . '.toleransi'),
                'max' => FittingMasterWriter::normalizeDecimal($row['max'] ?? null, 'specs.' . $index . '.max'),
            ];

            if ($values['min'] !== null && $values['max'] !== null && (float) $values['min'] > (float) $values['max']) {
                throw ValidationException::withMessages([
                    'specs.' . $index . '.min' => [$symbol->symbol . ': Min tidak boleh lebih besar dari Max.'],
                ]);
            }

            $spec = MasterFittingSpec::firstOrNew(['size_id' => $size->id, 'symbol_id' => $symbol->id]);
            $context = [
                'fitting_id' => $fitting->id,
                'target_type' => 'spec',
                'label' => $fitting->name . ' > ' . $size->size . ' > ' . $symbol->symbol,
            ];

            $spec->exists
                ? $writer->update($spec, $values, $context)
                : $writer->create($spec, $values + ['size_id' => $size->id, 'symbol_id' => $symbol->id], $context);
        }

        return ResponseFormatter::success(['size_id' => $size->id], 'Spesifikasi tersimpan');
    }

    function deleteFittingRecord(Request $request)
    {
        $this->guard();
        $request->validate([
            'target_type' => 'required|in:fitting,symbol,size',
            'id' => 'required|integer',
        ]);

        $writer = new FittingMasterWriter();

        if ($request->target_type === 'size') {
            $size = MasterFittingSize::findOrFail($request->id);
            $this->refuseWhenSpecFilled(MasterFittingSpec::where('size_id', $size->id));
            $fitting = MasterFitting::findOrFail($size->fitting_id);
            MasterFittingSpec::where('size_id', $size->id)->delete();
            $writer->delete($size, [
                'fitting_id' => $fitting->id, 'target_type' => 'size',
                'label' => $fitting->name . ' > ' . $size->size,
            ]);
        } elseif ($request->target_type === 'symbol') {
            $symbol = MasterFittingSymbol::findOrFail($request->id);
            $this->refuseWhenSpecFilled(MasterFittingSpec::where('symbol_id', $symbol->id));
            $fitting = MasterFitting::findOrFail($symbol->fitting_id);
            MasterFittingSpec::where('symbol_id', $symbol->id)->delete();
            $writer->delete($symbol, [
                'fitting_id' => $fitting->id, 'target_type' => 'symbol',
                'label' => $fitting->name . ' > ' . $symbol->symbol,
            ]);
        } else {
            $fitting = MasterFitting::findOrFail($request->id);
            $sizeIds = MasterFittingSize::where('fitting_id', $fitting->id)->pluck('id');
            $this->refuseWhenSpecFilled(MasterFittingSpec::whereIn('size_id', $sizeIds));
            MasterFittingSpec::whereIn('size_id', $sizeIds)->delete();
            MasterFittingSize::where('fitting_id', $fitting->id)->delete();
            MasterFittingSymbol::where('fitting_id', $fitting->id)->delete();
            $writer->delete($fitting, [
                'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => $fitting->name,
            ]);
        }

        return ResponseFormatter::success(null, 'Data dihapus');
    }

    function getFittingLogs(Request $request)
    {
        $query = MasterFittingLog::with('userRelation')->orderBy('id', 'desc');

        if ($request->fitting_id) {
            $query->where('fitting_id', $request->fitting_id);
        }
        if ($request->from && $request->to) {
            $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
        }

        return response()->json(['data' => $query->limit(500)->get()]);
    }

    /**
     * Baris spec yang SUDAH berisi angka tidak boleh ikut terhapus diam-diam;
     * yang seperti itu cukup dinonaktifkan.
     */
    private function refuseWhenSpecFilled($specQuery): void
    {
        $filled = (clone $specQuery)->where(function ($q) {
            $q->whereNotNull('min')->orWhereNotNull('toleransi')->orWhereNotNull('max');
        })->exists();

        if ($filled) {
            throw ValidationException::withMessages([
                'id' => ['Spesifikasinya sudah terisi. Nonaktifkan saja, jangan dihapus.'],
            ]);
        }
    }

    private function guard(): void
    {
        if (!auth()->user()->canManageModule('view-master_fitting')) {
            abort(403, 'You are not allowed to manage this master data');
        }
    }
}
```

- [ ] **Step 5: Daftarkan route**

Di `routes/web.php`, tepat setelah baris komentar penutup `// Master Laboratory` (sekitar baris 137), sisipkan:

```php
			// Master Fitting
			Route::get('/master_fitting', 'App\Http\Controllers\Master\FittingController@index')->name('master_fitting');
			Route::get('/getFittings', 'App\Http\Controllers\Master\FittingController@getFittings')->name('getFittings');
			Route::get('/getFittingDetail', 'App\Http\Controllers\Master\FittingController@getFittingDetail')->name('getFittingDetail');
			Route::post('/saveFitting', 'App\Http\Controllers\Master\FittingController@saveFitting')->name('saveFitting');
			Route::post('/saveFittingSymbol', 'App\Http\Controllers\Master\FittingController@saveFittingSymbol')->name('saveFittingSymbol');
			Route::post('/saveFittingSize', 'App\Http\Controllers\Master\FittingController@saveFittingSize')->name('saveFittingSize');
			Route::post('/saveFittingSpecs', 'App\Http\Controllers\Master\FittingController@saveFittingSpecs')->name('saveFittingSpecs');
			Route::post('/deleteFittingRecord', 'App\Http\Controllers\Master\FittingController@deleteFittingRecord')->name('deleteFittingRecord');
			Route::get('/getFittingLogs', 'App\Http\Controllers\Master\FittingController@getFittingLogs')->name('getFittingLogs');
			// Master Fitting
```

- [ ] **Step 6: Tulis migrasi permission & menu**

`database/migrations/2026_12_08_100006_register_fitting_navigation.php` — meniru `2026_09_18_100009_register_laboratory_navigation.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RegisterFittingNavigation extends Migration
{
    public function up()
    {
        $now = now();
        $masterMenuId = DB::table('menus')->where('link', 'master')->value('id');

        DB::table('permissions')->updateOrInsert(
            ['name' => 'view-master_fitting', 'guard_name' => 'web'],
            ['updated_at' => $now, 'created_at' => $now]
        );

        if ($masterMenuId) {
            DB::table('submenus')->updateOrInsert(
                ['link' => 'master_fitting'],
                [
                    'name' => 'Master Fitting',
                    'permission_name' => 'view-master_fitting',
                    'status' => 1,
                    'icon' => 'fa-solid fa-wrench',
                    'id_menu' => $masterMenuId,
                    'order' => 0,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // beri akses ke role yang sudah boleh melihat Master Product
        $fittingPermissionId = DB::table('permissions')
            ->where('name', 'view-master_fitting')->where('guard_name', 'web')->value('id');
        $productPermissionId = DB::table('permissions')
            ->where('name', 'view-master_product')->where('guard_name', 'web')->value('id');

        if ($fittingPermissionId && $productPermissionId) {
            $roleIds = DB::table('role_has_permissions')
                ->where('permission_id', $productPermissionId)->pluck('role_id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->updateOrInsert([
                    'permission_id' => $fittingPermissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'view-master_fitting')->where('guard_name', 'web')->value('id');

        if ($permissionId) {
            DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        DB::table('submenus')->where('link', 'master_fitting')->delete();
    }
}
```

- [ ] **Step 7: Jalankan migrasi & test**

Run: `php artisan migrate && php artisan test --filter=FittingMasterCrudTest`
Expected: PASS (3 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Master/FittingController.php app/Http/Requests/Master/Fitting routes/web.php database/migrations/2026_12_08_100006_register_fitting_navigation.php tests/Feature/FittingMasterCrudTest.php
git commit -m "feat(fitting): endpoint CRUD master fitting, permission, dan menu"
```

---

### Task 6: Import Excel/CSV + pratinjau + template terisi

**Files:**
- Create: `app/Services/FittingSpecImportParser.php`
- Create: `app/Exports/Master/FittingSpecTemplateExport.php`
- Modify: `app/Http/Controllers/Master/FittingController.php` (tambah 4 method)
- Modify: `routes/web.php` (4 route di blok Master Fitting)
- Test: `tests/Feature/FittingSpecImportTest.php`

**Interfaces:**
- Consumes: `FittingMasterWriter` (Task 4), model (Task 1).
- Produces:
  - `FittingSpecImportParser::parse(string $path): array` → `['rows' => [...], 'issues' => [...]]`. Tiap `rows` item: `['line' => int, 'size_id' => int, 'symbol_id' => int, 'label' => string, 'fitting_id' => int, 'min' => ?string, 'toleransi' => ?string, 'max' => ?string, 'changed' => bool]`. Tiap `issues` item: `['line' => int, 'message' => string]`.
  - Route: `previewFittingSpecImport`, `importFittingSpec`, `downloadFittingSpecTemplate`, `downloadFittingSpecTemplateCsv`.

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/FittingSpecImportTest.php`:

```php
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

    private function csv(array $lines): UploadedFile
    {
        $content = "jenis,ukuran,simbol,min,toleransi,max\n" . implode("\n", $lines) . "\n";
        $path = tempnam(sys_get_temp_dir(), 'fitting') . '.csv';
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
        $this->assertSame(0, MasterFittingSpec::whereNotNull('min')->count(), 'pratinjau tidak boleh menulis');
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

    public function test_template_download_lists_every_size_and_symbol()
    {
        $response = $this->get(route('downloadFittingSpecTemplateCsv'))->assertOk();
        $body = $response->streamedContent();

        $this->assertStringContainsString('IMPORT TEST,63,D', $body);
        $this->assertStringContainsString('IMPORT TEST,63,L', $body);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingSpecImportTest`
Expected: FAIL — route `previewFittingSpecImport` tidak dikenal.

- [ ] **Step 3: Tulis parser**

`app/Services/FittingSpecImportParser.php`:

```php
<?php

namespace App\Services;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Membaca file import spesifikasi fitting (format panjang: satu baris per
 * simbol) menjadi baris terstruktur + daftar masalah. TIDAK menulis apa pun —
 * dipakai bersama oleh pratinjau dan proses impor sebenarnya, supaya yang
 * ditampilkan di pratinjau persis yang akan dikerjakan.
 */
class FittingSpecImportParser
{
    public function parse(string $path): array
    {
        $sheets = Excel::toArray([], $path);
        $sheet = $sheets[0] ?? [];

        $rows = [];
        $issues = [];

        $fittings = MasterFitting::get()->keyBy(fn ($f) => mb_strtoupper(trim($f->name)));
        $symbols = MasterFittingSymbol::get()->groupBy('fitting_id');
        $sizes = MasterFittingSize::get()->groupBy('fitting_id');

        foreach ($sheet as $index => $raw) {
            $line = $index + 1;
            $cells = array_map(fn ($cell) => trim((string) $cell), array_values($raw));

            if ($line === 1 || count(array_filter($cells, fn ($c) => $c !== '')) === 0) {
                continue; // baris judul atau kosong
            }

            [$jenis, $ukuran, $simbol, $min, $toleransi, $max] = array_pad($cells, 6, '');

            $fitting = $fittings->get(mb_strtoupper($jenis));
            if (!$fitting) {
                $issues[] = ['line' => $line, 'message' => 'Jenis "' . $jenis . '" tidak ada di master.'];
                continue;
            }

            $size = ($sizes->get($fitting->id) ?? collect())
                ->firstWhere('size', mb_strtoupper($ukuran));
            if (!$size) {
                $issues[] = ['line' => $line, 'message' => $jenis . ': ukuran "' . $ukuran . '" tidak ada di master.'];
                continue;
            }

            $symbol = ($symbols->get($fitting->id) ?? collect())
                ->first(fn ($s) => mb_strtoupper($s->symbol) === mb_strtoupper($simbol));
            if (!$symbol) {
                $issues[] = ['line' => $line, 'message' => $jenis . ': simbol "' . $simbol . '" tidak ada di master.'];
                continue;
            }

            try {
                $values = [
                    'min' => FittingMasterWriter::normalizeDecimal($min, 'min'),
                    'toleransi' => FittingMasterWriter::normalizeDecimal($toleransi, 'toleransi'),
                    'max' => FittingMasterWriter::normalizeDecimal($max, 'max'),
                ];
            } catch (ValidationException $e) {
                $issues[] = ['line' => $line, 'message' => $jenis . ' ' . $ukuran . ' ' . $simbol . ': ' . implode(' ', \Illuminate\Support\Arr::flatten($e->errors()))];
                continue;
            }

            if ($values['min'] !== null && $values['max'] !== null && (float) $values['min'] > (float) $values['max']) {
                $issues[] = ['line' => $line, 'message' => $jenis . ' ' . $ukuran . ' ' . $simbol . ': Min lebih besar dari Max.'];
                continue;
            }

            $existing = MasterFittingSpec::where('size_id', $size->id)
                ->where('symbol_id', $symbol->id)->first();

            $rows[] = [
                'line' => $line,
                'fitting_id' => $fitting->id,
                'size_id' => $size->id,
                'symbol_id' => $symbol->id,
                'label' => $fitting->name . ' > ' . $size->size . ' > ' . $symbol->symbol,
                'min' => $values['min'],
                'toleransi' => $values['toleransi'],
                'max' => $values['max'],
                'changed' => !$existing
                    || (string) $existing->min !== (string) $values['min']
                    || (string) $existing->toleransi !== (string) $values['toleransi']
                    || (string) $existing->max !== (string) $values['max'],
            ];
        }

        return ['rows' => $rows, 'issues' => $issues];
    }
}
```

- [ ] **Step 4: Tulis export template**

`app/Exports/Master/FittingSpecTemplateExport.php`:

```php
<?php

namespace App\Exports\Master;

use App\Models\Master\MasterFitting;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template import spesifikasi: seluruh kombinasi jenis × ukuran × simbol yang
 * ada di master, dengan min/toleransi/max KOSONG. QC tinggal mengetik angka.
 */
class FittingSpecTemplateExport implements FromArray, WithHeadings
{
    public static function formatHeadings(): array
    {
        return ['jenis', 'ukuran', 'simbol', 'min', 'toleransi', 'max'];
    }

    public static function formatRows(): array
    {
        $rows = [];
        $fittings = MasterFitting::with([
            'symbolsRelation' => fn ($q) => $q->where('status', 1)->orderBy('order'),
            'sizesRelation' => fn ($q) => $q->where('status', 1)->orderBy('size'),
        ])->where('status', 1)->orderBy('name')->get();

        foreach ($fittings as $fitting) {
            foreach ($fitting->sizesRelation as $size) {
                foreach ($fitting->symbolsRelation as $symbol) {
                    $rows[] = [$fitting->name, $size->size, $symbol->symbol, '', '', ''];
                }
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return self::formatHeadings();
    }

    public function array(): array
    {
        return self::formatRows();
    }
}
```

- [ ] **Step 5: Tambah empat method di `FittingController`**

Sisipkan sebelum `private function refuseWhenSpecFilled`:

```php
    function previewFittingSpecImport(Request $request, FittingSpecImportParser $parser)
    {
        $this->guard();
        $request->validate(['upload_file' => 'required|mimes:xlsx,xls,csv,txt']);

        $parsed = $parser->parse($request->file('upload_file')->getRealPath());
        $changed = collect($parsed['rows'])->where('changed', true)->count();

        return ResponseFormatter::success([
            'valid' => count($parsed['rows']),
            'changed' => $changed,
            'unchanged' => count($parsed['rows']) - $changed,
            'issues' => $parsed['issues'],
            'preview' => collect($parsed['rows'])->take(50)->values(),
        ], 'Pratinjau import siap. Belum ada data yang disimpan.');
    }

    function importFittingSpec(Request $request, FittingSpecImportParser $parser)
    {
        $this->guard();
        $request->validate(['upload_file' => 'required|mimes:xlsx,xls,csv,txt']);

        $parsed = $parser->parse($request->file('upload_file')->getRealPath());
        $writer = new FittingMasterWriter();
        $applied = 0;

        foreach ($parsed['rows'] as $row) {
            if (!$row['changed']) {
                continue;
            }

            $values = ['min' => $row['min'], 'toleransi' => $row['toleransi'], 'max' => $row['max']];
            $context = [
                'fitting_id' => $row['fitting_id'],
                'target_type' => 'spec',
                'label' => $row['label'],
                'action' => 'import',
            ];

            $spec = MasterFittingSpec::firstOrNew([
                'size_id' => $row['size_id'], 'symbol_id' => $row['symbol_id'],
            ]);

            $spec->exists
                ? $writer->update($spec, $values, $context)
                : $writer->create($spec, $values + ['size_id' => $row['size_id'], 'symbol_id' => $row['symbol_id']], $context);

            $applied++;
        }

        return ResponseFormatter::success([
            'applied' => $applied,
            'skipped' => count($parsed['rows']) - $applied,
            'issues' => $parsed['issues'],
        ], $applied . ' baris spesifikasi diperbarui');
    }

    function downloadFittingSpecTemplate()
    {
        return Excel::download(new FittingSpecTemplateExport, 'template_spesifikasi_fitting_' . date('YmdHis') . '.xlsx');
    }

    function downloadFittingSpecTemplateCsv()
    {
        $fileName = 'template_spesifikasi_fitting_' . date('YmdHis') . '.csv';

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, FittingSpecTemplateExport::formatHeadings());
            foreach (FittingSpecTemplateExport::formatRows() as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
```

Tambahkan import di bagian atas controller:

```php
use App\Exports\Master\FittingSpecTemplateExport;
use App\Services\FittingSpecImportParser;
use Maatwebsite\Excel\Facades\Excel;
```

- [ ] **Step 6: Tambah route import**

Di blok Master Fitting pada `routes/web.php`, sebelum komentar penutup:

```php
			Route::post('/previewFittingSpecImport', 'App\Http\Controllers\Master\FittingController@previewFittingSpecImport')->name('previewFittingSpecImport');
			Route::post('/importFittingSpec', 'App\Http\Controllers\Master\FittingController@importFittingSpec')->name('importFittingSpec');
			Route::get('/downloadFittingSpecTemplate', 'App\Http\Controllers\Master\FittingController@downloadFittingSpecTemplate')->name('downloadFittingSpecTemplate');
			Route::get('/downloadFittingSpecTemplateCsv', 'App\Http\Controllers\Master\FittingController@downloadFittingSpecTemplateCsv')->name('downloadFittingSpecTemplateCsv');
```

- [ ] **Step 7: Jalankan test**

Run: `php artisan test --filter=FittingSpecImportTest`
Expected: PASS (4 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Services/FittingSpecImportParser.php app/Exports/Master/FittingSpecTemplateExport.php app/Http/Controllers/Master/FittingController.php routes/web.php tests/Feature/FittingSpecImportTest.php
git commit -m "feat(fitting): import spesifikasi Excel/CSV dengan pratinjau dan template terisi"
```

---

### Task 7: Halaman master fitting (Blade + JS)

**Files:**
- Create: `resources/views/master/fitting/fitting-index.blade.php`
- Create: `public/lims/master/fitting/fitting.js`
- Test: `tests/Feature/FittingMasterPageTest.php`

**Interfaces:**
- Consumes: route Task 5 & 6.
- Produces: halaman `/master_fitting` berisi daftar jenis, panel Simbol, panel Ukuran, grid Spesifikasi, panel Riwayat, dan kotak import.

- [ ] **Step 1: Tulis test halaman yang gagal**

`tests/Feature/FittingMasterPageTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FittingMasterPageTest extends TestCase
{
    public function test_page_renders_with_its_panels()
    {
        $user = User::get()->first(function ($candidate) {
            return $candidate->canManageModule('view-master_fitting');
        });
        if (!$user) {
            $this->markTestSkipped('Butuh user yang boleh mengelola master (permission view-master_fitting atau role admin).');
        }

        $this->actingAs($user)
            ->get(route('master_fitting'))
            ->assertOk()
            ->assertSee('Master Fitting')
            ->assertSee('Simbol')
            ->assertSee('Ukuran')
            ->assertSee('Spesifikasi')
            ->assertSee('Riwayat')
            ->assertSee('lims/master/fitting/fitting.js', false);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FittingMasterPageTest`
Expected: FAIL — view `master.fitting.fitting-index` tidak ada.

- [ ] **Step 3: Tulis blade**

Ikuti kerangka `resources/views/master/laboratory/laboratory-index.blade.php` (extends layout `app`, `@section('content')`, `@push('scripts')`). Struktur minimal yang wajib ada:

```blade
@extends('layouts.app')

@section('content')
<div class="container-fluid mt--6">
    <div class="card">
        <div class="card-header">
            <h3 class="mb-0">Master Fitting</h3>
            <p class="text-muted mb-0">Kelola jenis fitting, simbol dimensi, ukuran, dan spesifikasinya.</p>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <input type="text" id="fitting_search" class="form-control form-control-sm mr-2" placeholder="Cari jenis fitting">
                        <button type="button" class="btn btn-sm btn-primary" id="btn_add_fitting">Tambah</button>
                    </div>
                    <div id="fitting_form" class="border rounded p-2 mb-2" style="display:none">
                        <input type="hidden" id="fitting_id">
                        <input type="text" class="form-control form-control-sm mb-1" id="fitting_code" placeholder="Kode (mis. TS-SOCKET)">
                        <input type="text" class="form-control form-control-sm mb-1" id="fitting_name" placeholder="Nama jenis (mis. TS SOCKET)">
                        <div class="form-row">
                            <div class="col"><input type="number" class="form-control form-control-sm" id="fitting_measurement_count" value="5" placeholder="Jumlah pengukuran"></div>
                            <div class="col">
                                <select class="form-control form-control-sm" id="fitting_status">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-success mt-2" id="btn_save_fitting">Simpan Jenis</button>
                        <button type="button" class="btn btn-sm btn-link mt-2" id="btn_cancel_fitting">Batal</button>
                    </div>
                    <div id="fitting_list" class="list-group"></div>
                </div>
                <div class="col-md-8">
                    <ul class="nav nav-pills mb-3" id="fitting_tabs">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab_symbols">Simbol</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_sizes">Ukuran</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_specs">Spesifikasi</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_import">Import</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_logs">Riwayat</a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab_symbols"><div id="fitting_symbols"></div></div>
                        <div class="tab-pane fade" id="tab_sizes"><div id="fitting_sizes"></div></div>
                        <div class="tab-pane fade" id="tab_specs"><div id="fitting_specs"></div></div>
                        <div class="tab-pane fade" id="tab_import">
                            <div class="mb-3">
                                <a href="{{ route('downloadFittingSpecTemplate') }}" class="btn btn-sm btn-outline-primary">Download Template (xlsx)</a>
                                <a href="{{ route('downloadFittingSpecTemplateCsv') }}" class="btn btn-sm btn-outline-primary">Download Template (csv)</a>
                            </div>
                            <input type="file" id="fitting_import_file" class="form-control-file mb-2" accept=".xlsx,.xls,.csv">
                            <button type="button" class="btn btn-sm btn-secondary" id="btn_preview_import">Pratinjau</button>
                            <button type="button" class="btn btn-sm btn-success" id="btn_apply_import" disabled>Simpan Import</button>
                            <div id="fitting_import_result" class="mt-3"></div>
                        </div>
                        <div class="tab-pane fade" id="tab_logs"><div id="fitting_logs"></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('lims/master/fitting/fitting.js') }}?v={{ filemtime(public_path('lims/master/fitting/fitting.js')) }}"></script>
@endpush
```

Sesuaikan nama layout/section dengan yang dipakai `laboratory-index.blade.php` kalau berbeda — jangan menebak, buka file itu dan tiru persis.

- [ ] **Step 4: Tulis JS**

`public/lims/master/fitting/fitting.js` — memakai helper global yang sudah ada di repo (`getCallbackNoSwal`, `postCallback`, `escapeHtml`, `toastr`), dengan perilaku:

```js
var fittingCurrent = null

$(document).ready(function () {
    loadFittingList()
})

function loadFittingList() {
    getCallbackNoSwal('getFittings', { search: $('#fitting_search').val() }, function (response) {
        var html = ''
        ;(response.data || []).forEach(function (fitting) {
            html += '<a href="#" class="list-group-item list-group-item-action fitting-item" data-id="' + fitting.id + '">' +
                '<b>' + escapeHtml(fitting.name) + '</b>' +
                '<small class="text-muted d-block">' + fitting.symbol_count + ' simbol · ' + fitting.size_count + ' ukuran' +
                (parseInt(fitting.status) === 1 ? '' : ' · nonaktif') + '</small></a>'
        })
        $('#fitting_list').html(html || '<div class="text-muted p-3">Belum ada jenis fitting.</div>')
    })
}

$('#fitting_search').on('input', function () { loadFittingList() })

$(document).on('click', '.fitting-item', function (event) {
    event.preventDefault()
    loadFittingDetail($(this).data('id'))
})

function loadFittingDetail(id) {
    getCallbackNoSwal('getFittingDetail', { id: id }, function (response) {
        fittingCurrent = response.data
        fillFittingForm(response.data)
        renderFittingSymbols(response.data)
        renderFittingSizes(response.data)
        renderFittingSpecs(response.data, response.specs || [])
        loadFittingLogs(id)
    })
}
```

Keempat fungsi render:

```js
function renderFittingSymbols(fitting) {
    var rows = ''
    ;(fitting.symbols_relation || []).forEach(function (symbol) {
        rows += '<tr>' +
            '<td><input class="form-control form-control-sm sym-symbol" value="' + escapeHtml(symbol.symbol) + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm sym-order" value="' + symbol.order + '"></td>' +
            '<td><input class="form-control form-control-sm sym-uom" value="' + escapeHtml(symbol.uom || '') + '"></td>' +
            '<td><select class="form-control form-control-sm sym-status">' +
                '<option value="1"' + (parseInt(symbol.status) === 1 ? ' selected' : '') + '>Aktif</option>' +
                '<option value="0"' + (parseInt(symbol.status) === 0 ? ' selected' : '') + '>Nonaktif</option>' +
            '</select></td>' +
            '<td class="text-right">' +
                '<button class="btn btn-sm btn-success btn-save-symbol" data-id="' + symbol.id + '">Simpan</button> ' +
                '<button class="btn btn-sm btn-outline-danger btn-delete" data-target="symbol" data-id="' + symbol.id + '">Hapus</button>' +
            '</td></tr>'
    })

    $('#fitting_symbols').html(
        '<table class="table table-sm align-items-center"><thead><tr>' +
        '<th>Simbol</th><th style="width:90px">Urutan</th><th style="width:110px">Satuan</th><th style="width:130px">Status</th><th></th>' +
        '</tr></thead><tbody>' + rows +
        '<tr class="bg-light">' +
        '<td><input class="form-control form-control-sm" id="new_symbol" placeholder="mis. D"></td>' +
        '<td><input type="number" class="form-control form-control-sm" id="new_symbol_order" value="' + ((fitting.symbols_relation || []).length + 1) + '"></td>' +
        '<td><input class="form-control form-control-sm" id="new_symbol_uom" value="mm"></td>' +
        '<td></td>' +
        '<td class="text-right"><button class="btn btn-sm btn-primary" id="btn_add_symbol">Tambah</button></td>' +
        '</tr></tbody></table>'
    )
}

function renderFittingSizes(fitting) {
    var rows = ''
    ;(fitting.sizes_relation || []).forEach(function (size) {
        rows += '<tr>' +
            '<td><input class="form-control form-control-sm size-value" value="' + escapeHtml(size.size) + '"></td>' +
            '<td><select class="form-control form-control-sm size-status">' +
                '<option value="1"' + (parseInt(size.status) === 1 ? ' selected' : '') + '>Aktif</option>' +
                '<option value="0"' + (parseInt(size.status) === 0 ? ' selected' : '') + '>Nonaktif</option>' +
            '</select></td>' +
            '<td class="text-right">' +
                '<button class="btn btn-sm btn-success btn-save-size" data-id="' + size.id + '">Simpan</button> ' +
                '<button class="btn btn-sm btn-outline-danger btn-delete" data-target="size" data-id="' + size.id + '">Hapus</button>' +
            '</td></tr>'
    })

    $('#fitting_sizes').html(
        '<table class="table table-sm"><thead><tr><th>Ukuran</th><th style="width:130px">Status</th><th></th></tr></thead><tbody>' +
        rows +
        '<tr class="bg-light"><td><input class="form-control form-control-sm" id="new_size" placeholder="mis. 8 X 6"></td>' +
        '<td></td><td class="text-right"><button class="btn btn-sm btn-primary" id="btn_add_size">Tambah</button></td></tr>' +
        '</tbody></table>'
    )
}

function renderFittingSpecs(fitting, specs) {
    var symbols = (fitting.symbols_relation || []).filter(function (s) { return parseInt(s.status) === 1 })
    if (!symbols.length) {
        return $('#fitting_specs').html('<div class="text-muted">Tambahkan simbol dulu.</div>')
    }

    var byKey = {}
    specs.forEach(function (spec) { byKey[spec.size_id + '-' + spec.symbol_id] = spec })

    var head = '<tr><th rowspan="2" style="vertical-align:bottom">Ukuran</th>'
    var sub = '<tr>'
    symbols.forEach(function (symbol) {
        head += '<th colspan="3" class="text-center">' + escapeHtml(symbol.symbol) +
            (symbol.uom ? ' <small class="text-muted">(' + escapeHtml(symbol.uom) + ')</small>' : '') + '</th>'
        sub += '<th class="text-center"><small>Min</small></th><th class="text-center"><small>Tol</small></th><th class="text-center"><small>Max</small></th>'
    })
    head += '<th rowspan="2"></th></tr>'
    sub += '</tr>'

    var body = ''
    ;(fitting.sizes_relation || []).forEach(function (size) {
        body += '<tr data-size-id="' + size.id + '"><td><b>' + escapeHtml(size.size) + '</b></td>'
        symbols.forEach(function (symbol) {
            var spec = byKey[size.id + '-' + symbol.id] || {}
            ;['min', 'toleransi', 'max'].forEach(function (field) {
                var value = spec[field] === null || spec[field] === undefined ? '' : spec[field]
                body += '<td><input class="form-control form-control-sm spec-input" ' +
                    'data-symbol-id="' + symbol.id + '" data-field="' + field + '" value="' + escapeHtml(String(value)) + '"></td>'
            })
        })
        body += '<td class="text-right"><button class="btn btn-sm btn-success btn-save-specs">Simpan</button></td></tr>'
    })

    $('#fitting_specs').html(
        '<div class="table-responsive"><table class="table table-sm table-bordered"><thead>' +
        head + sub + '</thead><tbody>' + (body || '<tr><td class="text-muted">Tambahkan ukuran dulu.</td></tr>') +
        '</tbody></table></div>'
    )
}

function loadFittingLogs(fittingId) {
    getCallbackNoSwal('getFittingLogs', { fitting_id: fittingId }, function (response) {
        var rows = ''
        ;(response.data || []).forEach(function (log) {
            rows += '<tr>' +
                '<td><small>' + escapeHtml(log.created_at) + '</small></td>' +
                '<td>' + escapeHtml(log.target_label) + '</td>' +
                '<td><span class="badge badge-light">' + escapeHtml(log.action) + '</span></td>' +
                '<td>' + escapeHtml(log.field || '-') + '</td>' +
                '<td><s class="text-muted">' + escapeHtml(log.old_value === null ? '—' : log.old_value) + '</s> → <b>' +
                    escapeHtml(log.new_value === null ? '—' : log.new_value) + '</b></td>' +
                '<td>' + escapeHtml(log.user_relation ? log.user_relation.name : '-') + '</td>' +
                '</tr>'
        })

        $('#fitting_logs').html(
            '<table class="table table-sm"><thead><tr><th>Waktu</th><th>Target</th><th>Aksi</th><th>Field</th><th>Sebelum → Sesudah</th><th>Oleh</th></tr></thead><tbody>' +
            (rows || '<tr><td colspan="6" class="text-muted">Belum ada perubahan.</td></tr>') + '</tbody></table>'
        )
    })
}
```

Penangan tombolnya:

```js
$('#btn_add_fitting').on('click', function () {
    $('#fitting_id').val('')
    $('#fitting_code').val('')
    $('#fitting_name').val('')
    $('#fitting_measurement_count').val(5)
    $('#fitting_status').val(1)
    $('#fitting_form').show()
})

$('#btn_cancel_fitting').on('click', function () {
    $('#fitting_form').hide()
})

$('#btn_save_fitting').on('click', function () {
    postCallback('saveFitting', {
        id: $('#fitting_id').val() || null,
        code: $('#fitting_code').val(),
        name: $('#fitting_name').val(),
        measurement_count: $('#fitting_measurement_count').val(),
        status: $('#fitting_status').val()
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        $('#fitting_form').hide()
        loadFittingList()
        loadFittingDetail(response.data.id)
    })
})

// klik jenis juga mengisi form supaya bisa diubah
function fillFittingForm(fitting) {
    $('#fitting_id').val(fitting.id)
    $('#fitting_code').val(fitting.code)
    $('#fitting_name').val(fitting.name)
    $('#fitting_measurement_count').val(fitting.measurement_count)
    $('#fitting_status').val(fitting.status)
    $('#fitting_form').show()
}

$(document).on('click', '#btn_add_symbol, .btn-save-symbol', function () {
    var isNew = this.id === 'btn_add_symbol'
    var row = $(this).closest('tr')
    postCallback('saveFittingSymbol', {
        id: isNew ? null : $(this).data('id'),
        fitting_id: fittingCurrent.id,
        symbol: isNew ? $('#new_symbol').val() : row.find('.sym-symbol').val(),
        order: isNew ? $('#new_symbol_order').val() : row.find('.sym-order').val(),
        uom: isNew ? $('#new_symbol_uom').val() : row.find('.sym-uom').val(),
        status: isNew ? 1 : row.find('.sym-status').val()
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})

$(document).on('click', '#btn_add_size, .btn-save-size', function () {
    var isNew = this.id === 'btn_add_size'
    var row = $(this).closest('tr')
    postCallback('saveFittingSize', {
        id: isNew ? null : $(this).data('id'),
        fitting_id: fittingCurrent.id,
        size: isNew ? $('#new_size').val() : row.find('.size-value').val(),
        status: isNew ? 1 : row.find('.size-status').val()
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})

$(document).on('click', '.btn-save-specs', function () {
    var row = $(this).closest('tr')
    var bySymbol = {}
    row.find('.spec-input').each(function () {
        var symbolId = $(this).data('symbol-id')
        bySymbol[symbolId] = bySymbol[symbolId] || { symbol_id: symbolId }
        bySymbol[symbolId][$(this).data('field')] = $(this).val()
    })

    postCallback('saveFittingSpecs', {
        size_id: row.data('size-id'),
        specs: Object.keys(bySymbol).map(function (key) { return bySymbol[key] })
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
    })
})

$(document).on('click', '.btn-delete', function () {
    if (!confirm('Hapus data ini?')) return
    postCallback('deleteFittingRecord', {
        target_type: $(this).data('target'),
        id: $(this).data('id')
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})
```

Dan dua tombol import:

```js
$('#btn_preview_import').on('click', function () {
    var file = $('#fitting_import_file')[0].files[0]
    if (!file) return toastr['warning']('Pilih file dulu.')

    var data = new FormData()
    data.append('upload_file', file)
    $.ajax({
        url: 'previewFittingSpecImport', type: 'POST', data: data,
        processData: false, contentType: false,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function (response) {
            var d = response.data
            var html = '<div class="alert alert-info">' + d.changed + ' baris akan diubah, ' +
                d.unchanged + ' sama persis, ' + d.issues.length + ' bermasalah.</div>'
            if (d.issues.length) {
                html += '<ul class="text-danger">'
                d.issues.forEach(function (issue) {
                    html += '<li>Baris ' + issue.line + ': ' + escapeHtml(issue.message) + '</li>'
                })
                html += '</ul>'
            }
            $('#fitting_import_result').html(html)
            $('#btn_apply_import').prop('disabled', d.changed === 0)
        }
    })
})
```

Tombol `#btn_apply_import` memakai pola yang sama ke route `importFittingSpec`, lalu memanggil `loadFittingDetail(fittingCurrent.id)` dan `loadFittingList()`.

- [ ] **Step 5: Jalankan test & periksa halaman di browser**

Run: `php artisan test --filter=FittingMasterPageTest`
Expected: PASS.

Lalu buka `/master_fitting` di aplikasi lokal, pilih satu jenis, dan pastikan keempat panel terisi serta pratinjau import melaporkan jumlah.

- [ ] **Step 6: Commit**

```bash
git add resources/views/master/fitting public/lims/master/fitting tests/Feature/FittingMasterPageTest.php
git commit -m "feat(fitting): halaman master fitting beserta panel spesifikasi, import, dan riwayat"
```

---

### Task 8: Jalankan seeder & serahkan ke QC

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php` (daftarkan `FittingMasterSeeder` sebagai seeder yang dipanggil manual, bukan otomatis)

- [ ] **Step 1: Pastikan seluruh suite hijau**

Run: `php artisan test`
Expected: tidak ada kegagalan baru dibanding sebelum Tahap 1.

- [ ] **Step 2: Jalankan seeder di lokal dan periksa jumlahnya**

Run: `php artisan db:seed --class=FittingMasterSeeder`
Expected: tercetak "85 jenis diproses"; `SELECT COUNT(*) FROM master_fitting_specs` ≈ 1.700.

- [ ] **Step 3: Unduh template dan periksa isinya**

Buka `/downloadFittingSpecTemplateCsv`, pastikan jumlah barisnya sama dengan jumlah baris spec dan kolom min/toleransi/max kosong.

- [ ] **Step 4: Commit**

```bash
git add database/seeders/DatabaseSeeder.php
git commit -m "chore(fitting): daftarkan seeder master fitting"
```

- [ ] **Step 5: Deploy (setelah disetujui user)**

```bash
# lokal
git push origin main
# di server .9
cd /var/www/html/lims && sudo git pull origin main
sudo docker exec lims-php php artisan migrate --force
sudo docker exec lims-php php artisan db:seed --class=FittingMasterSeeder --force
sudo docker exec lims-php php artisan config:clear
sudo docker exec lims-php php artisan route:clear
sudo docker exec lims-php php artisan view:clear
sudo docker restart lims-php
```

Catat keluaran seeder untuk dilaporkan ke QC, lalu kirimkan template CSV/XLSX hasil unduhan supaya QC bisa mulai mengisi angka spesifikasi.

---

## Catatan untuk Tahap 2 (di luar rencana ini)

Transaksi (opsi ke-4 dropdown Tipe Inspeksi, snapshot spec per entry, lock/approval mengikuti shift Goods, tiga report) dirancang di bagian 6-7 spec. Jangan mulai sebelum sebagian spesifikasi terisi, karena dropdown ukuran di form entry hanya memuat ukuran yang spec-nya lengkap.
