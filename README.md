# Payday Budget Planner

Aplikasi web **mobile-first** untuk menjawab satu pertanyaan sederhana: **"uang gajian saya habis ke mana?"**

Prioritas utamanya adalah mencatat pengeluaran dalam hitungan detik, menjaga jatah per pos alokasi sejak hari gajian, dan menampilkan ringkasan yang mudah dibaca tanpa harus menyambungkan rekening bank. Tampilan menggunakan tema **Cozy Pixel Ledger (Pixeled & Pastel)** dengan mode terang dan gelap.

---

## Tampilan Aplikasi

> Seluruh tangkapan layar di bawah menggunakan **data demo sintetis** (bukan data keuangan asli).

### Dashboard Periode Aktif (Desktop)

![Dashboard Payday Budget Planner (Desktop - Mode Terang)](docs/screenshots/dashboard-desktop.png)

### Mobile-First & Mode Gelap

| Mobile (390×844) | Mode Gelap (Desktop) |
| :---: | :---: |
| <img src="docs/screenshots/dashboard-mobile.png" alt="Dashboard Mobile" width="320" /> | <img src="docs/screenshots/dashboard-dark.png" alt="Dashboard Dark Mode" width="520" /> |

### Halaman Utama Lainnya

| Halaman Login | Template & Kategori |
| :---: | :---: |
| ![Halaman Login](docs/screenshots/login.png) | ![Template dan Kategori](docs/screenshots/templates.png) |

| Riwayat Transaksi | Cek Saldo Mingguan |
| :---: | :---: |
| ![Riwayat Transaksi](docs/screenshots/transactions.png) | ![Cek Saldo Mingguan](docs/screenshots/balance-checks.png) |

---

## Fitur Utama

- **Periode Gajian-ke-Gajian**: Setiap periode berjalan dari tanggal gajian hingga gajian berikutnya. Sistem menjaga hanya ada **satu periode aktif** per user; memulai periode baru otomatis menutup periode sebelumnya dan membuat snapshot pos alokasi baru.
- **Template Alokasi Fleksibel**: Mendukung 3 tipe pos (`fixed` nominal tetap, `percent` dalam basis poin / 10% = 1000 bp dihitung dari gaji, dan tepat satu pos `remainder` sebagai sisa gaji). Mengubah template tidak mengubah periode yang sudah berjalan.
- **Catat Pengeluaran Cepat**: Drawer `+ Catat` tersedia dari navigasi utama maupun tombol tengah bawah di layar mobile, dengan keypad numerik (`inputmode="numeric"`) dan format otomatis `Rp1.500.000`.
- **Checklist Tabungan & Tagihan Anti-Dobel**: Pos bertanda tagihan tampil sebagai checklist `Lunas` / `Belum bayar`. Menandai tagihan dibayar membuat satu transaksi otomatis dan dijaga agar tidak tercatat ganda baik di level aplikasi maupun database.
- **Cek Saldo Mingguan**: Bandingkan saldo rekening harian/e-wallet/tunai asli dengan saldo seharusnya berdasarkan catatan. Jika ada selisih, user bisa mencatat transaksi penyesuaian (`adjustment`).
- **Evaluasi & Perbandingan Periode**: Ringkasan sisa jatah, progres tiap pos, 5 pengeluaran terbesar, ringkasan per kategori, dan perbandingan total pengeluaran terhadap periode sebelumnya.
- **Autentikasi Lengkap**: Login, registrasi, verifikasi email, reset password, Two-Factor Authentication (2FA), dan Passkey melalui Laravel Fortify.

### Template Alokasi Default

Saat akun di-seed dengan template bawaan, 8 pos berikut langsung tersedia:

| Pos | Tipe | Nilai |
| --- | --- | --- |
| Tabungan & Invest | `fixed` | Rp3.000.000 |
| Keinginan | `percent` | `1000` bp (10% gaji) |
| Sewa Kost | `fixed` | Rp1.500.000 |
| Listrik | `fixed` | Rp200.000 |
| AI Subscription | `fixed` | Rp350.000 |
| Internet | `fixed` | Rp200.000 |
| Bensin | `fixed` | Rp250.000 |
| Kebutuhan Bulanan | `remainder` | Gaji − semua pos lain |

---

## Tech Stack

- **Backend**: Laravel 13, PHP 8.3+ (`config.platform.php = 8.3.0`), Laravel Fortify, Laravel Wayfinder
- **Frontend**: Inertia 3, Vue 3 (`<script setup lang="ts">`), Tailwind CSS 4, `shadcn-vue` (`reka-ui`), TypeScript
- **Database**: **PostgreSQL** (wajib — memanfaatkan partial unique index, composite foreign key `(user_id, *_id)`, dan `CHECK` constraint; tidak menggunakan SQLite)
- **Kualitas & Testing**: Pest 4, Larastan (PHPStan Level 7), Laravel Pint, Vite+ (`vp check`), `vue-tsc`

### Struktur Folder Domain

```text
app/
├── Actions/Budget/          # Satu aksi bisnis per class (transaksi & lock)
├── Console/Commands/        # CLI utilitas (seed template & audit integritas)
├── Enums/                   # Backed enum domain (AllocationType, TransactionType, PaymentMethod)
├── Http/Controllers/Budget/ # Controller tipis yang memanggil Action
├── Http/Requests/           # Validasi Form Request (rule exists ter-scope user_id)
├── Models/                  # Eloquent model dengan relasi & casts
├── Policies/                # Otorisasi per model milik user
└── Support/Budget/          # Kalkulator murni integer rupiah (tanpa database)

resources/js/
├── components/              # Komponen UI shadcn-vue & domain (RupiahInput, PixelProgressBar, dll.)
├── layouts/                 # Sidebar desktop, MobileBottomNav, dan layout auth
├── lib/                     # Helper format rupiah & flash toast
├── pages/                   # Halaman Inertia (Dashboard, Templates, Periods, Transactions, Balance Checks)
└── types/                   # Definisi tipe TypeScript domain
```

---

## Instalasi & Menjalankan Lokal

### Prasyarat

- PHP `8.3+` (dengan ekstensi `pdo_pgsql` dan `pgsql`)
- Composer
- Node.js `22+` dan npm
- PostgreSQL aktif (mis. lokal di port `5432` atau `5433`)

### Langkah Setup

1. Clone repository dan pasang dependency:

   ```bash
   git clone https://github.com/hagaitrg/budget-planner.git
   cd budget-planner
   composer install
   npm install
   ```

2. Salin konfigurasi environment dan sesuaikan kredensial PostgreSQL:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Pastikan nilai `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai dengan server PostgreSQL lokal Anda.

3. Siapkan **dua database PostgreSQL terpisah** — satu untuk aplikasi lokal (`budget_planner`) dan satu lagi untuk pengujian Pest (`budget_planner_test`, sesuai `phpunit.xml`):

   ```sql
   CREATE DATABASE budget_planner;
   CREATE DATABASE budget_planner_test;
   ```

4. Jalankan migrasi:

   ```bash
   php artisan migrate
   ```

5. *(Opsional)* Buat akun utama beserta 8 template default melalui `.env` (`MAIN_EMAIL` dan `MAIN_PWD`):

   ```bash
   php artisan db:seed --class=MainAccountSeeder
   ```

6. Build aset frontend dan jalankan development server:

   ```bash
   npm run build
   composer dev
   ```

   Buka URL yang ditampilkan di terminal (default `http://localhost:8000`). Pengguna yang belum login diarahkan ke `/login`, sedangkan pengguna yang sudah login diarahkan ke `/dashboard`.

---

## Perintah Utilitas & Quality Check

```bash
# Isi 8 template alokasi default untuk user tertentu (idempoten, aman dijalankan ulang)
php artisan budget:seed-defaults email@contoh.com

# Audit read-only invariants database (periode aktif, remainder, tagihan ganda, relasi lintas periode)
php artisan budget:check-integrity

# Jalankan seluruh pemeriksaan kualitas (vp check, vue-tsc, Pint, PHPStan level 7, Pest)
composer ci:check

# Build aset production
npm run build
```

---

## Dokumentasi

| Dokumen | Deskripsi |
| --- | --- |
| [docs/panduan-pengguna.pdf](docs/panduan-pengguna.pdf) | Panduan penggunaan aplikasi untuk pengguna awam |
| [docs/panduan-developer-junior.pdf](docs/panduan-developer-junior.pdf) | Panduan arsitektur & langkah menambah fitur untuk developer junior |
| [docs/design-guide.md](docs/design-guide.md) | Tema **Cozy Pixel Ledger**, token warna, tipografi, dan pola komponen |
| [docs/rencana-fitur-inti.md](docs/rencana-fitur-inti.md) | Rencana pengembangan dan checklist fitur inti (Fase 0–5) |
| [ERD.md](ERD.md) | Rancangan entitas dan relasi database |
| [USER_FLOW.md](USER_FLOW.md) | Alur utama pengguna dari gajian hingga evaluasi |
| [AGENTS.md](AGENTS.md) | Aturan bisnis, arsitektur, keamanan, dan konvensi kode repository |

---

## Keamanan & Privasi

- **Integer rupiah murni**: Seluruh nominal disimpan dan dihitung sebagai integer (`bigint` di PostgreSQL), tanpa tipe floating-point. Persentase memakai basis poin (`10% = 1000`) dan dibulatkan ke bawah.
- **Isolasi data antar user berlapis**: Semua query lewat relasi user login (`$request->user()->...`), otorisasi lewat Policy, validasi `exists` ter-scope `user_id`, dan dijaga PostgreSQL lewat composite FK `(user_id, *_id)`.
- **Minimasi data sensitif**: Tidak ada koneksi bank, tidak menyimpan PIN/password bank/nomor kartu, dan tidak mencatat nominal atau catatan transaksi ke dalam log.
- **Keamanan produksi**: Pastikan `APP_DEBUG=false`, rate limit login aktif, dan tidak pernah meng-commit `.env` atau data keuangan asli.

---

## Lisensi

Proyek ini menggunakan lisensi **MIT** — lihat file [LICENSE](LICENSE) untuk detail lengkap.
