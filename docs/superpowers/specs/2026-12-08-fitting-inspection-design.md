# Desain: Inspeksi Fitting di Modul Inspection Goods

Tanggal: 8 Desember 2026
Status: disetujui user (lisan), siap dibuat rencana implementasi

## 1. Latar belakang

Masukan QC poin #6 ("inspeksi BE/TS **dan fitting**") baru dikerjakan separuh.
Bell End / TS End selesai 30 November 2026 karena QC mengirim sheet `PERUMUSAN`
berisi spesifikasi min/toleransi/max per ukuran. Bagian **fitting** berhenti
karena belum ada datanya.

Dropdown "Tipe Inspeksi" di `resources/views/transaction/inspection/goods/modal/add-inspection_sub_detail.blade.php:30`
sampai sekarang hanya berisi `Pipa` / `Bell End` (1) / `TS End` (2) — tidak ada
Fitting. Kata "fitting" di repo hanya muncul di Resales Goods
(`modal/add-header.blade.php:46-47`) sebagai *kategori produk* barang dagang,
bukan tipe inspeksi produksi. Form pipa juga pipa-sentris (`length_of_pipe`,
`angle_pipe_of_spigot` wajib), jadi fitting tidak bisa nebeng jalur pipa.

Data sumber sudah diterima: `FITTING 2026.xlsx` dan `ALL BELL BEND 90.xlsx`.

## 2. Temuan dari file Excel QC

### `FITTING 2026.xlsx` — 85 sheet, satu per jenis fitting

Struktur seragam per sheet:

```
NO | TANGGAL | PRODUK | SIZE | JUMLAH | STANDARD | NO PP | CUSTOMER | <simbol dimensi...> | KETERANGAN
```

Satu entry = 1 nomor + **5 baris pengukuran**.

Simbol dimensi **berbeda per jenis**, 3 sampai 12 kolom:

| Jenis | Simbol |
|---|---|
| TS CAP, BELL CAP, BELL REPAIR | D, L, t |
| TS SOCKET, BELL SOCKET | D, L, Z, t |
| ALL BELL BEND 90/45/22,5/11,25 | D, Z, L, t, R |
| BELL BEND 90/45 | D, Z, L1, L2, t, R |
| FLANGE BELL END, FLANGE SPIGOT, FLANGE SOCKET | D, L, CF, DF, d x n, T, t |
| DRESSER JOINT | D, D1, D2, C, d, d x n, t, t1, L |
| ALL FLANGE BEND 90/45/22,5/11,25 | C, D, d, Z, L, d x n, T, t, R |
| ALL FLANGE TEE FLANGE BRANCH | D, d, L, H, CF, cf, DF, df, d x n, d1 x n1, t, t1 |
| CLAMP SADDLE MALEABLE | A, B, D, H |

Volume terhitung: **85 jenis, 463 simbol, 308 kombinasi jenis x ukuran,
869 entry historis**. Baris spec yang perlu diisi QC ≈ **1.700**
(min/toleransi/max per baris).

### `ALL BELL BEND 90.xlsx` — sheet `IR MATERIAL` = template form cetak

Judul INSPECTION REPORT; identitas TANGGAL / PRODUK / SUPPLIER / PRODUSEN /
MEREK; blok HASIL PENGUKURAN dengan baris SIMBOL (D, L, Z, T) dan nomor
pengukuran; No PP; KETERANGAN; empat tanda tangan FACTORY MANAGER /
KABAG QUALITY CONTROL / KARU INSPECTION / INSPECTOR; kode form
`01/QC/12.1999 Rev.00`.

### Yang TIDAK ada di kedua file

**Tidak ada tabel spesifikasi/toleransi.** Sheet per jenis murni catatan hasil
ukur. Di template `INSPECTION REPORT` baris SPESIFIKASI diisi tangan
(`2000 ± 0.5`). Jadi tidak ada padanan sheet `PERUMUSAN` seperti BE/TS.

## 3. Keputusan desain

| # | Keputusan | Pilihan |
|---|---|---|
| 1 | Penempatan | Opsi ke-4 dropdown "Tipe Inspeksi" di Goods; ikut header shift & chain approval yang ada (pola BE/TS) |
| 2 | Model data jenis & simbol | Master Jenis Fitting + simbol dinamis, di-seed dari `FITTING 2026.xlsx`. BUKAN kolom generik p1..p20 (simbol sampai 12 dan jenis baru tidak boleh butuh ubah kode) |
| 3 | Spesifikasi | Master spec per jenis x ukuran x simbol; entry **wajib** punya spec di master |
| 4 | Master | CRUD lengkap + import Excel/CSV + log perubahan per-field |

Konsekuensi keputusan 3: fitur entry tidak bisa dipakai sampai master spec
terisi. Karena itu pekerjaan dipecah dua tahap dan Tahap 1 sekalian menjadi
alat QC mengisi spec (template terisi + import).

Asumsi yang diambil tanpa menunggu QC:
- Jumlah pengukuran default **5** per entry, disimpan sebagai
  `measurement_count` per jenis sehingga bisa diubah tanpa ubah kode.
- Satuan default **mm** per simbol, bisa diubah per simbol.
- `machine_id` opsional untuk fitting (di Excel QC tidak ada kolom mesin,
  sedangkan BE/TS wajib mesin).

## 4. Model data

### 4.1 Master (Tahap 1)

`master_fittings`
- `id`, `code` (unik, slug dari nama sheet), `name`, `measurement_count`
  (default 5), `status` (1 aktif / 0 nonaktif), `user_id`, timestamps.
- Seed: 85 jenis dari nama sheet. Sheet `Sheet1`, `KOSONG`,
  `INSPECTION REPORT` dilewati (template/kosong).
- Jebakan seeder: header tiap sheet tidak seragam ejaannya — `TANGAL`
  (sheet `SADLE BELL BRANCH 2026`), `STANDAR` / `STANDART`, `NO.PP`, dan
  `OPERATOR` menggantikan `CUSTOMER` (sheet `FLANGE SOCKET`). Beberapa sheet
  tidak punya kolom `NO PP`/`CUSTOMER` sama sekali, dan `DV ELBOW 45` punya
  dua kolom standard (`STANDARD` dan `STANDART`). Pendeteksi kolom simbol harus
  memakai daftar sinonim, bukan pencocokan tepat, dan melaporkan sheet yang
  gagal dikenali alih-alih melewatinya diam-diam.

`master_fitting_symbols`
- `id`, `fitting_id`, `symbol` (`D`, `L1`, `d x n`), `order`, `uom`
  (default `mm`), `status`, timestamps.
- Unik: (`fitting_id`, `symbol`).
- Seed: 463 baris, urutan mengikuti urutan kolom di sheet.

`master_fitting_sizes`
- `id`, `fitting_id`, `size` (string, disimpan uppercase: `63`, `8 X 6`,
  `160 X 6"`), `status`, timestamps.
- Unik: (`fitting_id`, `size`).
- Seed: 308 ukuran yang pernah muncul di kolom SIZE.
- Dipisah dari tabel spec supaya ukuran bisa jadi dropdown di transaksi dan
  rename ukuran tidak memutus spec-nya.

`master_fitting_specs`
- `id`, `size_id`, `symbol_id`, `min`, `toleransi`, `max`, `user_id`,
  timestamps.
- Unik: (`size_id`, `symbol_id`).
- Seed: baris dibuat untuk tiap kombinasi ukuran x simbol (≈1.700) dengan
  nilai **kosong**; QC yang mengisi.

`master_fitting_logs` — audit per-field
- `id`, `fitting_id`, `target_type` (`fitting` | `symbol` | `size` | `spec`),
  `target_id`, `target_label` (mis. `TS SOCKET > 63 > D`), `action`
  (`create` | `update` | `delete` | `import`), `field`, `old_value`,
  `new_value`, `user_id`, `created_at`.
- Satu baris per field yang berubah, bukan salinan seluruh baris seperti
  `log_master_product`.

### 4.2 Transaksi (Tahap 2)

`inspection_goods_fittings`
- `id`, `inspection_header`, `inspection_detail`, `inspection_sub_detail`,
  `shift`, `fitting_id`, `size_id`, `jenis_snapshot`, `size_snapshot`,
  `qty`, `standard`, `no_pp`, `customer`, `inspector`, `time`,
  `machine_id` (nullable), `remark`, `status` (default 0), `user_id`,
  timestamps.

`inspection_goods_fitting_values`
- `id`, `fitting_entry_id`, `symbol_id`, `symbol_snapshot`, `order_snapshot`,
  `uom_snapshot`, `min_snapshot`, `toleransi_snapshot`, `max_snapshot`,
  `sample_no` (1..`measurement_count`), `value` (float, nullable),
  timestamps.
- Unik: (`fitting_entry_id`, `symbol_id`, `sample_no`).

`inspection_goods_fittings_logs`
- Salinan entry + `reason` (wajib) + `user_id` + `created_at`, pola
  `inspection_goods_bets_logs`.

Snapshot spec & label per entry wajib: koreksi master besok tidak boleh
mengubah penilaian entry lama. Pola ini sudah dipakai BE/TS dan Laboratory
(`is_required_snapshot`, `measurement_count` snapshot).

## 5. Modul master (Tahap 1)

Menu **Master > Fitting**.

- Daftar jenis: datatable (search, filter status), aksi tambah/ubah/nonaktif.
- Detail jenis: tiga panel — **Simbol** (tambah/ubah/urutkan/hapus, uom),
  **Ukuran** (tambah/ubah/nonaktif), **Spesifikasi** (grid: baris = ukuran,
  kolom = simbol x min/toleransi/max, bisa diedit langsung).
- Hapus pakai guard: jenis / ukuran / simbol yang sudah terpakai transaksi
  hanya bisa dinonaktifkan. Yang belum terpakai boleh dihapus.
- Panel **Riwayat**: tabel log (target, aksi, field, sebelum → sesudah, oleh,
  kapan), filter per jenis dan rentang tanggal.

### Service tunggal penulis master

`App\Services\FittingMasterWriter` — satu-satunya pintu tulis ke empat tabel
master. Dipakai controller CRUD maupun importer, sehingga tidak ada jalur yang
bisa melewati pencatatan log. Tanggung jawabnya: diff nilai lama vs baru,
tulis perubahan, tulis log per field, semuanya di dalam satu transaksi DB.

### Import Excel/CSV

Format panjang (satu baris per simbol), bukan satu kolom per simbol, karena ada
jenis bersimbol 12:

```
jenis | ukuran | simbol | min | toleransi | max
TS SOCKET | 63 | D | 63.0 | 0.3 | 63.3
TS SOCKET | 63 | L | 124 | 3 | 127
```

- **Download template terisi**: di-generate dari data seed — 85 jenis x ukuran
  historis x simbolnya (≈1.700 baris) dengan min/toleransi/max kosong. QC
  tinggal mengetik angka.
- **Upsert**, bukan delete-then-create. (`UploadMasterProduct` yang
  delete-then-create pernah menghapus nilai BE/TS hanya karena kolomnya absen
  di file — jebakan itu tidak diulang.)
- **Pratinjau sebelum simpan**: jumlah baris baru / diubah / dilewati +
  daftar baris bermasalah (jenis atau simbol tak dikenal, angka tak valid,
  `min > max`, toleransi negatif). Penulisan baru jalan setelah dikonfirmasi.
- Baris yang menyebut jenis/simbol belum ada: default **ditolak** dengan pesan
  jelas (bukan dibuat otomatis), supaya salah ketik tidak melahirkan master
  baru. Membuat jenis/simbol baru dilakukan lewat CRUD.
- Semua perubahan dari import tercatat di log dengan `action = import`.

## 6. Transaksi (Tahap 2)

Dropdown Tipe Inspeksi jadi: `Pipa` (kosong) / `Bell End` (1) / `TS End` (2) /
**`Fitting` (3)**. Pilih Fitting → blok pipa dan blok BE/TS disembunyikan,
blok fitting tampil.

Form entry:

```
Jenis fitting : [TS SOCKET ▾]      <- master_fittings (status 1)
Ukuran        : [63 ▾]             <- master_fitting_sizes milik jenis itu,
                                      hanya yang spec-nya lengkap
Jumlah | Standard | No. PP | Customer
Inspector | Jam | Mesin (opsional)

            D           L          Z         t
SPEC    63.0-63.3   124-127    15-18    4.4-4.8    <- read-only dari master
1 .. 5  <input>     <input>    <input>  <input>    <- sebanyak measurement_count
Keterangan
```

Kolom dibangun dari master, jadi jenis bersimbol 12 tidak butuh ubah kode.
Nilai di luar batas ditandai merah saat diketik (JS), di modal detail, di PDF,
dan di Excel.

Ukuran tanpa spec lengkap tidak muncul di dropdown; pesannya mengarahkan ke
Master > Fitting (keputusan #3).

### Lock & approval

Ikut header shift Goods yang sudah ada (`inspection_type 3`, chain approval
shift). Tidak ada tipe approval baru. Shift boleh berisi fitting saja tanpa
progress pipa — jalur "bets-only" yang sudah ada (`response.detail == null`,
`.js-pipe-section`) diperluas menjadi "non-pipa" sehingga mencakup fitting.
Setelah lock, edit hanya lewat reject approver; modal edit fitting punya
`reason` wajib dan riwayatnya sendiri (pola `#editBetsModal`).

### Pemisahan controller

Fitting ditaruh di `GoodsFittingController` (transaksi) dan
`Master\FittingController` (master). `GoodsController.php` sudah 54 KB setelah
BE/TS numpuk di sana; menambah fitting ke file itu membuatnya makin sulit
dibaca dan diubah. Yang dipakai bersama (resolve header/shift, cek lock) tetap
dipanggil dari tempatnya sekarang, tanpa refactor GoodsController di luar
kebutuhan ini.

## 7. Report (Tahap 2)

1. **PDF per shift** — meniru form `IR MATERIAL`: judul INSPECTION REPORT,
   identitas (tanggal, produk, size, jumlah, standard, no PP, customer), blok
   HASIL PENGUKURAN bersimbol + baris SPEC, keterangan, empat tanda tangan
   (Factory Manager / Kabag QC / Karu Inspection / Inspector, diambil dari
   chain approval), kode form `01/QC/12.1999 Rev.00`.
2. **Excel per shift** — format lembar yang sama; out-of-spec latar merah muda
   (helper `fill` di `NativeReportExport`; tidak ada helper warna font).
3. **Resume bulanan** — meniru sheet per jenis di Excel QC: 1 entry = 5 baris
   pengukuran, kolom `NO｜TANGGAL｜PRODUK｜SIZE｜JUMLAH｜STANDARD｜NO PP｜
   CUSTOMER｜<simbol>｜KETERANGAN`, filter jenis + bulan + kantor. Tujuannya QC
   bisa berhenti memakai file Excel manual.
4. Tombol export yang ada (`data-haspipe` / `data-hasbets`) ditambah
   `data-hasfitting`; handler `#btn_export_progress` memilih endpoint sesuai
   isi shift. Shift tanpa entry fitting menjawab 404 ramah, bukan 500.

Excel pakai export native (`NativeReportExport`), bukan `FromView` — sesuai
infrastruktur report yang sudah ada.

## 8. Pengujian

Tahap 1 (master):
- CRUD jenis/simbol/ukuran/spec menulis log per field dengan nilai sebelum &
  sesudah serta `user_id` yang benar.
- Import upsert **tidak** menghapus spec yang tidak ikut di file.
- Import menolak `min > max`, angka tak valid, jenis/simbol tak dikenal, dan
  melaporkan nomor barisnya.
- Pratinjau tidak menulis apa pun ke DB.
- Guard hapus: jenis terpakai transaksi tidak bisa dihapus.
- Seeder idempoten (dijalankan dua kali tidak menduplikasi).

Tahap 2 (transaksi & report):
- Spec ter-snapshot per entry; ubah master setelah entry tidak mengubah
  penilaian entry itu.
- Deteksi out-of-spec benar di batas (tepat di `min`/`max` = masuk).
- Shift berisi fitting saja bisa di-lock, muncul di inbox approval, dan bisa
  di-approve sampai akhir chain.
- Reject membuka lock fitting; edit setelah reject tercatat di log beserta
  `reason`.
- Tiga endpoint report balas 200 untuk shift berisi fitting, dan 404 ramah
  untuk shift tanpa fitting.
- Jenis bersimbol 12 (ALL FLANGE TEE FLANGE BRANCH) ter-render benar di form,
  PDF, dan Excel.

Fixture: ApprovalHeader `type 3` shift 1-3 loc 1 sudah ada permanen di DB dev
sejak 30 November 2026; tanpa itu feature test goods skip diam-diam.

## 9. Di luar lingkup

- **Migrasi 869 entry historis** dari Excel ke database. Tanggal dan nama
  produk tidak konsisten (`46205`, `TS SOCKETT`, `TS SOCKET 2025`), tidak ada
  shift/header, jadi tidak bisa masuk struktur transaksi tanpa dibersihkan QC
  lebih dulu. Excel tetap dipakai sebagai sumber seed master saja.
- Mengisi angka spec. Itu pekerjaan QC lewat import/CRUD.
- Refactor `GoodsController` di luar yang dibutuhkan fitur ini.
- Menyatukan fitting dengan kategori fitting di Resales Goods — beda konteks
  (barang dagang vendor vs produksi sendiri).

## 9b. Koreksi angka & temuan saat implementasi Tahap 1 (8 Des 2026)

Angka di bagian 2 berasal dari survei awal yang melewatkan sheet dengan
ejaan header menyimpang. Hasil ekstraksi final: **98 jenis, 535 simbol,
341 kombinasi jenis x ukuran, 1.835 baris spesifikasi** yang perlu diisi QC.

Dua temuan yang mengubah rancangan:

1. **Huruf besar dan kecil adalah dimensi berbeda.** `D` (diameter luar) vs
   `d` (diameter dalam), `T` (tebal badan) vs `t` (tebal socket). Collation
   default MySQL menyamakan keduanya pada indeks unik, dan itu menelan 61 dari
   535 simbol tanpa pesan apa pun. Kolom `master_fitting_symbols.symbol`
   karena itu memakai `utf8mb4_bin`, dan pencocokan simbol saat import
   dilakukan persis huruf besar-kecilnya. Pertanyaan terbuka #2 di bawah
   dengan demikian sudah terjawab oleh datanya sendiri — kecuali QC menyatakan
   sebaliknya, keduanya diperlakukan sebagai dimensi terpisah.
2. **Ada dua sheet bernama `DOUBLE NIPLE`** (beda spasi di belakang) dengan
   simbol berbeda: `D,d,L1,Z,L,T` (tanpa data) dan `D,D1,L,L1` (2 ukuran).
   Tidak digabung; yang kedua tercatat sebagai `DOUBLE NIPLE (2)`. QC perlu
   memutuskan mana yang dipakai.

## 10. Pertanyaan terbuka untuk QC

1. Ukuran fitting di Excel tiga gaya: `63`, `8 X 6`, `160 X 6"`, `2" X 63MM`.
   Apakah perlu dibakukan sebelum dipakai sebagai dropdown master?
2. Beberapa jenis punya simbol mirip tapi beda penulisan (`T` vs `t`,
   `L 1` vs `L1`, `d x n` vs `dXn`). Apakah `T` dan `t` memang dua dimensi
   berbeda (dinding badan vs dinding socket)? Seed akan mempertahankan keduanya
   apa adanya kecuali QC menyatakan sama.
3. Jenis duplikat: `DRESSER JOINT` dan `DRESSER JOIN`, `BELL BEND 90` dan
   `ALL BELL BEND 90` (simbolnya beda: ada `L` vs `L1`+`L2`). Dipertahankan
   sebagai dua jenis, atau digabung?
4. Kolom `KEMASAN` / `SERTIFIKAT` di template INSPECTION REPORT tidak ada di
   sheet per jenis — perlu dicatat per entry fitting atau tidak?
5. Apakah fitting perlu dicatat per mesin (sekarang dibuat opsional)?

## 11. Tahapan

**Tahap 1 — Master Fitting**: migrasi, model, seeder dari `FITTING 2026.xlsx`,
`FittingMasterWriter` + log, CRUD, import + pratinjau + template terisi, test.
Hasil: QC bisa mulai mengisi spec.

**Tahap 2 — Transaksi & report**: opsi dropdown, form entry, snapshot,
lock/approval non-pipa, modal detail & edit, tiga report, test.

Tahap 2 butuh sebagian spec sudah terisi untuk diuji dengan data nyata, tapi
pengembangannya tidak harus menunggu master penuh.
