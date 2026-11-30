# Inspeksi Bell End / TS End (BE/TS) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambah kemampuan inspeksi Bell End / TS End di transaksi Inspection Goods: spec otomatis dari master, popup input baru, lock/approval ikut shift existing, report PDF per shift + rekap bulanan Excel.

**Architecture:** Entry BE/TS disimpan di tabel baru `inspection_goods_bets` (sibling `inspection_goods_sub_details`, kolom generik p1/p2/p3 dipetakan per type), spec di-snapshot dari 18 kolom baru `master_product`. Semua endpoint baru ditaruh di `GoodsController` existing mengikuti pola helper privatnya. Form pipa existing tidak berubah perilaku sedikit pun.

**Tech Stack:** Laravel 8.75, Blade + jQuery + select2 + DataTables (TANPA framework FE), mPDF, Maatwebsite Excel (NativeReportExport), MySQL.

**Spec:** `docs/superpowers/specs/2026-11-30-bets-inspection-design.md` — baca dulu.

## Global Constraints

- Migrasi **additive murni** (tambah kolom/tabel; tanpa drop/rename) — DB produksi `.136` tidak boleh kehilangan data.
- Konvensi repo: model `protected $guarded = []`; relasi suffix `Relation`; response pakai `App\Helper\ResponseFormatter`; blok try-catch existing dibiarkan terkomentari; kode transaksi digenerate via `nextSequentialCode` DI DALAM `DB::transaction` + `lockForUpdate`.
- Semua string yang dirender ke HTML dari JS wajib lewat `escapeHtml(...)` (fungsi global di helper.js).
- JANGAN mengubah perilaku form/endpoint/report pipa existing. Validasi pipa tetap persis.
- Nama tipe: konstanta `type` = 1 (Bell End), 2 (TS End). Pemetaan label p1/p2/p3: BE → D / EXP / E; TS → d.1 / d.2 / L.
- 15 kolom nilai ukur (urutan kanonik): `p1_r1_1, p1_r1_2, p1_r1_3, p1_r2_1, p1_r2_2, p1_r2_3, p2_r1_1, p2_r1_2, p2_r1_3, p2_r2_1, p2_r2_2, p2_r2_3, p3_1, p3_2, p3_3`.
- 18 kolom spec master (urutan kanonik): `min_be_d, toleransi_be_d, max_be_d, min_be_exp, toleransi_be_exp, max_be_exp, min_be_e, toleransi_be_e, max_be_e, min_ts_d1, toleransi_ts_d1, max_ts_d1, min_ts_d2, toleransi_ts_d2, max_ts_d2, min_ts_l, toleransi_ts_l, max_ts_l` — bertipe string nullable (konsisten `min_od` dkk; `updateProduct` existing menulis `''`).
- Test: `php artisan test` (pola `tests/Feature/InspectionGoodsWorkflowTest.php`: `DatabaseTransactions`, `markTestSkipped` bila fixture master/approval tidak ada). Jalankan dari root repo, DB lokal MySQL (lihat memory `lims-local-run-setup`).
- Commit sering, pesan bahasa Indonesia gaya repo: `feat(goods): ...`, `feat(master): ...`.
- Deploy ke server HANYA setelah user menyatakan oke di lokal.

---

### Task 1: Kolom spec BE/TS di master_product + seeder data PERUMUSAN

**Files:**
- Create: `database/migrations/2026_11_30_000001_add_bets_spec_columns_to_master_product.php`
- Create: `database/seeders/BetsSpecSeeder.php`
- (Sudah ada, jangan dibuat ulang): `database/seeders/data/bets_spec.json` — 235 baris hasil ekstraksi sheet PERUMUSAN, bentuk per baris: `{"jenis":"S-6,3","diameter":63.0,"label":"S-6,3 Ø 63 mm","be_d":{"min":63.0,"toleransi":0.3,"max":63.3},"be_exp":{...},"be_e":{...},"ts_d1":{...},"ts_d2":{...},"ts_l":{...}}` — tiap grup bisa `null`.
- Test: `tests/Feature/BetsSpecSeederTest.php`

**Interfaces:**
- Produces: 18 kolom string nullable di `master_product` (daftar kanonik di Global Constraints); seeder idempoten `php artisan db:seed --class=BetsSpecSeeder` yang mencetak ringkasan matched/unmatched.

- [ ] **Step 1: Tulis failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterProduct;
use Database\Seeders\BetsSpecSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Seeder spec BE/TS: match baris PERUMUSAN ke master_product via seri+ukuran
 * (seri case-insensitive, ukuran diambil angka pertamanya).
 */
class BetsSpecSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_fills_matching_products_and_skips_others()
    {
        $match = MasterProduct::create([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-MATCH', 'user_id' => 1,
        ]);
        $noMatch = MasterProduct::create([
            'seri' => 'SERI-TIDAK-ADA', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-NOMATCH', 'user_id' => 1,
        ]);

        (new BetsSpecSeeder)->run();

        $match->refresh();
        $noMatch->refresh();
        // dari bets_spec.json baris S-6,3 Ø63: be_d 63..63.3, ts_l 63..73
        $this->assertSame('63', (string) (float) $match->min_be_d);
        $this->assertSame('63.3', (string) (float) $match->max_be_d);
        $this->assertSame('73', (string) (float) $match->max_ts_l);
        $this->assertNull($noMatch->min_be_d);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=BetsSpecSeederTest`
Expected: FAIL (kolom `min_be_d` belum ada / seeder belum ada).

- [ ] **Step 3: Tulis migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBetsSpecColumnsToMasterProduct extends Migration
{
    private $columns = [
        'min_be_d', 'toleransi_be_d', 'max_be_d',
        'min_be_exp', 'toleransi_be_exp', 'max_be_exp',
        'min_be_e', 'toleransi_be_e', 'max_be_e',
        'min_ts_d1', 'toleransi_ts_d1', 'max_ts_d1',
        'min_ts_d2', 'toleransi_ts_d2', 'max_ts_d2',
        'min_ts_l', 'toleransi_ts_l', 'max_ts_l',
    ];

    public function up()
    {
        Schema::table('master_product', function (Blueprint $table) {
            foreach ($this->columns as $col) {
                $table->string($col)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('master_product', function (Blueprint $table) {
            $table->dropColumn($this->columns);
        });
    }
}
```

- [ ] **Step 4: Tulis seeder**

```php
<?php

namespace Database\Seeders;

use App\Models\Master\MasterProduct;
use Illuminate\Database\Seeder;

/**
 * Isi spec Bell End / TS End dari sheet PERUMUSAN QC (bets_spec.json).
 * Match: seri (uppercase, trim) == jenis, dan angka pertama di ukuran ==
 * diameter. Baris tanpa pasangan di master DIBIARKAN (dilaporkan, tidak
 * membuat produk baru). Idempoten: update menimpa nilai lama.
 */
class BetsSpecSeeder extends Seeder
{
    public function run()
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/bets_spec.json')), true);

        $products = MasterProduct::all();
        $matched = 0;
        $unmatchedJenis = [];

        foreach ($rows as $row) {
            $targets = $products->filter(function ($p) use ($row) {
                if (strtoupper(trim((string) $p->seri)) !== strtoupper(trim($row['jenis']))) {
                    return false;
                }
                if (!preg_match('/[\d.,]+/', (string) $p->ukuran, $m)) {
                    return false;
                }

                return (float) str_replace(',', '.', $m[0]) === (float) $row['diameter'];
            });

            if ($targets->isEmpty()) {
                $unmatchedJenis[$row['jenis']][] = $row['diameter'];
                continue;
            }

            $update = [];
            foreach (['be_d', 'be_exp', 'be_e', 'ts_d1', 'ts_d2', 'ts_l'] as $param) {
                $spec = $row[$param];
                $update['min_' . $param] = $spec['min'] ?? null;
                $update['toleransi_' . $param] = $spec['toleransi'] ?? null;
                $update['max_' . $param] = $spec['max'] ?? null;
            }

            foreach ($targets as $product) {
                $product->update($update);
                $matched++;
            }
        }

        $this->command?->info("BE/TS spec: {$matched} baris master_product terisi.");
        foreach ($unmatchedJenis as $jenis => $diameters) {
            $this->command?->warn("Tidak ketemu di master: {$jenis} Ø " . implode(', ', $diameters));
        }
    }
}
```

- [ ] **Step 5: Migrate + jalankan test**

Run: `php artisan migrate && php artisan test --filter=BetsSpecSeederTest`
Expected: PASS.

- [ ] **Step 6: Jalankan seeder di DB lokal & catat hasil**

Run: `php artisan db:seed --class=BetsSpecSeeder`
Expected: ringkasan matched + daftar jenis yang tidak ketemu (mis. `KELAS-A`, `AW`, `D`, `C`, `VP`, `VU`, `TYPE-*` kemungkinan tidak ada sebagai `seri`). **Simpan output ini** — dilaporkan ke user/QC, JANGAN membuat baris master baru.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_11_30_000001_add_bets_spec_columns_to_master_product.php database/seeders/BetsSpecSeeder.php database/seeders/data/bets_spec.json tests/Feature/BetsSpecSeederTest.php
git commit -m "feat(master): kolom spec Bell End / TS End + seeder dari PERUMUSAN QC"
```

---

### Task 2: Import, format, dan form edit master product mengenal kolom BE/TS

**Files:**
- Modify: `app/Imports/Master/UploadMasterProduct.php` (array log `:53` dan `new MasterProduct([...])` `:78` — dua tempat)
- Modify: `app/Exports/MasterProductFormatExport.php:12-36` (headings) dan baris contoh `array()`
- Modify: `app/Http/Controllers/Master/MasterProductController.php` — `downloadFormatCsvMasterProduct` (headers+rows) dan `updateProduct` (`$post` + `$post_log`)
- Modify: `resources/views/master/master_product/modal/edit-master_product.blade.php` — fieldset baru
- Modify: `public/lims/master/master_product.js` — isi & kirim field baru
- Test: `tests/Feature/MasterProductBetsColumnsTest.php`

**Interfaces:**
- Consumes: 18 kolom dari Task 1.
- Produces: upload xlsx/csv dan form edit bisa mengisi 18 kolom; id input edit modal berpola `detail_<kolom>` (mis. `#detail_min_be_d`), request field `updateProduct` berpola `detail_<kolom>`.

- [ ] **Step 1: Tulis failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterProductBetsColumnsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_update_product_accepts_bets_spec_fields()
    {
        $user = User::first();
        if (!$user) {
            $this->markTestSkipped('Butuh minimal satu user.');
        }
        $this->actingAs($user);

        $product = MasterProduct::create([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-EDIT', 'user_id' => $user->id,
        ]);

        $this->postJson(route('updateProduct'), [
            'id' => $product->id,
            'detail_min_be_d' => '63', 'detail_toleransi_be_d' => '0.3', 'detail_max_be_d' => '63.3',
            'detail_min_ts_l' => '63', 'detail_toleransi_ts_l' => '10', 'detail_max_ts_l' => '73',
        ])->assertOk();

        $product->refresh();
        $this->assertSame('63.3', $product->max_be_d);
        $this->assertSame('73', $product->max_ts_l);
    }
}
```

Catatan: cek dulu nama route update di `routes/web.php` (`grep -n updateProduct routes/web.php`); kalau route tidak bernama, pakai path literalnya.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MasterProductBetsColumnsTest`
Expected: FAIL (kolom tidak tersimpan — whitelist `updateProduct` belum mengenalnya).

- [ ] **Step 3: Implementasi**

Definisikan sekali di atas tiap file (atau inline) daftar kolom:

```php
$betsColumns = [
    'min_be_d', 'toleransi_be_d', 'max_be_d',
    'min_be_exp', 'toleransi_be_exp', 'max_be_exp',
    'min_be_e', 'toleransi_be_e', 'max_be_e',
    'min_ts_d1', 'toleransi_ts_d1', 'max_ts_d1',
    'min_ts_d2', 'toleransi_ts_d2', 'max_ts_d2',
    'min_ts_l', 'toleransi_ts_l', 'max_ts_l',
];
```

1. `UploadMasterProduct::model()` — setelah `$max_wt = ...` tambahkan pembacaan tiap kolom: `$extra = []; foreach ($betsColumns as $col) { $extra[$col] = ($row[$col] ?? '') === '' ? null : $row[$col]; }` lalu merge `$extra` ke array `LogMasterProduct::insert` **dan** ke `new MasterProduct([...])`.
2. `MasterProductFormatExport::headings()` — append 18 nama kolom; `array()` — append 18 nilai contoh (`'63','0.3','63.3',...` untuk baris 1, string kosong untuk baris 2).
3. `MasterProductController::downloadFormatCsvMasterProduct()` — headers & kedua rows ditambah kolom yang sama.
4. `MasterProductController::updateProduct()` — tambah ke `$post` dan `$post_log`: `foreach ($betsColumns as $col) { $post[$col] = $request->input('detail_' . $col); }` (nullable, JANGAN pakai `?: ''` supaya kosong = null).
5. `edit-master_product.blade.php` — tambahkan sebelum penutup form satu fieldset (pola fieldset existing di file itu):

```html
<fieldset class="scheduler-border">
    <legend class="scheduler-border">Bell End / TS End Specification</legend>
    <div class="row">
        @foreach ([
            'be_d' => 'Bell End — Diameter (D)', 'be_exp' => 'Bell End — Exspansi (EXP)', 'be_e' => 'Bell End — Panjang (E)',
            'ts_d1' => 'TS End — Diameter Depan (d.1)', 'ts_d2' => 'TS End — Diameter Belakang (d.2)', 'ts_l' => 'TS End — Panjang (L)',
        ] as $param => $label)
            <div class="col-12 mt-2"><b style="font-size:11px">{{ $label }}</b></div>
            <div class="col-4"><input type="number" step="any" class="form-control" placeholder="Min" id="detail_min_{{ $param }}"></div>
            <div class="col-4"><input type="number" step="any" class="form-control" placeholder="Toleransi" id="detail_toleransi_{{ $param }}"></div>
            <div class="col-4"><input type="number" step="any" class="form-control" placeholder="Max" id="detail_max_{{ $param }}"></div>
        @endforeach
    </div>
</fieldset>
```

6. `master_product.js` — cari handler yang mengisi `#detail_min_od` (dari response `getDetailProductLog`) dan payload POST `updateProduct` yang mengirim `detail_min_od`; di kedua tempat tambahkan loop:

```javascript
var betsColumns = ['min_be_d','toleransi_be_d','max_be_d','min_be_exp','toleransi_be_exp','max_be_exp','min_be_e','toleransi_be_e','max_be_e','min_ts_d1','toleransi_ts_d1','max_ts_d1','min_ts_d2','toleransi_ts_d2','max_ts_d2','min_ts_l','toleransi_ts_l','max_ts_l']
// saat mengisi modal:
betsColumns.forEach(function (col) { $('#detail_' + col).val(response.detail[col]) })
// saat menyusun payload update:
betsColumns.forEach(function (col) { data['detail_' + col] = $('#detail_' + col).val() })
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=MasterProductBetsColumnsTest`
Expected: PASS. Juga jalankan `php artisan test --filter=BetsSpecSeederTest` (regresi Task 1).

- [ ] **Step 5: Commit**

```bash
git add -A app/Imports app/Exports/MasterProductFormatExport.php app/Http/Controllers/Master/MasterProductController.php resources/views/master/master_product public/lims/master/master_product.js tests/Feature/MasterProductBetsColumnsTest.php
git commit -m "feat(master): import/format/form edit master product dukung spec BE/TS"
```

---

### Task 3: Tabel + model entry BE/TS dan log-nya, helper BetsSpec

**Files:**
- Create: `database/migrations/2026_11_30_000002_create_inspection_goods_bets_table.php`
- Create: `database/migrations/2026_11_30_000003_create_inspection_goods_bets_logs_table.php`
- Create: `app/Models/Transaction/Inspection/InspectionGoodsBets.php`
- Create: `app/Models/Transaction/Inspection/InspectionGoodsBetsLog.php`
- Create: `app/Helper/BetsSpec.php`
- Test: `tests/Unit/BetsSpecTest.php`

**Interfaces:**
- Produces:
  - Model `InspectionGoodsBets` (tabel `inspection_goods_bets`): kolom `inspection_header`, `inspection_detail`, `inspection_sub_detail`, `shift`, `type`, `product_id`, `machine_id`, `inspector`, `user_id`, `length_of_pipe`, `remark`, `status`, snapshot `p1_min, p1_max, p2_min, p2_max, p3_min, p3_max`, 15 kolom nilai (daftar kanonik), timestamps. Relasi: `productRelation`, `machineRelation`, `inspectorRelation`, `userRelation`, `detailRelation`, `headerRelation`.
  - Model `InspectionGoodsBetsLog` (tabel `inspection_goods_bets_logs`): mirror + `creator`; relasi `creatorRelation`.
  - `App\Helper\BetsSpec`: `const TYPE_BE = 1; const TYPE_TS = 2;` `paramLabels(int $type): array`, `columnsFor(int $type): array`, `specFor($product, int $type): ?array`, `isOutOfSpec($min, $max, $value): bool`, `const MEASUREMENT_FIELDS` (array 15 nama kolom nilai).

- [ ] **Step 1: Tulis failing unit test**

```php
<?php

namespace Tests\Unit;

use App\Helper\BetsSpec;
use PHPUnit\Framework\TestCase;

class BetsSpecTest extends TestCase
{
    public function test_spec_for_reads_be_columns_and_null_when_empty()
    {
        $product = (object) [
            'min_be_d' => '63', 'max_be_d' => '63.3',
            'min_be_exp' => '77', 'max_be_exp' => '77.3',
            'min_be_e' => '115', 'max_be_e' => '120',
            'min_ts_d1' => null, 'max_ts_d1' => null,
            'min_ts_d2' => null, 'max_ts_d2' => null,
            'min_ts_l' => null, 'max_ts_l' => null,
        ];

        $be = BetsSpec::specFor($product, BetsSpec::TYPE_BE);
        $this->assertSame(63.0, $be['p1']['min']);
        $this->assertSame(120.0, $be['p3']['max']);

        $this->assertNull(BetsSpec::specFor($product, BetsSpec::TYPE_TS));
    }

    public function test_is_out_of_spec()
    {
        $this->assertTrue(BetsSpec::isOutOfSpec(63, 63.3, 64.5));
        $this->assertFalse(BetsSpec::isOutOfSpec(63, 63.3, 63.1));
        $this->assertFalse(BetsSpec::isOutOfSpec(null, null, 64.5)); // tak bisa dinilai = tidak merah
        $this->assertFalse(BetsSpec::isOutOfSpec(63, 63.3, null));
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=BetsSpecTest`
Expected: FAIL (class not found).

- [ ] **Step 3: Tulis migrations, models, helper**

Migration `inspection_goods_bets` (yang `..._logs` identik + `creator` integer nullable, tanpa unique):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInspectionGoodsBetsTable extends Migration
{
    public function up()
    {
        Schema::create('inspection_goods_bets', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_header');
            $table->string('inspection_detail');
            $table->string('inspection_sub_detail');
            $table->integer('shift');
            $table->tinyInteger('type'); // 1 = Bell End, 2 = TS End
            $table->integer('product_id');
            $table->integer('machine_id');
            $table->integer('inspector')->nullable();
            $table->integer('user_id');
            $table->float('length_of_pipe')->nullable();
            $table->text('remark')->nullable();
            $table->integer('status')->default(0);
            // snapshot spec saat input — kebal perubahan master
            foreach (['p1_min', 'p1_max', 'p2_min', 'p2_max', 'p3_min', 'p3_max'] as $col) {
                $table->string($col)->nullable();
            }
            foreach ([
                'p1_r1_1', 'p1_r1_2', 'p1_r1_3', 'p1_r2_1', 'p1_r2_2', 'p1_r2_3',
                'p2_r1_1', 'p2_r1_2', 'p2_r1_3', 'p2_r2_1', 'p2_r2_2', 'p2_r2_3',
                'p3_1', 'p3_2', 'p3_3',
            ] as $col) {
                $table->float($col)->nullable();
            }
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('inspection_goods_bets');
    }
}
```

Model (pola `InspectionGoodsSubDetail`):

```php
<?php

namespace App\Models\Transaction\Inspection;

use App\Models\Master\Machine;
use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InspectionGoodsBets extends Model
{
    protected $table = 'inspection_goods_bets';
    protected $guarded = [];

    public function productRelation() { return $this->hasOne(MasterProduct::class, 'id', 'product_id'); }
    public function machineRelation() { return $this->hasOne(Machine::class, 'id', 'machine_id'); }
    public function inspectorRelation() { return $this->hasOne(User::class, 'id', 'inspector'); }
    public function userRelation() { return $this->hasOne(User::class, 'id', 'user_id'); }
    public function detailRelation() { return $this->hasOne(InspectionGoodsDetail::class, 'detail_inspection_code', 'inspection_detail'); }
    public function headerRelation() { return $this->hasOne(\App\Models\Transaction\Insspection\InspectionGood::class, 'inspection_code', 'inspection_header'); }
}
```

`InspectionGoodsBetsLog` sama (tabel `inspection_goods_bets_logs`) + `public function creatorRelation() { return $this->hasOne(User::class, 'id', 'creator'); }`.

Helper:

```php
<?php

namespace App\Helper;

/**
 * Spec Bell End / TS End dari master_product. Kolom entry memakai nama generik
 * p1/p2/p3; pemetaan label & kolom master per type ada DI SINI SAJA supaya
 * blade/JS/report tidak saling beda.
 */
class BetsSpec
{
    const TYPE_BE = 1;
    const TYPE_TS = 2;

    const MEASUREMENT_FIELDS = [
        'p1_r1_1', 'p1_r1_2', 'p1_r1_3', 'p1_r2_1', 'p1_r2_2', 'p1_r2_3',
        'p2_r1_1', 'p2_r1_2', 'p2_r1_3', 'p2_r2_1', 'p2_r2_2', 'p2_r2_3',
        'p3_1', 'p3_2', 'p3_3',
    ];

    public static function paramLabels(int $type): array
    {
        return $type === self::TYPE_BE
            ? ['p1' => 'Diameter (D)', 'p2' => 'Exspansi (EXP)', 'p3' => 'Panjang (E)']
            : ['p1' => 'Diameter Depan (d.1)', 'p2' => 'Diameter Belakang (d.2)', 'p3' => 'Panjang (L)'];
    }

    public static function typeLabel(int $type): string
    {
        return $type === self::TYPE_BE ? 'BELL END' : 'TS END';
    }

    public static function columnsFor(int $type): array
    {
        return $type === self::TYPE_BE
            ? ['p1' => 'be_d', 'p2' => 'be_exp', 'p3' => 'be_e']
            : ['p1' => 'ts_d1', 'p2' => 'ts_d2', 'p3' => 'ts_l'];
    }

    /**
     * ['p1' => ['min' => float|null, 'max' => float|null], ...] — null total
     * bila produk tidak punya satu pun spec untuk type ini.
     */
    public static function specFor($product, int $type): ?array
    {
        $spec = [];
        $hasAny = false;
        foreach (self::columnsFor($type) as $key => $column) {
            $min = self::toFloat($product->{'min_' . $column} ?? null);
            $max = self::toFloat($product->{'max_' . $column} ?? null);
            if ($min !== null && $max !== null) {
                $hasAny = true;
                $spec[$key] = ['min' => min($min, $max), 'max' => max($min, $max)];
            } else {
                $spec[$key] = ['min' => null, 'max' => null];
            }
        }

        return $hasAny ? $spec : null;
    }

    public static function isOutOfSpec($min, $max, $value): bool
    {
        $min = self::toFloat($min);
        $max = self::toFloat($max);
        $value = self::toFloat($value);
        if ($min === null || $max === null || $value === null) {
            return false;
        }

        return $value < $min || $value > $max;
    }

    private static function toFloat($raw): ?float
    {
        $raw = str_replace(',', '.', trim((string) $raw));

        return ($raw === '' || !is_numeric($raw)) ? null : (float) $raw;
    }
}
```

- [ ] **Step 4: Migrate + test**

Run: `php artisan migrate && php artisan test --filter=BetsSpecTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_11_30_000002_create_inspection_goods_bets_table.php database/migrations/2026_11_30_000003_create_inspection_goods_bets_logs_table.php app/Models/Transaction/Inspection/InspectionGoodsBets.php app/Models/Transaction/Inspection/InspectionGoodsBetsLog.php app/Helper/BetsSpec.php tests/Unit/BetsSpecTest.php
git commit -m "feat(goods): tabel + model + helper spec entry Bell End / TS End"
```

---

### Task 4: Endpoint tambah entry BE/TS + integrasi lock/reject

**Files:**
- Create: `app/Http/Requests/Transaction/Inspection/Goods/StoreBetsRequest.php`
- Modify: `app/Http/Controllers/Transaction/Inspection/GoodsController.php` — method baru `addInspectionGoodsBets`; ubah `lockInspectionGoods` (cek jumlah progress `:402` dan blok `DB::transaction` `:449`)
- Modify: `app/Http/Controllers/Setting/ApprovalController.php:308-309` — reset status bets saat reject
- Modify: `routes/web.php` — setelah blok route goods `:157`
- Test: `tests/Feature/InspectionGoodsBetsTest.php`

**Interfaces:**
- Consumes: `InspectionGoodsBets`, `InspectionGoodsBetsLog`, `BetsSpec` (Task 3); helper privat `nextSequentialCode`, `rejectIfShiftLocked`, `canViewShift` existing.
- Produces: `POST route('addInspectionGoodsBets')` dengan field: `detail_inspection_code_id, bets_type, product, machine_id, inspector, length_of_pipe, bets_remark` + 15 field nilai (nama kanonik). Kode entry prefix `BETS`. Lock shift memperhitungkan & mengunci entry bets; reject membuka kembali.

- [ ] **Step 1: Tulis failing test**

```php
<?php

namespace Tests\Feature;

use App\Helper\BetsSpec;
use App\Models\Master\Machine;
use App\Models\Master\MasterProduct;
use App\Models\Setting\Approval\ApprovalDetail;
use App\Models\Setting\Approval\ApprovalHeader;
use App\Models\Transaction\Inspection\InspectionGoodsBets;
use App\Models\Transaction\Inspection\InspectionGoodsDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Entry Bell End / TS End: tambah dengan snapshot spec, lock shift hanya-bets,
 * tolak produk tanpa spec, tolak mutasi pasca-lock, reject membuka kembali.
 */
class InspectionGoodsBetsTest extends TestCase
{
    use DatabaseTransactions;

    private function fixtures()
    {
        $approvalHeader = ApprovalHeader::where('inspection_type', 3)->where('shift', 1)->first();
        $machine = Machine::where('status', 1)->first();
        if (!$approvalHeader || !$machine) {
            $this->markTestSkipped('Butuh approval setting type 3 shift 1 dan mesin aktif.');
        }
        $approver = ApprovalDetail::where('approval_code', $approvalHeader->approval_code)->orderBy('step')->first();
        $creator = $approver ? User::find($approver->user_id) : null;
        if (!$creator) {
            $this->markTestSkipped('Butuh approver terkonfigurasi.');
        }
        $creator->kode_kantor = $approvalHeader->location;
        $creator->save();

        return [$approvalHeader, $machine, $creator];
    }

    public function test_bets_entry_lifecycle()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);

        $productWithSpec = MasterProduct::create([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-SPEC',
            'user_id' => $creator->id,
            'min_be_d' => '63', 'max_be_d' => '63.3', 'min_be_exp' => '77', 'max_be_exp' => '77.3',
            'min_be_e' => '115', 'max_be_e' => '120',
        ]);
        $productNoSpec = MasterProduct::create([
            'seri' => 'X', 'join' => 'TEST', 'ukuran' => '1 MM', 'marking' => 'TEST-BETS-NOSPEC',
            'user_id' => $creator->id,
        ]);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        $payload = [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_BE,
            'product' => $productWithSpec->id,
            'machine_id' => $machine->id,
            'inspector' => $creator->id,
            'length_of_pipe' => 6.15,
            'bets_remark' => 'test',
            'p1_r1_1' => 64.3, 'p1_r1_2' => 64.5, 'p1_r1_3' => 64.5,
            'p1_r2_1' => 64.4, 'p1_r2_2' => 64.4, 'p1_r2_3' => 64.3,
            'p3_1' => 129.7, 'p3_2' => 129.4, 'p3_3' => 129.5,
        ];

        // produk tanpa spec BE ditolak
        $this->postJson(route('addInspectionGoodsBets'), array_merge($payload, ['product' => $productNoSpec->id]))
            ->assertStatus(400);
        // tanpa satu pun nilai ukur ditolak
        $noValues = array_diff_key($payload, array_flip(BetsSpec::MEASUREMENT_FIELDS));
        $this->postJson(route('addInspectionGoodsBets'), $noValues)->assertStatus(422);

        $this->postJson(route('addInspectionGoodsBets'), $payload)->assertOk();

        $bets = InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();
        $this->assertSame(1, (int) $bets->type);
        $this->assertSame('63', $bets->p1_min);          // snapshot dari master
        $this->assertSame('120', $bets->p3_max);
        $this->assertStringContainsString('BETS', $bets->inspection_sub_detail);
        $detail->refresh();
        $this->assertSame(1, (int) $detail->length);     // tombol shift aktif
        $this->assertDatabaseHas('inspection_goods_bets_logs', [
            'inspection_sub_detail' => $bets->inspection_sub_detail, 'remark' => 'created by system',
        ]);

        // lock shift yang HANYA berisi entry bets
        $this->postJson(route('lockInspectionGoods'), ['detail_inspection_code' => $detail->detail_inspection_code])
            ->assertOk();
        $bets->refresh();
        $this->assertSame(1, (int) $bets->status);

        // tambah entry pasca-lock ditolak
        $this->postJson(route('addInspectionGoodsBets'), $payload)->assertStatus(400);

        // reject approver -> bets ikut terbuka (status 0)
        $this->postJson(route('updateInspectionGoodsApproval'), [
            'inspection_type' => 3, 'type' => 1,
            'transaction_code' => $detail->detail_inspection_code,
            'approval_insepection_goods_shift_id' => 2,
            'ig_remark' => 'Revisi BE/TS.',
        ])->assertOk();
        $bets->refresh();
        $this->assertSame(0, (int) $bets->status);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=InspectionGoodsBetsTest`
Expected: FAIL (route addInspectionGoodsBets belum ada).

- [ ] **Step 3: Implementasi**

`StoreBetsRequest`:

```php
<?php

namespace App\Http\Requests\Transaction\Inspection\Goods;

use App\Helper\BetsSpec;
use Illuminate\Foundation\Http\FormRequest;

class StoreBetsRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        $rules = [
            'detail_inspection_code_id' => 'required|exists:inspection_goods_details,detail_inspection_code',
            'bets_type' => 'required|in:1,2',
            'product' => 'required|exists:master_product,id',
            'machine_id' => 'required|exists:machines,id',
            'inspector' => 'required|exists:users,id',
            'length_of_pipe' => 'nullable|numeric|min:0',
            'bets_remark' => 'nullable|string|max:1000',
        ];
        foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
            $rules[$field] = 'nullable|numeric';
        }

        return $rules;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
                if ($this->input($field) !== null && $this->input($field) !== '') {
                    return;
                }
            }
            $validator->errors()->add('p1_r1_1', 'Isi minimal satu hasil ukur.');
        });
    }
}
```

`GoodsController` — tambah `use App\Helper\BetsSpec; use App\Http\Requests\Transaction\Inspection\Goods\StoreBetsRequest; use App\Models\Transaction\Inspection\InspectionGoodsBets; use App\Models\Transaction\Inspection\InspectionGoodsBetsLog;` lalu method:

```php
    function addInspectionGoodsBets(Request $request, StoreBetsRequest $storeBetsRequest) {
        $storeBetsRequest->validated();
        $detail = InspectionGoodsDetail::where('detail_inspection_code', $request->detail_inspection_code_id)->first();
        if (!$detail) {
            return ResponseFormatter::error(null, 'Inspection shift transaction not found', 404);
        }
        if ($guard = $this->rejectIfShiftLocked($detail->detail_inspection_code)) {
            return $guard;
        }

        $type = (int) $request->bets_type;
        $product = MasterProduct::find($request->product);
        $spec = BetsSpec::specFor($product, $type);
        if ($spec === null) {
            return ResponseFormatter::error(null, 'Produk ini tidak punya spesifikasi ' . BetsSpec::typeLabel($type) . ' di master product', 400);
        }

        $post = [
            'inspection_header' => $detail->inspection_code,
            'inspection_detail' => $detail->detail_inspection_code,
            'inspection_sub_detail' => null, // diisi di dalam transaksi
            'shift' => $detail->shift,
            'type' => $type,
            'product_id' => $product->id,
            'machine_id' => $request->machine_id,
            'inspector' => $request->inspector,
            'user_id' => auth()->user()->id,
            'length_of_pipe' => $request->length_of_pipe,
            'remark' => $request->bets_remark,
            'status' => 0,
            // snapshot spec — kebal perubahan master setelahnya
            'p1_min' => $spec['p1']['min'], 'p1_max' => $spec['p1']['max'],
            'p2_min' => $spec['p2']['min'], 'p2_max' => $spec['p2']['max'],
            'p3_min' => $spec['p3']['min'], 'p3_max' => $spec['p3']['max'],
        ];
        foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
            $post[$field] = $request->input($field);
        }

        DB::transaction(function () use (&$post, $detail) {
            $last = InspectionGoodsBets::orderBy('id', 'desc')->lockForUpdate()->first();
            $post['inspection_sub_detail'] = $this->nextSequentialCode($last ? $last->inspection_sub_detail : null, 'BETS');

            InspectionGoodsBets::create($post);
            InspectionGoodsBetsLog::create(array_merge($post, ['creator' => auth()->user()->id, 'remark' => 'created by system']));
            InspectionGood::where('inspection_code', $detail->inspection_code)
                ->where('status', '<', 1)->update(['status' => 1]);
            InspectionGoodsDetail::where('detail_inspection_code', $detail->detail_inspection_code)->update(['length' => 1]);
        });

        return ResponseFormatter::success($post, 'Bell End / TS End entry successfully saved');
    }
```

Catatan: log sengaja pakai `array_merge` (BUKAN operator `+` yang tidak menimpa key) supaya `remark` log = 'created by system', konsisten dengan pola log sub-detail pipa.

`lockInspectionGoods` — dua perubahan:

```php
// ganti cek jumlah progress (:402):
$hasProgress = InspectionGoodsSubDetail::where('inspection_detail', $detail->detail_inspection_code)->count() > 0
    || InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)->count() > 0;
if (!$hasProgress) {
    return ResponseFormatter::error(null, 'Add at least one inspection progress before locking', 400);
}
// di dalam DB::transaction, setelah update InspectionGoodsSubDetail:
InspectionGoodsBets::where('inspection_detail', $request->detail_inspection_code)->update($postUpdate);
```

`ApprovalController::approveInspectionGoodsShift` — setelah reset sub-detail pada reject (`:308-309`):

```php
\App\Models\Transaction\Inspection\InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)
    ->update(['status' => 0]);
```

`routes/web.php` setelah `:157`:

```php
	Route::post('/addInspectionGoodsBets', 'App\Http\Controllers\Transaction\Inspection\GoodsController@addInspectionGoodsBets')->name('addInspectionGoodsBets');
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=InspectionGoodsBetsTest`
Expected: PASS. Regresi: `php artisan test --filter=InspectionGoodsWorkflowTest` tetap PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Requests/Transaction/Inspection/Goods/StoreBetsRequest.php app/Http/Controllers/Transaction/Inspection/GoodsController.php app/Http/Controllers/Setting/ApprovalController.php routes/web.php tests/Feature/InspectionGoodsBetsTest.php
git commit -m "feat(goods): endpoint entry Bell End / TS End + lock & reject ikut shift"
```

---

### Task 5: Endpoint baca & update entry BE/TS (dengan reason + log)

**Files:**
- Create: `app/Http/Requests/Transaction/Inspection/Goods/UpdateBetsRequest.php`
- Modify: `app/Http/Controllers/Transaction/Inspection/GoodsController.php` — method `getInspectionGoodsBets`, `updateInspectionGoodsBets`
- Modify: `routes/web.php`
- Test: tambah method di `tests/Feature/InspectionGoodsBetsTest.php`

**Interfaces:**
- Consumes: Task 3 & 4.
- Produces:
  - `GET route('getInspectionGoodsBets')?inspection_detail=...` → `{data: [entry + productRelation/machineRelation/inspectorRelation/userRelation], logs: {<inspection_sub_detail>: [log + creatorRelation]}}`.
  - `POST route('updateInspectionGoodsBets')` field: `inspection_sub_detail, machine_id, inspector, length_of_pipe, bets_remark, reason` + 15 field nilai. Produk & type TIDAK bisa diganti saat edit (buat entry baru saja) — snapshot spec tetap.

- [ ] **Step 1: Tulis failing test (tambah di InspectionGoodsBetsTest)**

```php
    public function test_bets_entry_update_requires_reason_and_writes_log()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);

        $product = MasterProduct::create([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-UPD',
            'user_id' => $creator->id, 'min_ts_d1' => '63', 'max_ts_d1' => '63.4',
            'min_ts_d2' => '62.56', 'max_ts_d2' => '62.76', 'min_ts_l' => '63', 'max_ts_l' => '73',
        ]);
        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $this->postJson(route('addInspectionGoodsBets'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_TS, 'product' => $product->id,
            'machine_id' => $machine->id, 'inspector' => $creator->id,
            'p1_r1_1' => 63.1,
        ])->assertOk();
        $bets = InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();

        // tanpa reason ditolak
        $this->postJson(route('updateInspectionGoodsBets'), [
            'inspection_sub_detail' => $bets->inspection_sub_detail,
            'machine_id' => $machine->id, 'inspector' => $creator->id, 'p1_r1_1' => 63.2,
        ])->assertStatus(422);

        $this->postJson(route('updateInspectionGoodsBets'), [
            'inspection_sub_detail' => $bets->inspection_sub_detail,
            'machine_id' => $machine->id, 'inspector' => $creator->id,
            'p1_r1_1' => 63.2, 'reason' => 'salah baca jangka sorong',
        ])->assertOk();

        $bets->refresh();
        $this->assertSame(63.2, (float) $bets->p1_r1_1);
        $this->assertDatabaseHas('inspection_goods_bets_logs', [
            'inspection_sub_detail' => $bets->inspection_sub_detail, 'remark' => 'salah baca jangka sorong',
        ]);

        // list endpoint
        $list = $this->getJson(route('getInspectionGoodsBets') . '?inspection_detail=' . urlencode($detail->detail_inspection_code))
            ->assertOk()->json();
        $this->assertCount(1, $list['data']);
        $this->assertCount(2, $list['logs'][$bets->inspection_sub_detail]); // created + updated
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=test_bets_entry_update_requires_reason_and_writes_log`
Expected: FAIL (route belum ada).

- [ ] **Step 3: Implementasi**

`UpdateBetsRequest` — sama dengan `StoreBetsRequest` MINUS `detail_inspection_code_id`, `bets_type`, `product`, PLUS:

```php
            'inspection_sub_detail' => 'required|exists:inspection_goods_bets,inspection_sub_detail',
            'reason' => 'required|string|max:1000',
```

(`withValidator` minimal-satu-nilai tidak perlu di update — nilai lama boleh dikosongkan sebagian; hilangkan.)

`GoodsController`:

```php
    function getInspectionGoodsBets(Request $request) {
        if (!$this->canViewShift($request->inspection_detail)) {
            return $this->forbiddenResponse();
        }
        $data = InspectionGoodsBets::with(['productRelation', 'machineRelation', 'inspectorRelation', 'userRelation'])
            ->where('inspection_detail', $request->inspection_detail)->orderBy('id')->get();
        $logs = InspectionGoodsBetsLog::with('creatorRelation')
            ->whereIn('inspection_sub_detail', $data->pluck('inspection_sub_detail'))
            ->orderBy('id', 'desc')->get()->groupBy('inspection_sub_detail');

        return response()->json(['data' => $data, 'logs' => $logs]);
    }

    function updateInspectionGoodsBets(Request $request, UpdateBetsRequest $updateBetsRequest) {
        $updateBetsRequest->validated();
        $bets = InspectionGoodsBets::where('inspection_sub_detail', $request->inspection_sub_detail)->first();
        if (!$bets) {
            return ResponseFormatter::error(null, 'Bell End / TS End entry not found', 404);
        }
        if ($guard = $this->rejectIfShiftLocked($bets->inspection_detail)) {
            return $guard;
        }

        $post = [
            'machine_id' => $request->machine_id,
            'inspector' => $request->inspector,
            'length_of_pipe' => $request->length_of_pipe,
            'remark' => $request->bets_remark,
        ];
        foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
            $post[$field] = $request->input($field);
        }

        DB::transaction(function () use ($bets, $post, $request) {
            $bets->update($post);
            InspectionGoodsBetsLog::create(array_merge(
                $bets->fresh()->only(array_merge([
                    'inspection_header', 'inspection_detail', 'inspection_sub_detail', 'shift', 'type',
                    'product_id', 'machine_id', 'inspector', 'user_id', 'length_of_pipe', 'status',
                    'p1_min', 'p1_max', 'p2_min', 'p2_max', 'p3_min', 'p3_max',
                ], BetsSpec::MEASUREMENT_FIELDS)),
                ['creator' => auth()->user()->id, 'remark' => $request->reason]
            ));
        });

        return ResponseFormatter::success($post, 'Bell End / TS End entry successfully updated');
    }
```

Routes:

```php
	Route::get('/getInspectionGoodsBets', 'App\Http\Controllers\Transaction\Inspection\GoodsController@getInspectionGoodsBets')->name('getInspectionGoodsBets');
	Route::post('/updateInspectionGoodsBets', 'App\Http\Controllers\Transaction\Inspection\GoodsController@updateInspectionGoodsBets')->name('updateInspectionGoodsBets');
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=InspectionGoodsBetsTest`
Expected: PASS semua method.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Requests/Transaction/Inspection/Goods/UpdateBetsRequest.php app/Http/Controllers/Transaction/Inspection/GoodsController.php routes/web.php tests/Feature/InspectionGoodsBetsTest.php
git commit -m "feat(goods): endpoint baca & update entry BE/TS dengan reason + log"
```

---

### Task 6: Form add — pilihan Tipe Inspeksi + fieldset BE/TS di popup

**Files:**
- Modify: `resources/views/transaction/inspection/goods/modal/add-inspection_sub_detail.blade.php`
- Modify: `public/lims/transaction/inspection/goods.js` — handler `.add` (`:400`), `#btn_save_sub_detail` (`:80`)

**Interfaces:**
- Consumes: `route('addInspectionGoodsBets')` (Task 4); respons `getMasterProduct` kini otomatis memuat 18 kolom spec (karena `MasterProduct::all()`); `specBounds` global di helper.js TIDAK dipakai di sini (spec BE/TS sudah min/max langsung).
- Produces: elemen `#bets_type` (select: '' = Pipa default, 1 = Bell End, 2 = TS End), fieldset `#bets_fields`, input `#bets_p1_r1_1` ... `#bets_p3_3` (15), label spec `#bets_spec_p1/p2/p3`, textarea `#bets_remark`; map global JS `betsProductMap` (id → objek produk).

- [ ] **Step 1: Tambah markup di blade**

Di `add-inspection_sub_detail.blade.php`, tepat SEBELUM fieldset "General Inspection" (`:25`), tambahkan:

```html
<fieldset class="scheduler-border">
    <legend class="scheduler-border">Tipe Inspeksi</legend>
    <div class="row">
        <div class="col-2 mt-2"><p>Tipe</p></div>
        <div class="col-4">
            <select id="bets_type" class="form-control">
                <option value="">Pipa</option>
                <option value="1">Bell End</option>
                <option value="2">TS End</option>
            </select>
        </div>
    </div>
</fieldset>
```

(Catatan: sengaja `form-control` polos, BUKAN `.select2` — select2 di app ini di-init global dengan `tags: true` yang bermasalah untuk automation; tipe cuma 3 opsi statis.)

Lalu, di DALAM tab pertama setelah fieldset "General Inspection" (`:77`), tambahkan fieldset BE/TS (default hidden):

```html
<fieldset class="scheduler-border" id="bets_fields" hidden>
    <legend class="scheduler-border">Hasil Ukur Bell End / TS End</legend>
    @foreach (['p1' => 2, 'p2' => 2, 'p3' => 1] as $param => $rowCount)
        <div class="row">
            <div class="col-3 mt-2">
                <p><span class="bets_param_label" data-param="{{ $param }}"></span></p>
                <p class="text-muted" style="font-size:10px">Spec: <span id="bets_spec_{{ $param }}">-</span></p>
            </div>
            <div class="col-9">
                @for ($r = 1; $r <= $rowCount; $r++)
                    <div class="row mb-1">
                        <div class="col-2 mt-2"><p>{{ $param === 'p3' ? '(mm)' : $r . ' (mm)' }}</p></div>
                        @for ($i = 1; $i <= 3; $i++)
                            <div class="col-3">
                                <input type="number" step="any" class="form-control bets_value" data-param="{{ $param }}"
                                    id="bets_{{ $param }}{{ $param === 'p3' ? '' : '_r' . $r }}_{{ $i }}">
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    @endforeach
    <div class="row">
        <div class="col-2 mt-2"><p>Remark</p></div>
        <div class="col-10">
            <textarea class="form-control" id="bets_remark" rows="2"></textarea>
        </div>
    </div>
</fieldset>
```

PENTING: id yang dihasilkan harus persis `bets_p1_r1_1 ... bets_p2_r2_3, bets_p3_1..bets_p3_3`. Untuk `p3` pola blade di atas menghasilkan `bets_p3_1` (karena segmen `_r` dilewati) — verifikasi dengan view-source setelah render.

- [ ] **Step 2: JS — tampil/sembunyi + spec + highlight**

Di `goods.js`, setelah blok `onChange(...)` add (`:78`), tambahkan:

```javascript
// ===== Bell End / TS End =====
var betsProductMap = {}
var BETS_FIELDS = ['p1_r1_1','p1_r1_2','p1_r1_3','p1_r2_1','p1_r2_2','p1_r2_3','p2_r1_1','p2_r1_2','p2_r1_3','p2_r2_1','p2_r2_2','p2_r2_3','p3_1','p3_2','p3_3']
var BETS_LABELS = {
    '1': { p1: 'Diameter (D)', p2: 'Exspansi (EXP)', p3: 'Panjang (E)' },
    '2': { p1: 'Diameter Depan (d.1)', p2: 'Diameter Belakang (d.2)', p3: 'Panjang (L)' },
}
// kolom master per type; [param][0] = min_, [param][1] = max_
var BETS_COLUMNS = {
    '1': { p1: 'be_d', p2: 'be_exp', p3: 'be_e' },
    '2': { p1: 'ts_d1', p2: 'ts_d2', p3: 'ts_l' },
}

function betsSpecOf(product, type, param) {
    if (!product || !type) return null
    var col = BETS_COLUMNS[type][param]
    var min = parseFloat(String(product['min_' + col] || '').replace(',', '.'))
    var max = parseFloat(String(product['max_' + col] || '').replace(',', '.'))
    if (isNaN(min) || isNaN(max)) return null
    return { min: Math.min(min, max), max: Math.max(min, max) }
}

function refreshBetsSpecLabels() {
    var type = $('#bets_type').val()
    var product = betsProductMap[$('#product').val()]
    ;['p1', 'p2', 'p3'].forEach(function (param) {
        $('.bets_param_label[data-param="' + param + '"]').text(type ? BETS_LABELS[type][param] : '')
        var spec = betsSpecOf(product, type, param)
        $('#bets_spec_' + param).text(spec ? spec.min + ' - ' + spec.max : '-')
    })
    $('.bets_value').trigger('change') // re-evaluasi highlight
}

$('#bets_type').on('change', function () {
    var isBets = $(this).val() !== ''
    $('#bets_fields').prop('hidden', !isBets)
    // elemen khusus pipa disembunyikan saat mode BE/TS; validasi server tetap
    // memisahkan dua jalur, ini murni tampilan
    $('#tabs-icons-text-2-tab').closest('li').toggle(!isBets)      // tab Dimension
    $('#select_appearance_of_pipe').closest('fieldset').toggle(!isBets) // fieldset Detail Inspection
    $('#manufacturing_code').closest('.col-4').toggle(!isBets)
    $('#manufacturing_code').closest('.col-4').prev('.col-2').toggle(!isBets)
    $('#time').closest('.col-4').toggle(!isBets)
    $('#time').closest('.col-4').prev('.col-2').toggle(!isBets)
    refreshBetsSpecLabels()
})
// PENTING: bind ke #select_product (select2), BUKAN hidden #product — helper
// onChange hanya .val() tanpa .trigger('change') sehingga event di hidden
// input tidak pernah terpancar. Handler onChange terdaftar lebih dulu, jadi
// saat handler ini jalan, #product sudah terisi.
$(document).on('change', '#select_product', refreshBetsSpecLabels)
$(document).on('change input', '.bets_value', function () {
    var param = $(this).data('param')
    var spec = betsSpecOf(betsProductMap[$('#product').val()], $('#bets_type').val(), param)
    var v = parseFloat($(this).val())
    var out = spec && !isNaN(v) && (v < spec.min || v > spec.max)
    $(this).css({ 'border-color': out ? '#dc3545' : '', 'color': out ? '#dc3545' : '' })
})
// ===== Bell End / TS End =====
```

- [ ] **Step 3: JS — isi betsProductMap & reset saat buka modal**

Di handler `.add` (`:400-417`), dalam callback `getMasterProduct`, di dalam loop `for`, tambahkan `betsProductMap[response[i].id] = response[i]`. Setelah `getActiveItems(...)` terakhir tambahkan reset:

```javascript
        $('#bets_type').val('').trigger('change')
        BETS_FIELDS.forEach(function (f) { $('#bets_' + f).val('').css({ 'border-color': '', 'color': '' }) })
        $('#bets_remark').val('')
```

- [ ] **Step 4: JS — cabang simpan**

Di `#btn_save_sub_detail` (`:80`), SEBELUM `var data = {...}` existing, tambahkan cabang:

```javascript
            if ($('#bets_type').val() !== '') {
                var betsData = {
                    'detail_inspection_code_id': $('#detail_inspection_code_id').val(),
                    'bets_type': $('#bets_type').val(),
                    'product': $('#product').val(),
                    'machine_id': $('#machine_id').val(),
                    'inspector': $('#inspector').val(),
                    'length_of_pipe': $('#length_of_pipe').val(),
                    'bets_remark': $('#bets_remark').val(),
                }
                BETS_FIELDS.forEach(function (f) { betsData[f] = $('#bets_' + f).val() })
                Swal.fire({
                    title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#3085d6', cancelButtonColor: '#d33', confirmButtonText: 'Ok',
                }).then((result) => {
                    if (result.isConfirmed) {
                        postCallback('addInspectionGoodsBets', betsData, function (response) {
                            swal.close()
                            toastr['success'](response.meta.message)
                            $('#addSubDetailInspection').modal('hide')
                            getCallbackNoSwal('getInspectionGoods', goodsFilterData(), function (response) {
                                mappingTable(response.data)
                            })
                        })
                    }
                })
                return
            }
```

- [ ] **Step 5: Verifikasi manual di lokal**

Run: jalankan app lokal, buka Inspection Goods → expand header → Add Progress. Cek: default "Pipa" = form lama utuh; pilih "Bell End" → fieldset muncul, label param BE, pilih produk S-6,3 Ø63 → spec tampil, isi 64.5 di D → merah; simpan → entry masuk (cek DB `inspection_goods_bets`). Pilih produk tanpa spec BE → simpan ditolak dengan pesan jelas.

- [ ] **Step 6: Commit**

```bash
git add resources/views/transaction/inspection/goods/modal/add-inspection_sub_detail.blade.php public/lims/transaction/inspection/goods.js
git commit -m "feat(goods): popup add progress dukung tipe Bell End / TS End dengan spec otomatis"
```

---

### Task 7: Tampilan entry BE/TS di modal detail + modal edit BE/TS

**Files:**
- Modify: `resources/views/transaction/inspection/goods/modal/add-wall_thickness.blade.php` (isinya modal `#detailSubDetailInspection`) — blok daftar entry BE/TS
- Create: `resources/views/transaction/inspection/goods/modal/edit-bets.blade.php` (modal `#editBetsModal`)
- Modify: `resources/views/transaction/inspection/goods/goods-index.blade.php:91-99` — include modal baru
- Modify: `public/lims/transaction/inspection/goods.js` — render blok di `.mapping`, handler edit

**Interfaces:**
- Consumes: `getInspectionGoodsBets`, `updateInspectionGoodsBets` (Task 5); `BETS_FIELDS`, `BETS_LABELS`, `betsSpecOf` (Task 6 — pastikan dideklarasikan di scope file, bukan di dalam closure).
- Produces: blok `#bets_list_container` di modal detail; modal `#editBetsModal` dengan `#edit_bets_sub_detail` (hidden), input `#edit_bets_p1_r1_1` ... (15, prefix `edit_`), `#edit_bets_reason`, tabel log `#bets_log_table`.

- [ ] **Step 1: Blok daftar di modal detail**

Di `add-wall_thickness.blade.php`, setelah elemen tabel WT `#label_wt` (sekitar `:134`, sebelum blok approval `#ig_approval_container` `:165`), tambahkan:

```html
<fieldset class="scheduler-border">
    <legend class="scheduler-border">Bell End / TS End</legend>
    <div id="bets_list_container"><p class="text-muted" style="font-size:11px">Tidak ada entry.</p></div>
</fieldset>
```

- [ ] **Step 2: Modal edit BE/TS**

`edit-bets.blade.php` (include di goods-index sebelah include modal lain):

```html
<div class="modal fade" id="editBetsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b style="font-size: 12px">Edit Bell End / TS End</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0 mx-2">
                <input type="hidden" id="edit_bets_sub_detail">
                <input type="hidden" id="edit_bets_machine_id">
                <input type="hidden" id="edit_bets_inspector">
                <p style="font-size:11px" class="mt-2 mb-0"><b id="edit_bets_title"></b></p>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Hasil Ukur</legend>
                    <div id="edit_bets_values"><!-- diisi JS: baris input per parameter --></div>
                </fieldset>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Lainnya</legend>
                    <div class="row">
                        <div class="col-2 mt-2"><p>Length of Pipe</p></div>
                        <div class="col-4"><input type="number" step="any" class="form-control" id="edit_bets_length_of_pipe"></div>
                        <div class="col-2 mt-2"><p>Remark</p></div>
                        <div class="col-4"><textarea class="form-control" id="edit_bets_remark" rows="1"></textarea></div>
                        <div class="col-2 mt-2"><p>Reason <span class="text-red">*</span></p></div>
                        <div class="col-10"><textarea class="form-control" id="edit_bets_reason" rows="2"></textarea>
                            <span class="message_error reason_error text-red block"></span></div>
                    </div>
                </fieldset>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">History</legend>
                    <table class="table-bordered" style="width:100%;font-size:10px" id="bets_log_table">
                        <thead><tr><th>Waktu</th><th>Oleh</th><th>Reason</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </fieldset>
            </div>
            <div class="modal-footer justify-content-end">
                <button id="btn_update_bets" type="button" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i></button>
            </div>
        </div>
    </div>
</div>
```

- [ ] **Step 3: JS render daftar + edit**

Di `goods.js` tambahkan (scope file, dekat fungsi `mappingWT`):

```javascript
    function betsValueCell(entry, field, param) {
        var v = entry[field]
        if (v === null || v === undefined || v === '') return '<td style="text-align:center">-</td>'
        var min = parseFloat(entry[param + '_min']), max = parseFloat(entry[param + '_max'])
        var out = !isNaN(min) && !isNaN(max) && (parseFloat(v) < min || parseFloat(v) > max)
        return '<td style="text-align:center;' + (out ? 'color:#dc3545;font-weight:bold' : '') + '">' + escapeHtml(v) + '</td>'
    }

    function renderBetsList(entries, shiftLocked) {
        if (!entries.length) {
            $('#bets_list_container').html('<p class="text-muted" style="font-size:11px">Tidak ada entry.</p>')
            return
        }
        var html = ''
        entries.forEach(function (entry) {
            var labels = BETS_LABELS[String(entry.type)]
            var editBtn = shiftLocked ? '' : '<button class="edit_bets btn btn-sm btn-warning" data-subdetail="' + escapeHtml(entry.inspection_sub_detail) + '" title="Edit"><i class="fa-solid fa-edit"></i></button>'
            html += '<div class="mb-2"><b style="font-size:11px">' + (entry.type == 1 ? 'BELL END' : 'TS END') + ' — ' +
                escapeHtml(entry.product_relation ? entry.product_relation.marking : '') + ' — ' +
                escapeHtml(machineLabel(entry.machine_relation)) + ' (' + escapeHtml(entry.inspection_sub_detail) + ') ' + editBtn + '</b>' +
                '<table class="table-bordered" style="width:100%;font-size:10px"><tbody>'
            ;['p1', 'p2', 'p3'].forEach(function (param) {
                var spec = (entry[param + '_min'] || '-') + ' - ' + (entry[param + '_max'] || '-')
                if (param === 'p3') {
                    html += '<tr><td>' + labels[param] + '<br><small>Spec: ' + escapeHtml(spec) + '</small></td>' +
                        betsValueCell(entry, 'p3_1', param) + betsValueCell(entry, 'p3_2', param) + betsValueCell(entry, 'p3_3', param) + '<td colspan="3"></td></tr>'
                } else {
                    html += '<tr><td rowspan="2">' + labels[param] + '<br><small>Spec: ' + escapeHtml(spec) + '</small></td>'
                    ;[1, 2, 3].forEach(function (i) { html += betsValueCell(entry, param + '_r1_' + i, param) })
                    html += '</tr><tr>'
                    ;[1, 2, 3].forEach(function (i) { html += betsValueCell(entry, param + '_r2_' + i, param) })
                    html += '</tr>'
                }
            })
            html += '</tbody></table>' +
                '<small>Length: ' + escapeHtml(entry.length_of_pipe ?? '-') + ' m · Inspector: ' +
                escapeHtml(entry.inspector_relation ? entry.inspector_relation.name : '-') + ' · Remark: ' + escapeHtml(entry.remark ?? '-') + '</small></div>'
        })
        $('#bets_list_container').html(html)
    }
```

Lalu: (a) di handler `.mapping` (`:345`), simpan kode shift & status lock pada variabel data-atribut — ubah tombol `.mapping` di `detail_log` (`:646`) menjadi juga membawa `data-lock="${response[i].lock}"`, dan di awal handler `.mapping` tambahkan:

```javascript
        var betsShift = $(this).data('inspection')
        var betsLocked = $(this).data('lock') == 1
        getCallbackNoSwal('getInspectionGoodsBets', { 'inspection_detail': betsShift }, function (r) {
            window.betsLogCache = r.logs
            renderBetsList(r.data, betsLocked)
            window.betsEntryCache = {}
            r.data.forEach(function (entry) { window.betsEntryCache[entry.inspection_sub_detail] = entry })
        })
```

(b) handler edit + simpan:

```javascript
    $(document).on('click', '.edit_bets', function () {
        var entry = window.betsEntryCache[$(this).data('subdetail')]
        if (!entry) return
        var labels = BETS_LABELS[String(entry.type)]
        $('#edit_bets_sub_detail').val(entry.inspection_sub_detail)
        $('#edit_bets_machine_id').val(entry.machine_id)
        $('#edit_bets_inspector').val(entry.inspector)
        $('#edit_bets_title').text((entry.type == 1 ? 'BELL END' : 'TS END') + ' — ' + (entry.product_relation ? entry.product_relation.marking : '') + ' — ' + entry.inspection_sub_detail)
        $('#edit_bets_length_of_pipe').val(entry.length_of_pipe)
        $('#edit_bets_remark').val(entry.remark)
        $('#edit_bets_reason').val('')
        var html = ''
        ;['p1', 'p2', 'p3'].forEach(function (param) {
            var spec = (entry[param + '_min'] || '-') + ' - ' + (entry[param + '_max'] || '-')
            html += '<div class="row"><div class="col-3 mt-2"><p>' + labels[param] + '<br><small>Spec: ' + escapeHtml(spec) + '</small></p></div><div class="col-9">'
            var fields = param === 'p3' ? ['p3_1', 'p3_2', 'p3_3'] : [param + '_r1_1', param + '_r1_2', param + '_r1_3', param + '_r2_1', param + '_r2_2', param + '_r2_3']
            fields.forEach(function (f, idx) {
                if (idx % 3 === 0) html += '<div class="row mb-1">'
                html += '<div class="col-4"><input type="number" step="any" class="form-control" id="edit_bets_' + f + '" value="' + (entry[f] ?? '') + '"></div>'
                if (idx % 3 === 2) html += '</div>'
            })
            html += '</div></div>'
        })
        $('#edit_bets_values').html(html)
        var logs = (window.betsLogCache || {})[entry.inspection_sub_detail] || []
        var logHtml = ''
        logs.forEach(function (log) {
            logHtml += '<tr><td>' + limsFormatDateTime(log.created_at) + '</td><td>' + escapeHtml(log.creator_relation ? log.creator_relation.name : '') + '</td><td>' + escapeHtml(log.remark) + '</td></tr>'
        })
        $('#bets_log_table tbody').html(logHtml)
        $('#editBetsModal').modal('show')
    })

    $('#btn_update_bets').on('click', function () {
        var data = {
            'inspection_sub_detail': $('#edit_bets_sub_detail').val(),
            'machine_id': $('#edit_bets_machine_id').val(),
            'inspector': $('#edit_bets_inspector').val(),
            'length_of_pipe': $('#edit_bets_length_of_pipe').val(),
            'bets_remark': $('#edit_bets_remark').val(),
            'reason': $('#edit_bets_reason').val(),
        }
        BETS_FIELDS.forEach(function (f) { data[f] = $('#edit_bets_' + f).val() })
        $('.message_error').html('')
        postCallback('updateInspectionGoodsBets', data, function (response) {
            swal.close()
            toastr['success'](response.meta.message)
            $('#editBetsModal').modal('hide')
        })
    })
```

Catatan deviasi kecil dari spec: history BE/TS ditampilkan di modal edit BE/TS sendiri, BUKAN dicampur ke `#historyProgressModal` — `mappingHistory` existing berkolom pipa (machine/material/marking/...) dan mencampur dua bentuk data di satu DataTable berisiko merusak history pipa. Dicatat untuk disebut saat demo ke user.

- [ ] **Step 4: Verifikasi manual**

Buka modal Detail pada shift yang punya entry BE/TS: blok tampil, nilai out-of-spec merah; klik Edit → modal terisi, ubah nilai tanpa reason → error 422 tampil; dengan reason → sukses, reopen Detail → nilai baru, History di modal edit bertambah. Pada shift yang sudah lock → tombol Edit tidak muncul.

- [ ] **Step 5: Commit**

```bash
git add resources/views/transaction/inspection/goods/modal/add-wall_thickness.blade.php resources/views/transaction/inspection/goods/modal/edit-bets.blade.php resources/views/transaction/inspection/goods/goods-index.blade.php public/lims/transaction/inspection/goods.js
git commit -m "feat(goods): tampilan & edit entry BE/TS di modal detail"
```

---

### Task 8: Report PDF Bell End / TS End per shift

**Files:**
- Create: `resources/views/report/inspection/report_inspection_goods_bets.blade.php`
- Modify: `app/Http/Controllers/Transaction/Inspection/GoodsController.php` — method `exportInspectionGoodBets`
- Modify: `routes/web.php`
- Modify: `resources/views/transaction/inspection/goods/modal/report-progress.blade.php` — opsi 3
- Modify: `public/lims/transaction/inspection/goods.js:574-588` — cabang type 3
- Test: tambah method smoke di `tests/Feature/InspectionGoodsBetsTest.php`

**Interfaces:**
- Consumes: entry + relasi (Task 3/5), pola mPDF & approval dari `exportInspectionGoodProgress` (`GoodsController:599-696`), blok tanda tangan dari `report_inspection_goods.blade.php:384-446`.
- Produces: `GET exportInspectionGoodBets/{id}` (id = detail_code dengan `/`→`_`).

- [ ] **Step 1: Tulis failing smoke test**

```php
    public function test_bets_report_pdf_streams()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);
        $product = MasterProduct::create([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-RPT',
            'user_id' => $creator->id, 'min_be_d' => '63', 'max_be_d' => '63.3',
            'min_be_exp' => '77', 'max_be_exp' => '77.3', 'min_be_e' => '115', 'max_be_e' => '120',
        ]);
        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $this->postJson(route('addInspectionGoodsBets'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_BE, 'product' => $product->id,
            'machine_id' => $machine->id, 'inspector' => $creator->id, 'p1_r1_1' => 64.5,
        ])->assertOk();

        $this->get('exportInspectionGoodBets/' . str_replace('/', '_', $detail->detail_inspection_code))
            ->assertOk();
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal** — `php artisan test --filter=test_bets_report_pdf_streams` → FAIL (404).

Catatan: mPDF `Output(..., 'I')` meng-echo langsung; belum ada preseden test export PDF di repo ini. Kalau assertion `assertOk()` bermasalah di harness test (output buffer/headers), longgarkan jadi memastikan BUKAN 404/403 — verifikasi visual tetap wajib di Step 5.

- [ ] **Step 3: Controller + route + modal + JS**

Controller (pola persis `exportInspectionGoodProgress`, perbedaan ditandai):

```php
    function exportInspectionGoodBets($x) {
        $detail_code = str_replace("_", "/", $x);
        $detail = InspectionGoodsDetail::where('detail_inspection_code', $detail_code)->first();
        if (!$detail) {
            abort(404, 'Inspection shift transaction not found');
        }
        if (!$this->canViewShift($detail_code)) {
            abort(403, 'You are not allowed to access this transaction');
        }
        $headers = InspectionGood::with(['locationRelation'])->where('inspection_code', $detail->inspection_code)->first();
        $entries = InspectionGoodsBets::with(['productRelation', 'machineRelation', 'inspectorRelation', 'userRelation'])
            ->where('inspection_detail', $detail_code)->orderBy('id')->get();
        if ($entries->isEmpty()) {
            abort(404, 'Tidak ada entry Bell End / TS End pada shift ini');
        }

        $check_approval = ApprovalHistory::where('transaction_code', $detail_code)->first();
        $set_approval = ApprovalHistory::where('transaction_code', $detail_code)->get();
        $approval = '';
        if ($check_approval !== null) {
            $approvalHeader = ApprovalHeader::where([
                'inspection_type' => 3, 'type' => 1,
                'shift' => $detail->shift, 'location' => $headers->location_id,
            ])->first();
            if ($approvalHeader) {
                $approval = ApprovalDetail::with(['userRelation'])->where('approval_code', $approvalHeader->approval_code)->get();
            }
        }

        $data = [
            'headers' => $headers,
            'detail' => $detail,
            'be' => $entries->where('type', BetsSpec::TYPE_BE)->values(),
            'ts' => $entries->where('type', BetsSpec::TYPE_TS)->values(),
            'approval' => $approval,
            'set_approval' => $set_approval,
        ];
        $cetak = view('report.inspection.report_inspection_goods_bets', $data);
        $imageLogo = '<img src="' . public_path('icon.png') . '" width="70px" style="float: right;"/>';
        $header = '<table width="100%"><tr><td style="padding-left:10px;">
            <span style="font-size: 16px; font-weight: bold;"> PT PRALON</span><br>
            <span style="font-size:9px;">Synergy Building #08-08 Tangerang 15143 - Indonesia +62 21 304 38808</span>
            </td><td style="width:33%"></td><td style="width: 50px; text-align:right;">' . $imageLogo . '</td></tr></table><hr>';
        $footer = '<hr><table width="100%" style="font-size: 8px;margin-top:-5px"><tr>
            <td width="60%" align="left"><b>Disclaimer</b><br>this document is strictly private, confidential and personal to recipients and should not be copied, distributed or reproduced in whole or in part, not passed to any third party.</td>
            <td width="30%" align="center">05/QC/12-2004.Rev-02</td>
            <td width="10%" style="text-align: right;"> {PAGENO}</td></tr></table>';

        $mpdf = new PDF(['tempDir' => storage_path('app/mpdf')]);
        $mpdf->SetHTMLHeader($header);
        $mpdf->SetHTMLFooter($footer);
        $mpdf->AddPage('L', '', '', '', '', 2, 2, 18, 18, 2, 0); // landscape: kolom entry lebar
        $mpdf->WriteHTML($cetak);
        while (ob_get_level()) { ob_end_clean(); }
        $mpdf->Output('LIMS_Inspection_BETS_' . str_replace('/', '_', $detail_code) . '_' . date('Ymd_Hi') . '.pdf', 'I');
    }
```

Route: `Route::get('exportInspectionGoodBets/{id}','App\Http\Controllers\Transaction\Inspection\GoodsController@exportInspectionGoodBets');`

`report-progress.blade.php` — tambah `<option value="3">PDF Bell End / TS End</option>`.

`goods.js:581-587` — tambah cabang:

```javascript
        } else if (type == 3) {
            window.open(`exportInspectionGoodBets/${detail_code}`, '_blank');
        } else {
```

- [ ] **Step 4: Blade report**

`report_inspection_goods_bets.blade.php` — struktur (pakai class CSS `.table-stepper` seperti report goods; salin `<style>` dari `report_inspection_goods.blade.php:449-535`):

```html
@php use App\Helper\BetsSpec; @endphp
<!DOCTYPE html>
<html>
<head><title>Bell End / TS End Inspection Sheet</title></head>
<body>
    <h3 style="text-align:center;font-size:13px">BELL END / TS END INSPECTION SHEET</h3>
    <table class="table" style="font-size:10px">
        <tr>
            <td>Date of Inspection : {{ \Carbon\Carbon::parse($detail->created_at)->format('d F Y') }}</td>
            <td>Shift : {{ $detail->shift }}</td>
            <td>No : {{ $detail->detail_inspection_code }}</td>
            <td>Location : {{ $headers->locationRelation->name ?? '' }}</td>
        </tr>
    </table>

    @foreach ([['BELL END', $be], ['TS END', $ts]] as [$blockTitle, $entries])
        @if (count($entries))
            <h4 style="font-size:11px;margin-bottom:2px">{{ $blockTitle }}</h4>
            @foreach ($entries->chunk(4) as $chunk)
                <table class="table-stepper" style="margin-bottom:8px">
                    <tr>
                        <th style="width:16%">{{ $blockTitle }} SIZE PIPE</th>
                        @foreach ($chunk as $entry)
                            <th colspan="3">{{ trim(($entry->productRelation->seri ?? '') . ' Ø ' . ($entry->productRelation->ukuran ?? '')) }}<br>
                                <small>{{ $entry->productRelation->marking ?? '' }}</small></th>
                        @endforeach
                    </tr>
                    <tr>
                        <td>NO MACHINE</td>
                        @foreach ($chunk as $entry)
                            <td colspan="3" style="text-align:center">{{ $entry->machineRelation->no_machine ?? '' }}</td>
                        @endforeach
                    </tr>
                    @foreach (BetsSpec::paramLabels((int) $chunk->first()->type) as $param => $label)
                        <tr>
                            <td rowspan="{{ $param === 'p3' ? 2 : 3 }}">{{ $label }}</td>
                            @foreach ($chunk as $entry)
                                <td colspan="3" style="text-align:center">SPEC:
                                    {{ $entry->{$param . '_min'} !== null ? $entry->{$param . '_min'} . ' - ' . $entry->{$param . '_max'} : '-' }}</td>
                            @endforeach
                        </tr>
                        @foreach ($param === 'p3' ? [['']] : [['_r1_', '1 (mm)'], ['_r2_', '2 (mm)']] as $rowDef)
                            <tr>
                                @foreach ($chunk as $entry)
                                    @for ($i = 1; $i <= 3; $i++)
                                        @php
                                            $field = $param === 'p3' ? 'p3_' . $i : $param . $rowDef[0] . $i;
                                            $value = $entry->{$field};
                                            $out = BetsSpec::isOutOfSpec($entry->{$param . '_min'}, $entry->{$param . '_max'}, $value);
                                        @endphp
                                        <td style="text-align:center;{{ $out ? 'color:#dc3545;font-weight:bold;' : '' }}">{{ $value ?? '-' }}</td>
                                    @endfor
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                    <tr>
                        <td>LENGTH OF PIPE (meter)</td>
                        @foreach ($chunk as $entry)
                            <td colspan="3" style="text-align:center">{{ $entry->length_of_pipe ?? '-' }}</td>
                        @endforeach
                    </tr>
                </table>
            @endforeach
            <b class="remark">Remark :</b>
            <ul class="a">
                @foreach ($entries as $entry)
                    @if ($entry->remark)
                        <li>{{ $entry->machineRelation->no_machine ?? '' }} : {{ $entry->remark }}</li>
                    @endif
                @endforeach
            </ul>
        @endif
    @endforeach

    {{-- blok tanda tangan: salin APA ADANYA dari report_inspection_goods.blade.php:384-446
         (tabel #approval_remark: Factory Manager / Kabag QC / Karu Inspector / Inspector),
         dengan $data[0] diganti ($be->first() ?? $ts->first()) untuk kolom Inspector. --}}
</body>
</html>
<style>/* salin style dari report_inspection_goods.blade.php:449-535 */</style>
```

Catatan: baris rowspan p3 = 2 (SPEC + 1 baris nilai), p1/p2 = 3 (SPEC + 2 baris). `$chunk` berisi entry se-type sehingga `paramLabels` cukup dibaca dari entry pertama.

- [ ] **Step 5: Jalankan test + verifikasi visual**

Run: `php artisan test --filter=test_bets_report_pdf_streams` → PASS. Lalu buka PDF-nya di browser lokal (login → export opsi 3): blok BE di atas, TS di bawah, out-of-spec merah, kolom tanda tangan sesuai approval chain.

- [ ] **Step 6: Commit**

```bash
git add resources/views/report/inspection/report_inspection_goods_bets.blade.php app/Http/Controllers/Transaction/Inspection/GoodsController.php routes/web.php resources/views/transaction/inspection/goods/modal/report-progress.blade.php public/lims/transaction/inspection/goods.js tests/Feature/InspectionGoodsBetsTest.php
git commit -m "feat(goods): report PDF Bell End / TS End per shift"
```

---

### Task 9: Rekap bulanan BE/TS (Excel, meniru sheet RESUME)

**Files:**
- Create: `app/Exports/Transaction/Inspection/InspectionGoodsBetsResumeExport.php`
- Modify: `app/Http/Controllers/Transaction/Inspection/GoodsController.php` — method `exportInspectionGoodBetsResume`
- Modify: `routes/web.php`
- Modify: `resources/views/transaction/inspection/goods/goods-index.blade.php` — tombol + modal `#betsResumeModal`
- Modify: `public/lims/transaction/inspection/goods.js`
- Test: tambah method smoke di `tests/Feature/InspectionGoodsBetsTest.php`

**Interfaces:**
- Consumes: `NativeReportExport` (`row/merge/bold/border/center/fill/colWidth`), scoping `transactionScope()` seperti `getInspectionGoods:115-121`.
- Produces: `GET exportInspectionGoodBetsResume?month=YYYY-MM&office=<id|kosong>` → download xlsx; satu baris per entry; grup kolom BELL END dan TS END berdampingan (baris mengisi grup sesuai type-nya, grup lain kosong) meniru sheet RESUME.

- [ ] **Step 1: Tulis failing smoke test**

```php
    public function test_bets_resume_excel_downloads()
    {
        [$approvalHeader, , $creator] = $this->fixtures();
        $this->actingAs($creator);
        $this->get('exportInspectionGoodBetsResume?month=' . date('Y-m'))->assertOk();
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal** — FAIL (404).

- [ ] **Step 3: Implementasi export class**

```php
<?php

namespace App\Exports\Transaction\Inspection;

use App\Helper\BetsSpec;

/**
 * Rekap bulanan Bell End / TS End meniru sheet RESUME QC: satu baris per
 * entry; kolom BELL END dan TS END berdampingan, baris hanya mengisi grup
 * sesuai type-nya. Actual = rata-rata titik terisi per baris ukur.
 */
class InspectionGoodsBetsResumeExport extends NativeReportExport
{
    private $entries;
    private $monthLabel;

    public function __construct($entries, string $monthLabel)
    {
        $this->entries = $entries;
        $this->monthLabel = $monthLabel;
    }

    public function title(): string { return 'RESUME BE-TS ' . $this->monthLabel; }

    private function avg($entry, array $fields): string
    {
        $values = [];
        foreach ($fields as $f) {
            if ($entry->{$f} !== null && $entry->{$f} !== '') {
                $values[] = (float) $entry->{$f};
            }
        }

        return $values ? (string) round(array_sum($values) / count($values), 2) : '';
    }

    private function spec($entry, string $param): string
    {
        return $entry->{$param . '_min'} !== null
            ? $entry->{$param . '_min'} . ' - ' . $entry->{$param . '_max'} : '';
    }

    protected function build(): void
    {
        $r = $this->row(['RESUME BELL END / TS END — ' . $this->monthLabel]);
        $this->merge("A{$r}:Z{$r}"); $this->bold("A{$r}:A{$r}"); $this->center("A{$r}:A{$r}");
        $this->row([]);

        $r = $this->row(['', '', '', '', '', 'BELL END', '', '', '', '', '', '', '', '', 'TS END']);
        $this->merge("F{$r}:N{$r}"); $this->merge("O{$r}:X{$r}");
        $this->bold("A{$r}:Z{$r}"); $this->center("A{$r}:Z{$r}"); $this->fill("F{$r}:X{$r}");
        $head = $this->row([
            'No', 'No Laporan', 'Tanggal', 'Shift', 'Size / Machine',
            'D Spec', 'D Act 1', 'D Act 2', 'EXP Spec', 'EXP Act 1', 'EXP Act 2', 'E Spec', 'E Act', 'Length',
            'd1 Spec', 'd1 Act 1', 'd1 Act 2', 'd2 Spec', 'd2 Act 1', 'd2 Act 2', 'L Spec', 'L Act', 'Length', 'Keterangan',
            'Inspector', '',
        ]);
        $this->bold("A{$head}:Z{$head}"); $this->center("A{$head}:Z{$head}"); $this->fill("A{$head}:Z{$head}");

        $no = 1;
        foreach ($this->entries as $entry) {
            $isBe = (int) $entry->type === BetsSpec::TYPE_BE;
            $size = trim(($entry->productRelation->seri ?? '') . ' Ø ' . ($entry->productRelation->ukuran ?? ''))
                . ' / ' . ($entry->machineRelation->no_machine ?? '');
            $be = $isBe ? [
                $this->spec($entry, 'p1'), $this->avg($entry, ['p1_r1_1', 'p1_r1_2', 'p1_r1_3']), $this->avg($entry, ['p1_r2_1', 'p1_r2_2', 'p1_r2_3']),
                $this->spec($entry, 'p2'), $this->avg($entry, ['p2_r1_1', 'p2_r1_2', 'p2_r1_3']), $this->avg($entry, ['p2_r2_1', 'p2_r2_2', 'p2_r2_3']),
                $this->spec($entry, 'p3'), $this->avg($entry, ['p3_1', 'p3_2', 'p3_3']), $entry->length_of_pipe,
            ] : ['', '', '', '', '', '', '', '', ''];
            $ts = !$isBe ? [
                $this->spec($entry, 'p1'), $this->avg($entry, ['p1_r1_1', 'p1_r1_2', 'p1_r1_3']), $this->avg($entry, ['p1_r2_1', 'p1_r2_2', 'p1_r2_3']),
                $this->spec($entry, 'p2'), $this->avg($entry, ['p2_r1_1', 'p2_r1_2', 'p2_r1_3']), $this->avg($entry, ['p2_r2_1', 'p2_r2_2', 'p2_r2_3']),
                $this->spec($entry, 'p3'), $this->avg($entry, ['p3_1', 'p3_2', 'p3_3']), $entry->length_of_pipe,
            ] : ['', '', '', '', '', '', '', '', ''];

            $r = $this->row(array_merge(
                [$no++, $entry->inspection_detail, \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y'), $entry->shift, $size],
                $be, $ts,
                [$entry->remark, $entry->inspectorRelation->name ?? ''],
            ));
            $this->border("A{$r}:Z{$r}");
        }

        $this->colWidth('B', 16); $this->colWidth('E', 28); $this->colWidth('X', 24); $this->colWidth('Y', 18);
    }
}
```

Catatan konsistensi kolom: 5 kolom identitas (A..E) + 9 BE (F..N) + 9 TS (O..W) + Keterangan (X) + Inspector (Y) = **25 kolom, A..Y**. Sesuaikan code block di atas saat implementasi: header `$head` 25 sel (buang sel kosong trailing), merge grup `F..N` dan `O..W`, dan SEMUA range `A..Z` diganti `A..Y`.

- [ ] **Step 4: Controller + route + UI**

Controller:

```php
    function exportInspectionGoodBetsResume(Request $request) {
        $request->validate(['month' => 'required|date_format:Y-m']);
        $start = $request->month . '-01 00:00:00';
        $end = date('Y-m-t 23:59:59', strtotime($start));

        $query = InspectionGoodsBets::with(['productRelation', 'machineRelation', 'inspectorRelation', 'headerRelation'])
            ->whereBetween('created_at', [$start, $end]);

        $user = auth()->user();
        $scope = $user->transactionScope();
        if ($scope === 'location') {
            $query->whereHas('headerRelation', function ($q) use ($user) { $q->where('location_id', $user->kode_kantor); });
        } elseif ($scope === 'own') {
            $query->where('user_id', $user->id);
        } elseif ($request->office) {
            $query->whereHas('headerRelation', function ($q) use ($request) { $q->where('location_id', $request->office); });
        }

        $entries = $query->orderBy('created_at')->get();
        $filename = 'LIMS_Resume_BETS_' . $request->month . '_' . date('Ymd_Hi') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\Transaction\Inspection\InspectionGoodsBetsResumeExport($entries, $request->month),
            $filename
        );
    }
```

Route: `Route::get('exportInspectionGoodBetsResume','App\Http\Controllers\Transaction\Inspection\GoodsController@exportInspectionGoodBetsResume');`

`goods-index.blade.php` — di sebelah tombol filter/add header (`:65` area):

```html
<button id="btn_bets_resume" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#betsResumeModal" title="Resume BE/TS Bulanan">
    <i class="fa-solid fa-file-excel"></i> Resume BE/TS
</button>
```

dan modal (taruh bersama include modal lain):

```html
<div class="modal fade" id="betsResumeModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-mainCore"><b style="font-size: 12px">Resume Bell End / TS End</b>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body p-0">
                <div class="row mx-2">
                    <div class="col-4 mt-2"><p>Bulan</p></div>
                    <div class="col-8"><input type="month" id="bets_resume_month" class="form-control" value="{{ date('Y-m') }}"></div>
                    <div class="col-4 mt-2"><p>Office</p></div>
                    <div class="col-8"><select id="bets_resume_office" class="form-control"></select></div>
                </div>
                <div class="row mx-2 mb-2 d-flex justify-content-end">
                    <button id="btn_export_bets_resume" type="button" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>
```

`goods.js`:

```javascript
    getCallbackNoSwal('getLocation', null, function (response) {
        var options = '<option value="">* - All Office</option>'
        $.each(response.data, function (i, location) {
            options += '<option value="' + location.id + '">' + escapeHtml(location.name) + '</option>'
        })
        $('#bets_resume_office').html(options)
    })
    $('#btn_export_bets_resume').on('click', function () {
        var month = $('#bets_resume_month').val()
        if (!month) { toastr['warning']('Pilih bulan dulu'); return }
        window.open('exportInspectionGoodBetsResume?month=' + month + '&office=' + ($('#bets_resume_office').val() || ''), '_blank')
        $('#betsResumeModal').modal('hide')
    })
```

- [ ] **Step 5: Jalankan test + verifikasi file**

Run: `php artisan test --filter=test_bets_resume_excel_downloads` → PASS. Download manual dari UI dan buka file: header grup BE/TS benar, baris entry mengisi grup yang tepat, rata-rata masuk akal.

- [ ] **Step 6: Commit**

```bash
git add app/Exports/Transaction/Inspection/InspectionGoodsBetsResumeExport.php app/Http/Controllers/Transaction/Inspection/GoodsController.php routes/web.php resources/views/transaction/inspection/goods/goods-index.blade.php public/lims/transaction/inspection/goods.js tests/Feature/InspectionGoodsBetsTest.php
git commit -m "feat(goods): rekap bulanan Excel Bell End / TS End"
```

---

### Task 10: Regresi penuh + checklist uji manual lokal

**Files:**
- Tidak ada file baru; perbaikan kecil bila ada temuan.

- [ ] **Step 1: Seluruh suite**

Run: `php artisan test`
Expected: PASS semua (termasuk `InspectionGoodsWorkflowTest` — bukti alur pipa tidak berubah).

- [ ] **Step 2: Checklist uji manual end-to-end di lokal**

1. Master: edit produk → isi spec BE/TS dari form; upload format baru → kolom terisi; download format xlsx & csv memuat kolom baru.
2. Seeder sudah jalan; catat daftar jenis yang tidak match untuk dilaporkan.
3. Transaksi: buat header → shift 1 → Add Progress tipe Pipa (regresi: persis seperti sebelumnya) → tipe Bell End (spec tampil, merah saat out-of-spec) → tipe TS End.
4. Detail modal: blok BE/TS tampil; edit dengan reason; history bertambah.
5. Lock shift yang hanya berisi BE/TS → bisa; setelah lock: add/edit ditolak; approve full chain → Complete; reject → terbuka lagi.
6. Report: export opsi 1/2 (pipa, regresi) dan opsi 3 (PDF BE/TS); Resume BE/TS bulanan.
7. Filter & scope: user non-GM hanya lihat lokasinya di resume.

- [ ] **Step 3: Laporkan ke user**

Ringkas hasil + daftar jenis PERUMUSAN yang tidak ketemu di master (keputusan QC: tambah master atau abaikan). **Tunggu persetujuan user sebelum menyentuh server.**
