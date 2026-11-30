# Desain: Inspeksi Bell End / TS End (BE/TS) di Transaksi Inspection Goods

Tanggal: 30 November 2026
Sumber kebutuhan: dokumen QC `01 November 2026.xlsx` (form "BELL END / TS END INSPECTION SHEET", no. form `05/QC/12-2004.Rev-02`) — poin #6 (magenta) halaman QC Inspection Goods.
Status: disetujui user (sesi 30 Nov 2026). Uji di lokal dulu; naik ke server hanya setelah user menyatakan oke.

## 1. Latar belakang

Form Inspection Goods existing pipa-sentris (`length_of_pipe`, `angle_pipe_of_spigot`, wall thickness 8 titik, dst. required), sehingga hasil proses belling (Bell End) dan TS End tidak bisa diinspeksi. QC mengirim contoh form Excel berisi:

- **Sheet SHIFT 1/2/3** — satu lembar per shift; dua blok (Bell End & TS End), kolom per kombinasi produk+mesin.
  - Bell End: Diameter Depan (D) dan Expansi (EXP) masing-masing baris pengukuran "1" dan "2" × 3 titik; Panjang (E) 1 baris × 3 titik; Length of Pipe; Remarks per mesin.
  - TS End: Diameter Depan (d1) dan Diameter Belakang (d2) masing-masing baris 1 & 2 × 3 titik; Panjang (L) 1 baris × 3 titik; Length of Pipe; Remarks.
  - Tanda tangan: Factory Manager → Kabag QC → Ka Regu Inspeksi → Operator.
- **Sheet RESUME** — rekap bulanan, satu baris per laporan (spec + actual BE dan TS berdampingan).
- **Sheet PERUMUSAN** — master spec per JENIS × diameter nominal (S-6,3 / S-8 / S-10 / S-12,5 / S-16 / S-20 / KELAS-A / KELAS-B / TYPE-I..III / VP / VU / AW / D / C / AWLON; ±380 baris): nominal + toleransi → min/max untuk D, EXP, E (BE) dan d1, d2, L (TS). Spec di form shift diturunkan otomatis dari sini, tidak diketik manual.

## 2. Keputusan desain (sudah dikonfirmasi user)

1. **Nempel di transaksi Goods** — bukan modul terpisah. Satu header, 3 shift tetap, skema lock & approval per shift tidak berubah.
2. **Spec digabung ke `master_product` existing** — data PERUMUSAN dimasukkan ke master_product (match via `seri` + `ukuran`), bukan master baru.
3. **Pemicu**: pilihan "Tipe Inspeksi: Pipa / Bell End / TS End" di dalam popup add progress yang sudah ada. Pipa → form existing tanpa perubahan perilaku.
4. **Report**: PDF BE/TS per shift terpisah meniru layout sheet SHIFT (report pipa existing tidak disentuh) + rekap bulanan meniru sheet RESUME.
5. Jumlah titik ukur **fixed** sesuai form: 2 baris × 3 titik untuk parameter diameter, 1 × 3 untuk panjang.
6. Lock & approval **ikut shift existing** (`inspection_type=3`); tidak ada approval terpisah untuk BE/TS.
7. Rekap bulanan berbentuk **Excel native** (bukan PDF).
8. Semua migrasi **additive murni** (tambah kolom + tabel baru) — aman untuk DB produksi `.136`.

## 3. Master — perluasan `master_product`

Tambah 18 kolom spec, mengikuti pola `min_od` / `toleransi_od` / `max_od` yang sudah ada. Enam parameter, masing-masing `min_*`, `toleransi_*`, `max_*` (float nullable; avg tidak disimpan karena report hanya butuh min–max):

| Prefix kolom | Arti | Blok |
|---|---|---|
| `be_d` | Diameter Depan (D) | Bell End |
| `be_exp` | Diameter Expansi (EXP) | Bell End |
| `be_e` | Panjang (E) | Bell End |
| `ts_d1` | Diameter Depan (d1) | TS End |
| `ts_d2` | Diameter Belakang (d2) | TS End |
| `ts_l` | Panjang (L) | TS End |

Contoh: `min_be_d`, `toleransi_be_d`, `max_be_d`, … , `max_ts_l`.

Perubahan ikutan (pola yang sama dengan kolom OD/WT existing):
- `app/Imports/Master/UploadMasterProduct.php` — baca kolom baru.
- `app/Exports/MasterProductFormatExport.php` — header format xlsx/csv.
- Whitelist kolom di `MasterProductController`.
- Form add/edit master product + JS-nya.

**Pengisian data awal**: dari sheet PERUMUSAN digenerate file import yang di-match ke `master_product` via `seri` + `ukuran`; semua marking dengan seri+ukuran sama mendapat spec sama. Produk dengan spec BE kosong di PERUMUSAN (mis. Ø < 63 tidak punya blok Bell End) dibiarkan NULL — form transaksi menolak tipe BE untuk produk tanpa spec BE.

⚠️ **Harus diverifikasi saat implementasi di lokal**: apakah jenis `KELAS-A`, `KELAS-B`, `TYPE-I..III`, `VP`, `VU`, `AW`, `D`, `C`, `AWLON` memang muncul sebagai nilai `seri` di master_product. Baris PERUMUSAN yang tidak ketemu pasangannya di-skip dan dilaporkan ke user (jangan dibuat baris master_product baru secara diam-diam).

## 4. Transaksi

### 4.1 Popup add (`#addSubDetailInspection`)

- Di bagian atas form: radio/select **Tipe Inspeksi** — `Pipa` (default), `Bell End`, `TS End`.
- `Pipa` → seluruh form existing tampil & berperilaku persis seperti sekarang (termasuk validasi required-nya).
- `Bell End` / `TS End` → field set pipa disembunyikan (dan dikecualikan dari validasi), diganti:
  - Identitas: Produk (dropdown `getMasterProduct` yang sama, label `marking`), Mesin, Inspector, Length of Pipe (meter), Remark. Mengikuti field identitas existing.
  - Spec readonly: begitu produk dipilih, tampil min–max 3 parameter sesuai tipe (`be_d/be_exp/be_e` atau `ts_d1/ts_d2/ts_l`). Produk tanpa spec untuk tipe terpilih → ditolak dengan pesan jelas.
  - Input ukur 15 angka: parameter 1 & 2 → baris "1" dan "2" × 3 titik; parameter 3 (panjang) → 1 baris × 3 titik.
  - Nilai di luar min–max langsung ditandai merah di form (pola `specBounds`/highlight Resales di `helper.js`).
- Satu entry = satu kolom pada form QC (satu produk+mesin per shift). Boleh lebih dari satu entry BE dan/atau TS per shift.

### 4.2 Data: tabel baru `inspection_goods_bets`

Sibling `inspection_goods_sub_details` — tidak menumpang, supaya kolom pipa yang required tidak diganggu dan tidak ada percabangan senyap.

Kolom:
- `id`, `inspection_header`, `inspection_detail` (kode detail shift), `inspection_sub_detail` (kode entry, dari `nextSequentialCode`), `shift`, `type` (1=Bell End, 2=TS End), `product_id`, `machine_id`, `inspector`, `user_id`, `length_of_pipe`, `remark`, `status`, timestamps.
- Snapshot spec (kebal perubahan master): `p1_min`, `p1_max`, `p2_min`, `p2_max`, `p3_min`, `p3_max`.
- Nilai ukur 15 kolom: `p1_r1_1..3`, `p1_r2_1..3`, `p2_r1_1..3`, `p2_r2_1..3`, `p3_1..3` (float nullable — QC kadang mengosongkan baris, lihat EXSPANSI kosong di contoh).

Pemetaan label p1/p2/p3 per type (di blade/JS/report, bukan di DB):
- type 1 (BE): p1=D, p2=EXP, p3=E.
- type 2 (TS): p1=d1, p2=d2, p3=L.

### 4.3 Edit, log, tampilan

- Edit entry BE/TS wajib isi reason; perubahan ditulis ke tabel log mirror `inspection_goods_bets_logs` (+`creator`, `remark`) — pola `inspection_sub_detail_logs`.
- Edit/tambah ditolak jika shift sudah terkunci (`rejectIfShiftLocked`).
- Modal mapping (`#detailSubDetailInspection`) menampilkan entry BE/TS sebagai blok/tab sendiri di samping progress pipa.
- History BE/TS bisa dilihat dari modal history (dropdown entry, pola existing).

### 4.4 Lock & approval

Tidak ada perubahan skema: tombol lock shift existing mengunci progress pipa + entry BE/TS sekaligus; approval chain `inspection_type=3` jalan seperti biasa; reject approver membuka kembali seluruh shift (termasuk entry BE/TS). Shift boleh di-lock meski hanya berisi entry BE/TS (tanpa progress pipa) — flag `length` detail ikut di-set saat entry BE/TS pertama dibuat.

## 5. Report

### 5.1 PDF BE/TS per shift

- Opsi baru di modal export shift (`#reportProgressModal`, `#select_report`): "PDF Bell End / TS End".
- Route + method baru (pola `exportInspectionGoodProgress`): guard `canViewShift`, mPDF `tempDir => storage_path('app/mpdf')`, header PT Pralon + no. form `05/QC/12-2004.Rev-02`.
- Layout meniru sheet SHIFT: blok Bell End di atas, TS End di bawah; kolom per entry (size pipa + no mesin + OD); baris SPEC (min – max) lalu baris hasil ukur; nilai out-of-spec disorot; Length of Pipe; Remarks per mesin + catatan toleransi umum; blok tanda tangan diambil dari approval chain shift (bukan hardcode nama).
- Jika entry lebih banyak dari muatan satu baris halaman, kolom di-wrap ke baris blok berikutnya.
- Report pipa existing (`report_inspection_goods.blade.php`) tidak disentuh.

### 5.2 Rekap bulanan (Excel)

- Export dengan filter bulan + lokasi (menu/button di halaman Goods), menghasilkan Excel native (pola export existing, BUKAN FromView).
- Satu baris per entry, kolom mengikuti sheet RESUME: No, No Laporan (kode detail shift), Tanggal, Shift, Size, No Machine, OD, spec & actual per parameter (BE: D/EXP/E; TS: d1/d2/L — dua kelompok kolom berdampingan seperti RESUME), Length, Keterangan, Inspector.
- Scoping lokasi mengikuti aturan existing (`get-only_gm-inspection-goods` vs `kode_kantor`).

## 6. Testing & jalur rilis

- Feature test mengikuti pola `tests/Feature/InspectionGoodsWorkflowTest.php`: simpan entry BE & TS, validasi produk tanpa spec, snapshot spec, edit + log + reason, tolak edit saat terkunci, lock shift campuran, export PDF & rekap tidak error.
- Uji manual end-to-end di lokal oleh user. **Deploy ke server hanya setelah user menyatakan oke.** Urutan deploy mengikuti prosedur existing (git pull → `migrate --force` → clear cache → restart container); semua migrasi additive.

## 7. Di luar scope versi ini

- Wall thickness / inspection item pipa untuk entry BE/TS (form QC tidak memintanya).
- Perubahan apa pun pada form/report pipa existing.
- Approval chain terpisah untuk BE/TS.
- Master jenis baru di luar yang bisa di-match ke `seri`+`ukuran` existing (temuan mismatch dilaporkan dulu ke user/QC).
