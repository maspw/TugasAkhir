# Design System Specification — Fixed Asset Accounting SaaS
> **Referensi Gaya:** Adaptasi Fuser Light Workspace (Presisi Akuntansi & Densitas Tinggi)  
> **Tema:** Light Mode (`#fafafa` Canvas, `#ffffff` Surface, `#432dd7` Electric Violet Accent)  
> **Prinsip Utama:** *Border-over-shadow*, hierarki tipografi angka yang presisi (`tabular-nums`), dan tata letak fungsional bebas dekorasi berlebihan.

---

## 1. Tokens — Colors

| Token Name | Hex Value | CSS Variable | Peran & Penggunaan |
| :--- | :--- | :--- | :--- |
| **Canvas Paper** | `#fafafa` | `--color-paper` | Latar belakang utama halaman (*app shell*). |
| **Surface White** | `#ffffff` | `--color-surface` | Latar belakang *card*, tabel data, modal, dan form input. |
| **Recessed Fog** | `#f5f5f5` | `--color-fog` | Header tabel (`<thead>`), baris *hover*, dan area ringkasan sekunder. |
| **Hairline Mist** | `#e5e5e5` | `--color-mist` | Border utama *card*, garis pemisah tabel, dan pembatas *sidebar*. |
| **Muted Steel** | `#737373` | `--color-slate` | Label form, header kolom tabel, dan teks metadata sekunder. |
| **Body Iron** | `#525252` | `--color-iron` | Teks deskripsi, catatan jurnal, dan isi sel tabel sekunder. |
| **Heading Onyx** | `#171717` | `--color-onyx` | Judul halaman, nama aset, dan nilai angka utama. |
| **Near Black** | `#0a0a0a` | `--color-near-black` | Teks kontras tinggi dan label pada tombol aksi utama. |
| **Electric Violet** | `#432dd7` | `--color-electric-violet` | Aksen utama merek: indikator tab aktif, garis fokus, tautan, dan ikon kunci. |
| **Bright Indigo** | `#4f39f6` | `--color-bright-indigo` | *Hover state* pada tautan dan elemen interaktif beraksen violet. |
| **Soft Violet** | `#a6a5fe` | `--color-soft-violet` | Border tombol sekunder dan *focus ring* pada input form. |
| **Lavender Mist** | `#d7defd` | `--color-lavender-mist` | Latar belakang tombol CTA utama (dipasangkan dengan teks `#0a0a0a`). |
| **Signal Green** | `#00c950` | `--color-signal-green` | Status aset `ACTIVE`, indikator koneksi tenant aktif, dan status **Jurnal Balanced**. |
| **Alert Crimson** | `#e11d48` | `--color-alert-crimson` | Status kerugian penurunan nilai (*Impairment Loss*), selisih jurnal (*Unbalanced*), dan status `DISPOSED`. |

---

## 2. Tokens — Typography

### Font Families
* **Operational UI (`--font-sans`):** `'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif` — Digunakan untuk seluruh navigasi, label, judul halaman, isi tabel, dan tombol.
* **Financial & Code Monospace (`--font-mono`):** `'JetBrains Mono', ui-monospace, SFMono-Regular, monospace` — **Wajib** digunakan untuk nominal Rupiah (Debit/Kredit/Nilai Buku), `asset_code`, `no_ref`, `account_code`, dan nilai $R^2$ / EAC.

### Aturan Tipografi Angka Akuntansi
* Seluruh kolom angka dan nominal mata uang wajib menggunakan properti CSS `font-variant-numeric: tabular-nums;` (class Tailwind: `tabular-nums`) serta perataan kanan (`text-right`) pada tabel agar koma desimal dan digit sejajar vertikal.

### Type Scale

| Role | Size | Line Height | Weight | Tracking | Penggunaan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Page Title** | `24px` (`1.5rem`) | `1.33` | `600` | `-0.02em` | Judul utama halaman modul (misal: *Perolehan Aset Tetap*). |
| **Section Heading** | `18px` (`1.125rem`) | `1.4` | `600` | `-0.01em` | Judul blok *card* (misal: *Detail Faktur & Perolehan*). |
| **Eyebrow Label** | `11px` (`0.6875rem`) | `1.4` | `600` | `0.12em` | Label kategori uppercase di atas judul atau header kelompok sidebar. |
| **Body / Table Cell** | `14px` (`0.875rem`) | `1.5` | `400` / `500` | `0` | Teks standar form, isi sel tabel, dan deskripsi jurnal. |
| **Caption / Meta** | `12px` (`0.75rem`) | `1.43` | `400` / `500` | `0` | *Helper text*, *timestamp*, nama vendor, dan *badge* status. |

---

## 3. Tokens — Spacing, Radius & Elevation

* **Base Grid:** `4px` (`0.25rem`).
* **Density:** *Compact* — Dioptimalkan untuk menampilkan banyak baris data akuntansi dalam satu layar tanpa perlu *scrolling* berlebihan.
* **Border Radius (Sistem Biner):**
  * `6px` (`rounded-md`): Tombol, *input field*, *select dropdown*, dan *badge* status.
  * `12px` (`rounded-xl`): *Card* kontainer form, tabel utama, panel pratinjau jurnal, dan modal.
  * *Larangan:* Hindari radius `24px`–`40px` atau *pill* (`9999px`) pada komponen input/tabel agar tampilan tetap presisi dan profesional.
* **Elevation & Borders:**
  * Gunakan garis batas `1px solid #e5e5e5` (`border border-neutral-200`) sebagai pemisah utama antar permukaan.
  * Gunakan bayangan sangat tipis (`0 1px 2px 0 rgba(0, 0, 0, 0.04)`) hanya pada *floating dropdown* atau *sticky top bar*. Hindari *drop-shadow* tebal.

---

## 4. Komponen Inti Aplikasi

### 1. App Shell (Sidebar + Top Context Bar)
* **Left Sidebar (`240px` fixed):** Latar `#fafafa` dengan border kanan `1px solid #e5e5e5`. Menampilkan identitas **Tenant Aktif** di bagian atas (nama perusahaan & indikator titik hijau `#00c950`), diikuti navigasi modul yang dikelompokkan berdasarkan siklus akuntansi:
  * *Master Data:* Kategori Aset, Daftar Akun (COA)
  * *Transaksi Aset:* Daftar Aset Tetap, Perolehan Aset, Biaya Pasca-Perolehan, Penyusutan, Penurunan Nilai (PSAK 48), Pelepasan Aset
  * *Laporan & Analitik:* Jurnal Umum, Prediksi Nilai Residu, Rekomendasi Penggantian (EAC)
* **Top Context Bar (`56px` height):** Latar `#ffffff` dengan border bawah `1px solid #e5e5e5`. Menampilkan *breadcrumb* halaman dan informasi user yang sedang login.

### 2. Primary & Secondary Buttons
* **Primary CTA (Simpan & Posting Jurnal):** Latar `#d7defd` (Lavender Mist), teks `#0a0a0a` (Near Black), border `1px solid #a6a5fe`, radius `6px`, padding `8px 16px`, font `Inter 14px Weight 500`. *Hover:* latar sedikit menggelap menjadi `#c6d2ff`.
* **Secondary / Cancel Button:** Latar `#ffffff`, teks `#171717`, border `1px solid #e5e5e5`, radius `6px`, padding `8px 16px`. *Hover:* latar `#f5f5f5`.

### 3. Split-View Transaction Layout (Khusus Input Transaksi & Auto-Jurnal)
* Pada halaman form transaksi (seperti **Input Perolehan Aset**), gunakan grid 12 kolom (`grid-cols-12 gap-6`):
  * **Kolom Kiri (7 kolom):** *Card* putih berisi form input terstruktur (Informasi Aset & Informasi Faktur/Pembayaran).
  * **Kolom Kanan (5 kolom - Sticky):** *Card* **Live Journal Preview** dengan latar `#fafafa` dan border `1px solid #e5e5e5`. Menampilkan tabel 2 baris (Akun Debit & Akun Kredit) yang terisi otomatis saat user mengetik nominal dan memilih metode pembayaran, lengkap dengan indikator status `BALANCED` berwarna `#00c950`.

### 4. Financial Data Table
* Wrapper `rounded-xl border border-neutral-200 bg-white overflow-hidden`.
* `<thead>` menggunakan latar `#f5f5f5`, teks `12px uppercase tracking-wider text-neutral-500 font-semibold`, tinggi baris `40px`.
* `<tbody>` memiliki garis pemisah horizontal `border-b border-neutral-200`, tinggi baris `44px`, *hover state* `hover:bg-neutral-50`.
* Kolom angka wajib memakai kelas `font-mono tabular-nums text-right`.

---

## 5. Do's & Don'ts (Panduan Implementasi Kode)

### Do
* Selalu pasang kelas `font-mono tabular-nums text-right` pada setiap sel tabel yang menampilkan mata uang, persentase $R^2$, atau nilai EAC.
* Gunakan *badge* status berlatar lembut dengan teks kontras tinggi dan titik indikator `6px` (contoh: `bg-emerald-50 text-emerald-700 border border-emerald-200` untuk `ACTIVE`).
* Pertahankan kontras tinggi antara permukaan putih `#ffffff` dan latar halaman `#fafafa` dengan garis batas `#e5e5e5`.

### Don't
* **Jangan** gunakan *card* yang dimiringkan (*tilted polaroid*), ilustrasi kartun, atau dekorasi latar belakang abstrak di halaman kerja.
* **Jangan** gunakan tombol penuh berwarna ungu pekat (`#432dd7`) dengan teks putih untuk aksi biasa; gunakan sistem `#d7defd` dengan teks `#0a0a0a` sesuai token.
* **Jangan** gunakan gradasi warna-warni pada *card* statistik KPI; cukup tampilkan angka besar (`24px font-mono font-semibold`) di atas permukaan putih bersih dengan label `12px` di atasnya.