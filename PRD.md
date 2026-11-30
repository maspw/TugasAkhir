# Product Requirements Document (PRD)
**Nama Produk:** SaaS Sistem Informasi Akuntansi Pelacakan Penurunan Nilai & Prediksi Penggantian Aset Tetap  
**Tech Stack:** Laravel 12, MySQL (14-Table Multi-Tenant Schema), Tailwind CSS v4  
**Target Milestone Bimbingan 1:** Fungsionalitas Core Multi-Tenant + Modul Perolehan Aset Tetap (`acquisitions`) dengan Auto-Jurnal Umum.

---

## 1. Latar Belakang & Tujuan Sistem
Sistem ini merupakan platform **Software-as-a-Service (SaaS) Multi-Tenant** berbasis Akuntansi Keuangan yang dirancang untuk mengelola seluruh siklus hidup aset tetap perusahaan secara terintegrasi dengan jurnal umum, mengevaluasi penurunan nilai (*impairment*) sesuai **PSAK 48**, serta memberikan rekomendasi waktu penggantian aset yang optimal menggunakan pendekatan **Regresi Linear Nilai Residu** dan **Equivalent Annual Cost (EAC)**.

### Tujuan Fungsional Utama:
1. **Isolasi Multi-Tenant:** Menjamin seluruh data master, transaksi aset, dan catatan akuntansi terisolasi ketat berdasarkan `tenant_id`.
2. **Siklus Hidup Aset & Auto-Jurnal:** Mengotomatisasi pembentukan jurnal akuntansi (*double-entry*) pada setiap transaksi aset tetap (Perolehan, Biaya Pasca-Perolehan, Penyusutan, Penurunan Nilai, dan Pelepasan).
3. **Evaluasi Penurunan Nilai (PSAK 48):** Menghitung selisih antara *Carrying Amount* (Nilai Tercatat) dan *Recoverable Amount* (Nilai Terpulihkan) serta mencatat kerugian penurunan nilai secara otomatis.
4. **Prediksi Nilai Residu & Analisis EAC:** Memprediksi nilai sisa aset di masa depan menggunakan regresi linear (*R-squared* terukur) dan menghitung *Equivalent Annual Cost* (EAC) untuk menentukan rekomendasi penggantian aset.

---

## 2. Arsitektur Database (14 Entitas Terkunci)

Seluruh tabel (kecuali `tenants`) wajib memiliki kolom `tenant_id` sebagai *foreign key* isolasi SaaS.

| No | Nama Tabel | Primary Key | Kolom Kunci & Relasi | Fungsi dalam Sistem |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `tenants` | `tenant_id` | `company_name`, `subdomain`, `status` | Entitas perusahaan penyewa SaaS. |
| 2 | `users` | `user_id` | `tenant_id`, `username`, `email`, `password`, `role` | Autentikasi pengguna & otorisasi berbasis *tenant*. |
| 3 | `asset_categories` | `category_id` | `tenant_id`, `category_name`, `useful_life_years`, `depreciation_method` | Master kelompok aset, umur ekonomis, & metode penyusutan. |
| 4 | `assets` | `asset_id` | `tenant_id`, `category_id`, `asset_code`, `asset_name`, `acquisition_date`, `acquisition_cost`, `book_value`, `status` | Master data aset tetap dan nilai buku berjalan. |
| 5 | `chart_of_accounts` | `account_id` | `tenant_id`, `account_code`, `account_name`, `account_type`, `normal_balance` | Daftar akun akuntansi (*Asset, Liability, Expense, Revenue*). |
| 6 | `journal_headers` | `journal_id` | `tenant_id`, `no_ref`, `transaction_date`, `description` | Header transaksi jurnal umum. |
| 7 | `journal_details` | `journal_detail_id` | `journal_id`, `account_id`, `debit`, `kredit` | Rincian baris jurnal (*double-entry*, kolom kredit menggunakan `kredit`). |
| 8 | `acquisitions` | `acquisition_id` | `tenant_id`, `asset_id`, `journal_id`, `vendor_name`, `invoice_number`, `payment_method` | Pencatatan faktur perolehan aset & referensi jurnal. |
| 9 | `depreciations` | `depreciation_id` | `tenant_id`, `asset_id`, `journal_id`, `period`, `depreciation_amount`, `accumulated_depreciation` | Riwayat penyusutan periodik & akumulasi penyusutan. |
| 10 | `post_acquisition_costs` | `post_acquisition_id` | `tenant_id`, `asset_id`, `journal_id`, `created_by_user_id`, `cost_type`, `description`, `amount` | Kapitalisasi (*Capital Expenditure*) atau beban pemeliharaan pasca-perolehan. |
| 11 | `impairments` | `impairment_id` | `tenant_id`, `asset_id`, `journal_id`, `assessed_by_user_id`, `assessment_date`, `carrying_amount`, `recoverable_amount`, `impairment_loss` | Pengujian & pencatatan kerugian penurunan nilai (PSAK 48). |
| 12 | `asset_disposals` | `disposal_id` | `tenant_id`, `asset_id`, `journal_id`, `disposal_date`, `disposal_type`, `proceeds_amount` | Pencatatan penjualan, penghapusan, atau tukar-tambah aset. |
| 13 | `salvage_predictions` | `salvage_prediction_id` | `tenant_id`, `asset_id`, `prediction_date`, `predicted_salvage_value`, `r_squared` | Hasil prediksi nilai residu aset beserta koefisien determinasi ($R^2$). |
| 14 | `replacement_recommendations` | `replacement_recommendation_id` | `tenant_id`, `asset_id`, `forecast_year`, `estimated_salvage_value`, `eac_value`, `recommendation` | Hasil perhitungan *Equivalent Annual Cost* (EAC) & keputusan penggantian aset. |

---

## 3. Spesifikasi Fungsionalitas per Fase

### Fase 1: Fondasi SaaS & Modul Perolehan Aset Tetap (Prioritas Bimbingan Minggu 1)
* **FR-01 Multi-Tenant Isolation:** Setiap *query* Eloquent secara otomatis menerapkan *Global Scope* `where('tenant_id', auth()->user()->tenant_id)` dan otomatis mengisi `tenant_id` saat proses *insert*.
* **FR-02 Master Data Setup:** Pengguna dapat mengelola `asset_categories` dan `chart_of_accounts` (dengan *seeder* COA standar aset tetap).
* **FR-03 Transaksi Perolehan Aset (`acquisitions`):**
  * Pengguna menginput data aset baru (`asset_code`, `asset_name`, `category_id`, `acquisition_date`, `acquisition_cost`) beserta detail perolehan (`vendor_name`, `invoice_number`, `payment_method`: Tunai/Bank, Kredit/Utang Usaha, atau Hibah).
  * **Urutan Eksekusi Database (`DB::transaction`):**
    1. Simpan ke `assets` dengan `book_value = acquisition_cost` dan `status = 'ACTIVE'`.
    2. Buat record di `journal_headers` dengan `no_ref` otomatis (misal: `JRN-ACQ-YYYYMM-XXXX`).
    3. Buat 2 baris di `journal_details` yang seimbang ($\sum \text{Debit} = \sum \text{Kredit}$):
       * **Debit:** Akun Aset Tetap terkait (`acquisition_cost`).
       * **Kredit:** Akun Kas/Bank (jika Tunai), Utang Usaha (jika Kredit), atau Pendapatan Hibah (jika Hibah) sebesar `acquisition_cost`.
    4. Simpan record ke `acquisitions` dengan menautkan `asset_id` dan `journal_id`.
* **FR-04 Live Journal Preview:** Antarmuka menampilkan pratinjau baris Debit dan Kredit secara *real-time* sebelum pengguna menekan tombol simpan.

### Fase 2: Penyusutan & Biaya Pasca-Perolehan
* **FR-05 Penyusutan Periodik (`depreciations`):** Menghitung beban penyusutan berdasarkan metode pada `asset_categories` (Garis Lurus / Saldo Menurun), memperbarui `assets.book_value`, dan membuat jurnal otomatis (*Debit: Beban Penyusutan, Kredit: Akumulasi Penyusutan*).
* **FR-06 Biaya Pasca-Perolehan (`post_acquisition_costs`):** Membedakan antara `CAPITAL_EXPENDITURE` (menambah `book_value` aset) dan `REVENUE_EXPENDITURE` (langsung menjadi beban periode berjalan), lengkap dengan audit `created_by_user_id` dan jurnal otomatis.

### Fase 3: Penurunan Nilai (PSAK 48) & Pelepasan Aset
* **FR-07 Uji Penurunan Nilai (`impairments`):** Membandingkan `carrying_amount` (nilai buku saat ini) dengan `recoverable_amount` (nilai tertinggi antara *Fair Value less Costs of Disposal* dan *Value in Use*). Jika $\text{Recoverable Amount} < \text{Carrying Amount}$, sistem menghitung `impairment_loss`, menurunkan `assets.book_value`, mencatat `assessed_by_user_id`, dan memposting jurnal (*Debit: Kerugian Penurunan Nilai, Kredit: Akumulasi Kerugian Penurunan Nilai*).
* **FR-08 Pelepasan Aset (`asset_disposals`):** Menghitung laba/rugi pelepasan dari selisih `proceeds_amount` dan `book_value`, mengubah `assets.status` menjadi `DISPOSED`, serta membentuk jurnal penutup akun aset & akumulasinya.

### Fase 4: Analitik Prediktif & Keputusan Penggantian Aset
* **FR-09 Prediksi Nilai Residu (`salvage_predictions`):** Memproyeksikan `predicted_salvage_value` berdasarkan data historis/pasar serta menampilkan akurasi model melalui `r_squared`.
* **FR-10 Rekomendasi Penggantian via EAC (`replacement_recommendations`):** Menghitung *Equivalent Annual Cost* (`eac_value`) untuk tiap `forecast_year` dengan memperhitungkan biaya perolehan, biaya operasional/pemeliharaan, dan `estimated_salvage_value`, lalu menghasilkan status `recommendation` (*Pertahankan Aset* vs *Ganti Aset*).

---

## 4. Aturan Integritas Data & Akuntansi (Non-Negotiable)
1. **Atomicity:** Seluruh proses yang melibatkan lebih dari 1 tabel wajib dibungkus dalam `DB::transaction()`.
2. **Zero Unbalanced Journal:** Sistem wajib memvalidasi `SUM(debit) === SUM(kredit)` sebelum melakukan *commit* ke `journal_details`.
3. **Immutable Posted Journals:** Jurnal yang sudah terbentuk dari transaksi tidak boleh diedit nominalnya secara manual; koreksi hanya boleh dilakukan melalui transaksi penyesuaian atau pembalikan.