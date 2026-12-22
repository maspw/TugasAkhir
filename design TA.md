# Design System Specification — AsetTrack SIA (Warm Editorial Finance)
> **Referensi Gaya:** Warm Editorial Finance (Presisi Akuntansi, Densitas Tinggi, & Keterbacaan Editorial)  
> **Tema:** Light Mode (`#f8f7f4` Paper Canvas, `#ffffff` Surface, `#155e49` Deep Forest Brand Accent)  
> **Prinsip Utama:** *Border-over-shadow*, hierarki tipografi angka yang presisi (`tabular-nums`), dan tata letak fungsional bebas dekorasi berlebihan.

---

## 1. Tokens — Colors (Warm Editorial Finance)

| Token Name | Hex Value | CSS Variable | Utility Tailwind v4 | Peran & Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| **Paper** | `#f8f7f4` | `--color-paper` | `bg-paper` | Canvas utama halaman (*app shell*). |
| **Surface** | `#ffffff` | `--color-surface` | `bg-surface` | Latar belakang *card*, tabel data, modal, dan form input. |
| **Fog** | `#f2f0ea` | `--color-fog` | `bg-fog` | Header tabel (`<thead>`), baris *hover*, dan area ringkasan sekunder. |
| **Mist** | `#e6e4dd` | `--color-mist` | `border-mist` | Border hairline *card*, garis pemisah tabel, dan pembatas *sidebar*. |
| **Slate** | `#78716c` | `--color-slate` | `text-slate` | Label form, header kolom tabel, dan teks metadata sekunder. |
| **Iron** | `#57534e` | `--color-iron` | `text-iron` | Teks deskripsi, catatan jurnal, dan isi sel tabel sekunder. |
| **Onyx** | `#1c1917` | `--color-onyx` | `text-onyx` | Heading utama, nama aset, dan nilai angka utama. |
| **Near Black** | `#0c0a09` | `--color-near-black` | `text-near-black` | Teks kontras tinggi. |
| **Deep Forest (Brand)** | `#155e49` | `--color-brand` | `bg-brand`, `text-brand` | Aksen utama: tombol CTA solid + teks putih, tab aktif, tautan, dan fokus. |
| **Brand Hover** | `#0f4636` | `--color-brand-hover` | `hover:bg-brand-hover` | *Hover state* tombol CTA & tautan utama. |
| **Brand Soft** | `#ecfdf5` | `--color-brand-soft` | `bg-brand-soft` | Background *badge* dan *highlight* lembut bertema brand. |
| **Brand Border** | `#a7f3d0` | `--color-brand-border` | `border-brand-border` | Border tipis untuk *badge*, tombol sekunder beraksen, dan *focus ring* brand. |
| **Signal Green** | `#16a34a` | `--color-signal-green` | `bg-signal-green`, `text-signal-green` | Status aset `Aktif`, koneksi tenant aktif, dan status **Jurnal Balanced** (bedakan dengan `--color-brand` menggunakan *soft badge*). |
| **Alert Crimson** | `#be123c` | `--color-alert-crimson` | `text-alert-crimson`, `bg-alert-crimson` | Rugi penurunan nilai (*Impairment Loss*), selisih jurnal (*Unbalanced*), dan status `Disposed`. |

---

## 2. Tokens — Typography

### Font Families
* **Operational UI (`--font-sans`):** `'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif` — Digunakan untuk seluruh navigasi, label, judul halaman, isi tabel, dan tombol.
* **Financial & Code Monospace (`--font-mono`):** `'JetBrains Mono', ui-monospace, SFMono-Regular, monospace` — **Wajib** digunakan untuk nominal Rupiah (Debit/Kredit/Nilai Buku), `asset_code`, `no_ref`, `account_code`, dan nilai $R^2$ / EAC.

### Aturan Tipografi Angka Akuntansi
* Seluruh kolom angka dan nominal mata uang wajib menggunakan `tabular-nums` (`font-variant-numeric: tabular-nums;`) serta perataan kanan (`text-right`) pada tabel agar koma desimal dan digit sejajar vertikal.

### Type Scale

| Role | Size | Line Height | Weight | Tracking | Penggunaan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Page Title** | `24px` (`1.5rem`) | `1.33` | `600` | `-0.02em` | Judul utama halaman modul (misal: *Perolehan Aset Tetap*). |
| **Section Heading** | `18px` (`1.125rem`) | `1.4` | `600` | `-0.01em` | Judul blok *card* (misal: *Detail Faktur & Perolehan*). |
| **Eyebrow Label** | `11px` (`0.6875rem`) | `1.4` | `600` | `0.12em` | Header kelompok sidebar atau label kategori ringkas bila relevan. |
| **Body / Table Cell** | `14px` (`0.875rem`) | `1.5` | `400` / `500` | `0` | Teks standar form, isi sel tabel, dan deskripsi jurnal. |
| **Caption / Meta** | `12px` (`0.75rem`) | `1.43` | `400` / `500` | `0` | *Helper text*, *timestamp*, nama vendor, dan *badge* status. |

---

## 3. Tokens — Spacing, Radius & Elevation

* **Base Grid:** `4px` (`0.25rem`).
* **Density:** *Compact* — Dioptimalkan untuk menampilkan banyak baris data akuntansi dalam satu layar tanpa *scrolling* berlebihan.
* **Border Radius (Sistem Biner):**
  * `6px` (`rounded-md`): Tombol, *input field*, *select dropdown*, dan *badge* status.
  * `12px` (`rounded-xl`): *Card* kontainer form, tabel utama, panel pratinjau jurnal, dan modal.
* **Elevation & Borders:**
  * Gunakan garis batas `1px solid var(--color-mist)` (`border border-mist`) sebagai pemisah utama antar permukaan.
  * Gunakan bayangan sangat tipis (`0 1px 2px 0 rgba(0, 0, 0, 0.04)`) hanya pada *floating dropdown* atau *sticky top bar*.

---

## 4. Komponen Inti Aplikasi

### 1. App Shell (Sidebar + Top Context Bar)
* **Left Sidebar (`240px` fixed):** Latar `bg-paper` dengan border kanan `border-r border-mist`. Menampilkan identitas **Tenant Aktif** (`bg-surface border-mist`) dengan indikator `bg-signal-green`, diikuti navigasi modul berdasarkan siklus akuntansi.
* **Top Context Bar (`56px` height):** Latar `bg-surface` dengan `border-b border-mist`, menampilkan *breadcrumb*, status isolasi tenant, dan dropdown profil pengguna.

### 2. Primary & Secondary Buttons
* **Primary CTA (Simpan / Posting Jurnal / Tambah):** `bg-brand hover:bg-brand-hover text-white rounded-md px-4 py-2 text-sm font-medium`.
* **Secondary / Outline Button:** `bg-surface hover:bg-fog text-onyx border border-mist rounded-md px-4 py-2 text-sm font-medium`.
* **Soft Brand Button (Aksi Pendukung):** `bg-brand-soft hover:bg-emerald-100 text-brand border border-brand-border rounded-md px-4 py-2 text-sm font-medium`.

### 3. Split-View Transaction Layout
* Pada form transaksi dengan auto-jurnal, gunakan grid 12 kolom (`grid-cols-12 gap-6`):
  * **Kolom Kiri (7 kolom):** `bg-surface border border-mist rounded-xl` berisi form input terstruktur.
  * **Kolom Kanan (5 kolom - Sticky):** Panel **Live Journal Preview** menampilkan simulasi tabel Debit/Kredit dengan `font-mono tabular-nums` dan *soft badge* `BALANCED` (`bg-emerald-50 text-signal-green border border-emerald-200`).

### 4. Financial Data Table
* Wrapper `rounded-xl border border-mist bg-surface overflow-hidden`.
* `<thead>` menggunakan `bg-fog`, teks `11px–12px uppercase tracking-wider text-slate font-semibold`, tinggi baris `40px`.
* `<tbody>` memakai `divide-y divide-mist`, tinggi baris `44px–46px`, *hover state* `hover:bg-paper`.
* Kolom angka wajib memakai `font-mono tabular-nums text-right`.

---

## 5. Anti-Patterns (Larangan Keras)

1. **Dilarang menulis hardcoded arbitrary hex (`bg-[#...]`, `text-[#...]`, `border-[#...]`) di file `.blade.php`**; wajib gunakan token `@theme` (`bg-paper`, `bg-surface`, `bg-fog`, `border-mist`, `text-slate`, `text-iron`, `text-onyx`, `text-near-black`, `bg-brand`, `hover:bg-brand-hover`, `bg-brand-soft`, `border-brand-border`, `text-signal-green`, `text-alert-crimson`).
2. **Dilarang menulis sintaks Markdown mentah (`*...*`, `**...**`) di dalam konten HTML Blade**; gunakan tag semantik HTML (`<em>...</em>`, `<strong>...</strong>`).
3. **Dilarang memakai dekorasi berlebihan** seperti gradient neon, glassmorphism berat, drop-shadow tebal, ilustrasi vektor generik, atau section Pricing/Testimonial fiktif.
4. **Di halaman CRUD internal**, hindari eyebrow uppercase panjang yang repetitif dan deskripsi brosur apabila judul halaman sudah jelas.

---

## 6. UI Copy Glossary

| Istilah Baku | Hindari | Konteks Penggunaan |
| :--- | :--- | :--- |
| **Dashboard** | Dasbor | Navigasi sidebar, breadcrumb, judul halaman (`Dashboard Aset Tetap`, `Dashboard Eksekutif`). |
| **Masuk Workspace** | Sign In / Login Now | Tombol CTA di landing page menuju halaman autentikasi. |
| **Posting Jurnal** | Submit / Save Record | Tombol simpan pada transaksi akuntansi yang membentuk jurnal double-entry. |
| **Aktif** / **Habis Susut** / **Dilepas** | Campuran Bahasa Indonesia & Inggris tanpa pola | Badge status siklus hidup aset di tabel & kartu ringkasan. |
| **Balanced** / **Unbalanced** | Seimbang / Tidak Seimbang (pada indikator teknis jurnal) | Badge kontrol keseimbangan Debit = Kredit pada pratinjau & bukti jurnal. |
