# Skenario Uji LIMS Pralon

> Disusun 5 Nov 2026. Berdasarkan konfigurasi approval & user yang **aktif di DB produksi** (192.168.1.136, read-only).
> Login memakai **NIK** (bukan email).

## 0. Akun Uji & Password

**Password semua user uji: `pass12345`** — kecuali NIK **`100140`** yang memakai **`kokopolo123123`**.

| NIK | Nama | Role | Lokasi (kode_kantor) | Peran dalam uji |
|---|---|---|---|---|
| `100140` | Bagus S Oetomo | Super Admin | 1 — HO | Approver **step 1** hampir semua chain; scope `all` |
| `100119` | Wahyu Budiatmoko | Super Admin | 1 — HO | Approver step 2 (Material HO/CMG, Resales CMG) |
| `250216` | Vivensius | Super Admin | 1 — HO | Approver step akhir (Lab, Material HO, Goods CMG) |
| `100154` | Nadhira Tasya | Super Admin | 1 — HO | Approver step 1 Goods CMG shift 2 & 3 |
| `100132` | Irvan M Sindy | Super Admin | 1 — HO | Approver step 3 Resales CMG |
| `100106` | Januar Ichsan | User | 1 — HO | Operator/pembuat transaksi HO (scope `own`) |
| `210027` | Euis Nurmiasih | User | 2 — Cimanggis | Operator Cimanggis (scope `own`) |
| `300004` | Siti Imas Masitoh | User | 3 — Karawang | Operator Karawang (scope `own`) |

Lokasi (`work_order.master_kantor`): 1 = Kantor HO, 2 = Cimanggis (CMG), 3 = Karawang (KRW), 4 = Gudang T8.

**Prasyarat tambahan:** untuk menguji scope `location`, beri salah satu user uji permission `get-location-transaction` (role **Admin** id 5 sudah ada di tabel roles tapi belum ter-assign ke siapa pun). Tanpa itu hanya scope `all` (permission `get-only_gm-inspection-goods`) dan `own` yang bisa diuji.

## 1. Konfigurasi Approval Aktif (acuan skenario)

| Modul (type) | Lokasi | Shift | Chain (step 1 → akhir) |
|---|---|---|---|
| Laboratory (1) | HO | 1 | 100140 → 250216 |
| Material (2) | HO | 1 | 100140 → 100119 → 250216 ⚠️ **ada 2 konfigurasi identik** (`2/HO/2/II/26` & `1/HO/2/III/26`) |
| Material (2) | CMG | 1 | ⚠️ 2 konfigurasi beda: `3/CMG/2/XI/24` (100140 → 200015 → 300002) dan `1/CMG/2/II/26` (100140 → 100119) |
| Goods (3) | CMG | 1 | 100140 → 250216 → 100154 |
| Goods (3) | CMG | 2 | 100154 → 100140 → 250216 |
| Goods (3) | CMG | 3 | 100154 → 100140 → 250216 |
| Resales (4) | CMG | 1 | 100140 → 100119 → 100132 |

Makna status transaksi: **0** Draft · **1** In Progress · **2** Approval Progress (terkunci) · **3** Done · **4** Rejected/Revision (Lab & Material).

---

## 2. Skenario Autentikasi & Akses

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| AUTH-01 | Login valid | 100140 / `kokopolo123123` | Buka `/lims/`, isi NIK + password, submit | Redirect ke `/home`, dashboard tampil dengan inbox approval |
| AUTH-02 | Login password salah | 100106 / password acak | Submit login | Gagal, pesan error, tetap di halaman login |
| AUTH-03 | Login NIK tak terdaftar | NIK `999000` | Submit login | Gagal dengan pesan yang sama (tidak membocorkan NIK mana yang valid) |
| AUTH-04 | Akses URL tanpa login | — | Buka langsung URL list transaksi | Redirect ke login |
| AUTH-05 | Scope `all` | 100140 | Buka list tiap modul transaksi | Terlihat transaksi **semua lokasi** |
| AUTH-06 | Scope `own` | 100106 | Buka list transaksi | Hanya transaksi yang **dia buat sendiri**; punya user lain tidak muncul |
| AUTH-07 | Scope `own` — akses langsung record orang lain | 100106 | Buka URL detail transaksi milik 210027 (tebak/salin ID) | Ditolak (403/redirect), **bukan** data tampil |
| AUTH-08 | Scope `location` (butuh prasyarat permission) | user ber-`get-location-transaction` | Buka list transaksi | Hanya transaksi se-`kode_kantor`, lintas lokasi tidak muncul |
| AUTH-09 | Dashboard per role | 100140 vs 100106 | Bandingkan hero & chart dashboard | Angka 100140 = seluruh lokasi; 100106 = miliknya sendiri |

## 3. Skenario Laboratory (LAB)

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| LAB-01 | Buat draft | 100106 (HO, shift 1) | Buat transaksi lab, pilih produk/metode, simpan | Status 0 Draft; form parameter mengikuti konfigurasi master (product_method_parameters); standard/metode/spec ter-**snapshot** di header/detail |
| LAB-02 | Isi hasil & evaluasi | 100106 | Isi nilai numeric/bool/text tiap parameter | Agregasi AVG/MIN/MAX terhitung; evaluasi GOOD/NO_GOOD sesuai operator (>=, <=, =, BETWEEN) |
| LAB-03 | Submit ke approval | 100106 | Submit transaksi | Status → 2 (terkunci, tidak bisa diedit); muncul di inbox **100140** (step 1) |
| LAB-04 | Approve step 1 | 100140 | Approve dari inbox dashboard | History step 1 = approved; muncul di inbox **250216** |
| LAB-05 | Approve final | 250216 | Approve | Status → 3 Done; hilang dari semua inbox; PDF/laporan bisa digenerate |
| LAB-06 | Reject | 250216 (ulangi LAB-01–04 dgn transaksi baru) | Reject dengan alasan | Status → **4 Revision**; kembali bisa diedit; approval balik ke **step 1** (bukan step yang me-reject) |
| LAB-07 | Re-submit setelah revisi | 100106 | Perbaiki nilai, submit ulang | Lewat full chain lagi dari 100140 |
| LAB-08 | Snapshot kebal perubahan master | Admin + 100106 | Setelah LAB-03, ubah spec di master; buka transaksi | Transaksi tetap pakai nilai snapshot lama |

## 4. Skenario Inspection Material (Resin & Pellet)

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| MAT-01 | Buat Resin, jumlah sak ≤ 50 | 100106 (HO) | Buat material type Resin, 40 sak | Step bulk density = **6** |
| MAT-02 | Variasi jumlah sak | 100106 | Ulangi dengan 75 / 120 / 200 sak | Step = **8 / 13 / 20** |
| MAT-03 | Buat Pellet | 100106 | Buat material type Pellet | Tanpa step bulk density resin; form sesuai type 2 |
| MAT-04 | Submit & approve 3 step (HO) | 100140 → 100119 → 250216 | Lock lalu approve berurutan | Tiap step pindah inbox; selesai → status 3 Done |
| MAT-05 | Approve loncat urutan | 250216 sebelum 100119 | 250216 coba approve saat antrian masih di step 2 | Ditolak — transaksi tidak ada di inbox-nya / aksi gagal |
| MAT-06 | Reject di tengah | 100119 | Reject di step 2 | Status → 4; antrian balik ke **step 1 (100140)** |
| MAT-07 | ⚠️ Duplikat konfigurasi HO | 100106 | Buat & lock material HO shift 1 | Amati chain mana yang kepakai (`2/HO/2/II/26` vs `1/HO/2/III/26`) — **catat hasilnya**, ini kandidat bug nondeterministik |
| MAT-08 | ⚠️ Duplikat konfigurasi CMG beda chain | 210027 (CMG) | Buat & lock material CMG shift 1 | Amati: chain 3-step lama atau 2-step baru yang jalan — **catat**, dua konfigurasi aktif bersamaan |

## 5. Skenario Inspection Goods (per shift)

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| GDS-01 | Buat header | 210027 (CMG) | Buat inspection goods | Otomatis **3 detail shift** (1/2/3) terbentuk |
| GDS-02 | Isi progress shift 1 | 210027 | Isi sub-detail + wall thickness (max 3 step, 8 titik) | Data tersimpan per shift; shift lain tidak berubah |
| GDS-03 | Lock & approve shift 1 | 100140 → 250216 → 100154 | Lock shift 1, approve berurutan | Approval **hanya shift 1**; shift 2/3 tetap bisa diisi |
| GDS-04 | Approval shift 2 pakai chain beda | 100154 → 100140 → 250216 | Lock & approve shift 2 | Chain shift 2 (step 1 = **100154**, bukan 100140) yang dipakai |
| GDS-05 | Reject per shift | approver mana pun | Reject shift 3 | **Hanya shift 3** balik status 0; shift 1/2 yang sudah Done tidak terpengaruh |
| GDS-06 | Semua shift Done | — | Selesaikan 3 shift | Header terhitung selesai; laporan menampilkan 3 shift |
| GDS-07 | Edit shift terkunci | 210027 | Coba edit shift yang status ≥ 2 | Ditolak/form terkunci |

## 6. Skenario Resales Goods

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| RSL-01 | Buat + isi spesifikasi | 210027 (CMG) | Buat resales, isi pasangan symbol/value | JSON `spesification` tersimpan & tampil benar |
| RSL-02 | Lock (status ≥ 2) | 210027 | Submit/lock | Tidak ada kolom lock terpisah — terkunci karena status ≥ 2; edit ditolak |
| RSL-03 | Approve 3 step | 100140 → 100119 → 100132 | Approve berurutan | Status → 3 Done |
| RSL-04 | Revision | salah satu approver | Reject/revisi | Status balik **1 In Progress** (bukan 4), bisa diedit lagi, chain ulang dari step 1 |
| RSL-05 | ⚠️ Lookup tanpa shift | — | (Hanya jika dibuat konfigurasi type 4 kedua utk CMG) lock transaksi | Amati konfigurasi mana yang kepakai — lookup Resales tidak memfilter shift |

## 7. Skenario Dashboard & Inbox

| ID | Skenario | User | Langkah | Hasil diharapkan |
|---|---|---|---|---|
| DSB-01 | Inbox approver terisi | 100140 | Setelah ada lock baru (LAB-03/MAT-04/GDS-03/RSL-02) buka dashboard | Transaksi menunggu muncul di inbox (approval_histories status=0 miliknya) |
| DSB-02 | Inbox bersih setelah aksi | 100140 | Approve/reject dari inbox | Item hilang dari inbox-nya, pindah ke approver berikut |
| DSB-03 | Inbox bukan approver | 100106 | Buka dashboard | Inbox kosong (dia bukan approver chain mana pun) |
| DSB-04 | Hero & chart ter-scope | tiap role | Bandingkan angka dgn hasil query manual | Angka sesuai scope (all/location/own), bukan dummy |

## 8. Skenario Negatif / Edge Case

| ID | Skenario | Langkah | Hasil diharapkan |
|---|---|---|---|
| NEG-01 | Double-submit approve | Approver klik approve 2× cepat (atau 2 tab) | Hanya 1 aksi tercatat (DB transaction + lockForUpdate); tidak dobel step |
| NEG-02 | Approve transaksi orang via URL | User non-approver tembak endpoint approve langsung | Ditolak, history tidak berubah |
| NEG-03 | XSS di field bebas | Isi remark/nama dgn `<script>alert(1)</script>` | Ter-escape saat dirender (list, detail, PDF) |
| NEG-04 | Input nilai ekstrem Lab | Nilai negatif/huruf di parameter numeric | Validasi menolak; evaluasi tidak crash |
| NEG-05 | NIK ganda | Login NIK `100140` (ada 2 baris user: id 1 Super Admin & id 2248 User tanpa role) | **Catat** akun mana yang ter-autentikasi — potensi login nondeterministik |
| NEG-06 | Select2 tag palsu (uji manual/otomasi) | Ketik teks bebas di dropdown lalu enter (select2 `tags: true`) | Validasi server menolak nilai non-ID; tidak tersimpan teks mentah |
| NEG-07 | List goods tanpa rentang tanggal | Panggil `getInspectionGoods` tanpa `from`/`to` | Perilaku terdefinisi (kosong) — pastikan UI selalu mengirim rentang |

---

## Catatan Eksekusi

- Transaksi baru sering ada di **halaman 2** DataTables (paginasi 10) — pakai kotak Search.
- Nomor transaksi berformat `{seq}/{PREFIX}/{romawi bulan}/{YY}`; cek tidak ada nomor dobel saat dua user membuat bersamaan.
- Urutan eksekusi disarankan per modul: happy path dulu (sampai Done), lalu jalur reject, lalu negatif.
- Hasil MAT-07, MAT-08, RSL-05, NEG-05 dicatat sebagai temuan (kandidat bug), bukan pass/fail biasa.
