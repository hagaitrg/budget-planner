# Rencana Fitur Inti — Payday Budget Planner

> Referensi utama: [AGENTS.md](../AGENTS.md), [ERD.md](../ERD.md), [USER_FLOW.md](../USER_FLOW.md), dan [design-guide.md](./design-guide.md).

Dokumen ini berisi hasil pemeriksaan kondisi awal proyek, usulan rancangan arsitektur fitur inti (user login dapat mengelola keuangannya), checklist langkah pengerjaan yang masing-masing dapat dites, daftar kasus tepi, serta keputusan desain yang perlu dikonfirmasi sebelum mulai menulis kode.

---

## 1. Kondisi Proyek Saat Ini

**Starter kit yang sudah terpasang (Laravel 13 + Inertia 3 + Vue 3 + Fortify):**
- **Auth & User**: `app/Models/User.php` sudah memakai PHP attributes Laravel 13 (`#[Fillable]`, `#[Hidden]`), `MustVerifyEmail`, 2FA, dan Passkeys. Tabel yang tersedia baru bawaan starter kit (`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `passkeys`, dan kolom 2FA).
- **Routing & Middleware**: `routes/web.php` baru memiliki `/` dan `/dashboard` (`middleware(['auth', 'verified'])`). `app/Http/Middleware/HandleInertiaRequests.php` saat ini mengirim seluruh objek `$request->user()` — perlu dipersempit agar hanya mengirim field yang dibutuhkan UI sesuai aturan keamanan di `AGENTS.md`.
- **App Defaults**: `app/Providers/AppServiceProvider.php` sudah mengaktifkan `Date::use(CarbonImmutable::class)` dan `DB::prohibitDestructiveCommands(app()->isProduction())`.

**Gap yang perlu diperhatikan sebelum mulai:**
1. Tabel `users` (`database/migrations/0001_01_01_000000_create_users_table.php`) belum memiliki kolom `timezone`.
2. Database proyek ditetapkan memakai **PostgreSQL** untuk lokal, testing, dan production (bukan SQLite). Saat ini `.env`, `.env.example`, dan `phpunit.xml` masih default `sqlite` sehingga perlu diganti ke `pgsql` dengan database testing terpisah pada Fase 0.
3. Folder domain belum ada (`app/Support/Budget/`, `app/Actions/Budget/`, `app/Enums/`, `app/Policies/`).
4. `composer.json` belum mengatur `config.platform.php: "8.3.0"`. (Repositori Git sudah diinisialisasi di branch `main` dengan commit awal.)

---

## 2. Rancangan Arsitektur

### A. Skema Tabel (Migrations)

Seluruh nominal uang memakai `bigInteger` (rupiah integer, tanpa float). Setiap tabel milik user memiliki `UNIQUE (user_id, id)` agar tabel anak bisa memakai **composite foreign key `(user_id, *_id)`** sesuai constraint di `ERD.md` — mencegah relasi lintas user sampai di level database.

1. **`users` (alter migration)**
   - Tambah `timezone` (`string(64)`, default `'Asia/Jakarta'`).

2. **`allocation_templates`**
   - Kolom: `id`, `user_id` (FK → `users.id`), `name` (`string(100)`), `type` (`string(20)`: `fixed|percent|remainder`), `value` (`bigInteger`, default `0`), `is_bill` (`boolean`, default `false`), `is_active` (`boolean`, default `true`), `sort_order` (`unsignedSmallInteger`, default `0`), `timestamps`.
   - Constraint:
     - `UNIQUE (user_id, id)`
     - Partial unique: **maksimal 1 template aktif bertipe `remainder` per user** (`WHERE type = 'remainder' AND is_active = true`).
     - `CHECK`: `value >= 0`; jika `percent` maka `value <= 10000`; jika `remainder` maka `value = 0`.

3. **`categories`**
   - Kolom: `id`, `user_id`, `template_id`, `name` (`string(100)`), `is_active` (`boolean`, default `true`), `timestamps`.
   - Constraint:
     - `UNIQUE (user_id, id)`
     - Composite FK `(user_id, template_id)` → `allocation_templates(user_id, id)`
     - Index `(user_id, template_id, is_active)`

4. **`periods`**
   - Kolom: `id`, `user_id` (FK → `users.id`), `start_date` (`date`), `end_date` (`date`, nullable; `null` = aktif), `salary` (`bigInteger`), `opening_balance` (`bigInteger`, default `0`), `timestamps`.
   - Constraint:
     - `UNIQUE (user_id, id)`
     - Partial unique: **hanya 1 periode aktif per user** (`CREATE UNIQUE INDEX ... ON periods (user_id) WHERE end_date IS NULL`).
     - `CHECK`: `salary > 0` dan `(end_date IS NULL OR end_date >= start_date)`.

5. **`allocations`** *(snapshot template saat periode dimulai — mengubah template tidak memengaruhi periode lama)*
   - Kolom: `id`, `user_id`, `period_id`, `template_id`, `name` (`string(100)`), `type` (`string(20)`), `value` (`bigInteger`), `planned_amount` (`bigInteger`), `is_bill` (`boolean`), `sort_order` (`unsignedSmallInteger`, default `0`), `timestamps`.
   - Constraint:
     - `UNIQUE (user_id, id)`
     - `UNIQUE (period_id, template_id)`
     - Composite FK `(user_id, period_id)` → `periods(user_id, id)`
     - Composite FK `(user_id, template_id)` → `allocation_templates(user_id, id)`
     - `CHECK`: `planned_amount >= 0`.

6. **`transactions`**
   - Kolom: `id`, `user_id`, `period_id`, `allocation_id` (nullable), `category_id` (nullable), `type` (`string(20)`: `expense|income|adjustment`), `amount` (`bigInteger`), `payment_method` (`string(20)`, nullable untuk `adjustment`), `occurred_on` (`date`), `note` (`string(255)`, nullable), `is_bill_payment` (`boolean`, default `false`), `timestamps`.
   - Constraint:
     - Composite FK `(user_id, period_id)` → `periods(user_id, id)`
     - Composite FK `(user_id, allocation_id)` → `allocations(user_id, id)` *(di PostgreSQL default `MATCH SIMPLE`, sehingga `allocation_id = NULL` tetap valid)*
     - Composite FK `(user_id, category_id)` → `categories(user_id, id)`
     - Partial unique: **pembayaran tagihan tidak boleh dobel** (`CREATE UNIQUE INDEX ... ON transactions (allocation_id) WHERE is_bill_payment = true`).
     - `CHECK`:
       - `(type IN ('expense', 'income') AND amount > 0) OR (type = 'adjustment' AND amount <> 0)`
       - `(type = 'expense' AND allocation_id IS NOT NULL) OR (type IN ('income', 'adjustment') AND allocation_id IS NULL)`
       - `(NOT is_bill_payment) OR (type = 'expense' AND allocation_id IS NOT NULL)`
     - Index: `(user_id, period_id, occurred_on DESC)`, `(period_id, allocation_id)`, `(period_id, category_id)`.

7. **`balance_checks`**
   - Kolom: `id`, `user_id`, `period_id`, `actual_balance` (`bigInteger`), `expected_balance` (`bigInteger`), `checked_at` (`timestamp`), `timestamps`.
   - Constraint:
     - Composite FK `(user_id, period_id)` → `periods(user_id, id)`
     - Index `(period_id, checked_at DESC)`.

### B. Enums (`app/Enums/`)

Backed string enum dengan key TitleCase sesuai konvensi PHP di `AGENTS.md`:
- `AllocationType`: `Fixed = 'fixed'`, `Percent = 'percent'`, `Remainder = 'remainder'`
- `TransactionType`: `Expense = 'expense'`, `Income = 'income'`, `Adjustment = 'adjustment'`
- `PaymentMethod`: `Qris = 'qris'`, `Ewallet = 'ewallet'`, `Transfer = 'transfer'`, `Cash = 'cash'`

### C. Models, Pure Domain Logic, & Actions

- **Models (`app/Models/`)** — memakai `#[Fillable]` **tanpa `user_id`**, method `casts()`, dan Factory dengan custom states:
  - `User` — tambah `timezone`, relasi `allocationTemplates()`, `categories()`, `periods()`, `activePeriod()` (`hasOne()->whereNull('end_date')`), `allocations()`, `transactions()`, `balanceChecks()`.
  - `AllocationTemplate`, `Category`, `Period`, `Allocation`, `Transaction`, `BalanceCheck`.
- **Perhitungan murni tanpa DB (`app/Support/Budget/`)**:
  - `DefaultTemplateCatalog` — definisi 8 pos default dari `AGENTS.md`.
  - `SalarySplitCalculator` — menghitung jatah `fixed`, `percent` (`intdiv($salary * $bp, 10_000)`), dan `remainder`; menolak jika bukan tepat 1 `remainder` atau hasil `< 0` sambil mengembalikan nominal kekurangan.
  - `BalanceReconciler` — menghitung `expected_balance = opening_balance + salary + income + adjustment - expense` dan `difference = actual_balance - expected_balance`.
  - `BudgetSummaryCalculator` — menghitung sisa per pos (`planned_amount - expense`), flag overbudget, agregasi per kategori, 5 pengeluaran terbesar, total adjustment "Tidak diketahui", dan delta vs periode sebelumnya.
- **Actions (`app/Actions/Budget/`)** — 1 aksi bisnis per class:
  - `SeedDefaultTemplatesForUser`
  - `SaveAllocationTemplate`, `DeactivateAllocationTemplate`
  - `SaveCategory`, `DeactivateCategory`
  - `StartNewPeriod` (tutup periode aktif lama + buat periode baru + snapshot `allocations` secara atomik)
  - `RecordTransaction`, `UpdateTransaction`, `DeleteTransaction`
  - `PayBillAllocation` (buat 1 transaksi `is_bill_payment = true`)
  - `RecordBalanceCheck` (simpan cek saldo + opsi buat `adjustment` "Tidak diketahui")

### D. Policies (`app/Policies/`)

Semua model milik user punya Policy sendiri (auto-discovered oleh Laravel):
- `AllocationTemplatePolicy`, `CategoryPolicy`, `PeriodPolicy`, `AllocationPolicy`, `TransactionPolicy`, `BalanceCheckPolicy`.

Prinsip:
- `viewAny` / `create` → `true` untuk user login (query tetap wajib lewat relasi `$request->user()->...()`).
- `view` / `update` / `delete` / `deactivate` / `payBill` → wajib `$model->user_id === $user->id`, ditambah aturan domain (mis. `payBill` hanya untuk `$allocation->is_bill` pada periode aktif; edit/hapus transaksi hanya pada periode aktif).
- Setiap Form Request yang menerima ID relasi (`allocation_id`, `category_id`, `template_id`) wajib memvalidasi `Rule::exists(...)->where('user_id', $request->user()->id)`.

### E. Routes (`routes/budget.php`, di-`require` dari `routes/web.php`)

Seluruh route berada di bawah `middleware(['auth', 'verified'])` dengan named routes agar Wayfinder otomatis menghasilkan helper bertipe di `@/routes` dan `@/actions`:

| Method | URI | Route Name | Controller | Fungsi |
|---|---|---|---|---|
| `GET` | `/dashboard` | `dashboard` | `DashboardController@show` | Ringkasan periode aktif, checklist tagihan/tabungan, top 5, evaluasi singkat |
| `GET` | `/templates` | `templates.index` | `AllocationTemplateController@index` | Kelola template alokasi & kategori |
| `POST` | `/templates/seed-defaults` | `templates.seed-defaults` | `AllocationTemplateController@seedDefaults` | Isi 8 pos default sekali klik |
| `POST` | `/templates` | `templates.store` | `AllocationTemplateController@store` | Tambah pos template |
| `PATCH` | `/templates/{template}` | `templates.update` | `AllocationTemplateController@update` | Ubah pos template |
| `PATCH` | `/templates/{template}/deactivate` | `templates.deactivate` | `AllocationTemplateController@deactivate` | Nonaktifkan pos template |
| `POST` | `/categories` | `categories.store` | `CategoryController@store` | Tambah kategori |
| `PATCH` | `/categories/{category}` | `categories.update` | `CategoryController@update` | Ubah kategori |
| `PATCH` | `/categories/{category}/deactivate` | `categories.deactivate` | `CategoryController@deactivate` | Nonaktifkan kategori |
| `GET` | `/periods` | `periods.index` | `PeriodController@index` | Daftar riwayat periode |
| `GET` | `/periods/create` | `periods.create` | `PeriodController@create` | Form mulai gajian baru |
| `POST` | `/periods` | `periods.store` | `PeriodController@store` | Tutup periode lama & buat periode baru |
| `GET` | `/periods/{period}` | `periods.show` | `PeriodController@show` | Evaluasi detail periode & perbandingan |
| `POST` | `/allocations/{allocation}/pay` | `allocations.pay` | `BillPaymentController@store` | Tandai tagihan dibayar (1 transaksi) |
| `GET` | `/transactions` | `transactions.index` | `TransactionController@index` | Riwayat & filter transaksi periode aktif |
| `POST` | `/transactions` | `transactions.store` | `TransactionController@store` | Catat pengeluaran/pemasukan/adjustment |
| `PATCH` | `/transactions/{transaction}` | `transactions.update` | `TransactionController@update` | Edit transaksi periode aktif |
| `DELETE` | `/transactions/{transaction}` | `transactions.destroy` | `TransactionController@destroy` | Hapus transaksi periode aktif |
| `GET` | `/balance-checks` | `balance-checks.index` | `BalanceCheckController@index` | Form & riwayat cek saldo mingguan |
| `POST` | `/balance-checks` | `balance-checks.store` | `BalanceCheckController@store` | Simpan cek saldo (+ opsi adjustment) |

Plus perluasan `PATCH /settings/profile` (`app/Http/Controllers/Settings/ProfileController.php`) untuk menyimpan `timezone` user.

### F. Artisan Commands (`app/Console/Commands/`)

1. **`budget:seed-defaults {email}`** — mengisi 8 template default untuk user tertentu (membantu setup lokal/staging tanpa tinker manual, memanggil `SeedDefaultTemplatesForUser`).
2. **`budget:check-integrity`** *(opsional, read-only)* — memeriksa invarian data di DB (tidak ada user dengan >1 periode aktif, tidak ada tagihan terbayar ganda, `expected_balance` konsisten) tanpa pernah menulis nominal atau catatan transaksi ke log.

---

## 3. Checklist Langkah Pengerjaan

Setiap langkah dirancang kecil, utuh, punya test sendiri, dan cocok menjadi satu commit (format Conventional Commits sesuai `AGENTS.md`).

### Fase 0 — Fondasi Proyek
- [x] **1. Setup platform & PostgreSQL**: set `config.platform.php = "8.3.0"` di `composer.json`, ubah konfigurasi database `.env.example`, `.env`, dan `phpunit.xml` ke PostgreSQL (`pgsql`) dengan database test terpisah (mis. `budget_planner_test`). *Verifikasi: `php artisan migrate:fresh` dan `php artisan test --compact` lolos di PostgreSQL.*
- [x] **2. User `timezone` & hardening Inertia props**: buat migration tambah kolom `timezone` di `users`, update `ProfileUpdateRequest` & `HandleInertiaRequests` (kirim field user minimal saja). *Verifikasi: `ProfileUpdateTest` lolos.*

### Fase 1 — Pure Domain Logic (`app/Support/Budget` + `app/Enums`)
- [x] **3. Enums & katalog default**: buat `AllocationType`, `TransactionType`, `PaymentMethod`, dan `DefaultTemplateCatalog`. *Verifikasi: unit test memastikan 8 pos default & tepat 1 `remainder`.*
- [x] **4. `SalarySplitCalculator`**: hitung `fixed`, `percent` (basis poin, floor via `intdiv`), `remainder`, serta validasi kasus gaji kurang. *Verifikasi: unit test kasus normal, pembulatan bawah, gaji pas (`remainder = 0`), gaji kurang (cek nominal kekurangan), tanpa `remainder`, dan `> 1 remainder`.*
- [x] **5. `BalanceReconciler` & `BudgetSummaryCalculator`**: rumus sisa pos, flag overbudget, `expected_balance`, selisih saldo, top 5 pengeluaran, total "Tidak diketahui", dan delta vs periode sebelumnya. *Verifikasi: unit test semua rumus & edge case.*

### Fase 2 — Skema Database, Models, Factories, & Policies
- [x] **6. `AllocationTemplate` & `Category`**: migration, model, factory, dan policy. *Verifikasi: feature test constraint DB, deactivate (bukan hapus), & isolasi user A vs B.*
- [x] **7. `Period` & `Allocation`**: migration, model, factory, dan policy. *Verifikasi: feature test partial unique 1 periode aktif, unique `(period_id, template_id)`, & composite FK lintas user ditolak.*
- [x] **8. `Transaction` & `BalanceCheck`**: migration, model, factory, dan policy. *Verifikasi: feature test constraint `amount`, partial unique `is_bill_payment`, & isolasi user A vs B.*

### Fase 3 — Backend Fitur Inti (Actions, Requests, Controllers, Routes)
- [x] **9. Kelola Template & Kategori**: seed 8 pos default, CRUD, deactivate, serta penjagaan invarian tepat 1 `remainder` aktif. *Verifikasi: feature test & policy test.*
- [x] **10. Mulai Periode Gajian (`StartNewPeriod`)**: tutup periode lama, buat periode baru + snapshot `allocations` secara atomik, tolak saat gaji kurang, dan pastikan ubah template setelahnya tidak mengubah periode yang sudah ada. *Verifikasi: feature test.*
- [x] **11. Catat Transaksi (`RecordTransaction`)**: support `expense`/`income`/`adjustment`, prefill metode bayar terakhir, tetap tersimpan dengan peringatan jika jatah pos minus. *Verifikasi: feature test + IDOR test (user A tidak bisa memakai `allocation_id`/`category_id` milik user B).*
- [x] **12. Checklist Tagihan (`PayBillAllocation`)**: buat tepat 1 transaksi `is_bill_payment = true`, cegah pembayaran ganda. *Verifikasi: feature test termasuk simulasi double-submit.*
- [x] **13. Cek Saldo Mingguan (`RecordBalanceCheck`)**: simpan cek saldo, hitung selisih, dan opsi membuat `adjustment` "Tidak diketahui". *Verifikasi: feature test.*
- [x] **14. Dashboard & Evaluasi Periode**: `DashboardController@show` dan `PeriodController@index/show` (sisa pos, total per kategori, top 5, total tidak diketahui, perbandingan periode lalu). *Verifikasi: feature test.*

### Fase 4 — Frontend Inertia v3 + Vue 3 + Tailwind v4 (Mobile-First 360px)
- [x] **15. Tema Pixeled & Pastel + komponen dasar budget**: terapkan token `docs/design-guide.md` di `resources/css/app.css` & `app.blade.php`, formatter `Rp1.500.000`, input nominal (`inputmode="numeric"`, touch target minimal 44px), `PixelProgressBar`, state loading/kosong/error, dan navigasi mobile.
- [x] **16. Halaman Template & Kategori**: daftar, form tambah/edit/deactivate, dan aksi pakai template default.
- [x] **17. Flow Gajian (`periods/Create.vue`)**: input gaji/tanggal/saldo awal, preview pembagian gaji, dan tampilan pesan kekurangan bila remainder negatif.
- [x] **18. Dashboard + Checklist + Quick-Add Pengeluaran**: tombol `+` cepat, metode bayar terakhir terpilih otomatis, peringatan jatah pos minus, dan checklist tabungan/tagihan.
- [x] **19. Halaman Transaksi, Cek Saldo Mingguan, & Evaluasi/Riwayat Periode**: daftar/filter transaksi, form cek saldo & adjustment, serta ringkasan dan perbandingan periode.

### Fase 5 — Command Utilitas & Final Verification
- [x] **20. Command utilitas & verifikasi akhir**: buat `budget:seed-defaults` (+ opsional `budget:check-integrity`), audit keamanan log dan Inertia props, lalu pastikan `composer ci:check` dan `npm run build` lolos 100%.

---

## 4. Strategi Branching (GitHub Flow)

- **`main`** selalu hijau (`composer ci:check && npm run build` lolos); perubahan masuk lewat Pull Request, tidak push langsung ke `main`.
- **Branch pendek** per slice kecil: `feat/...`, `fix/...`, `chore/...`, `docs/...`, lalu hapus branch setelah PR di-merge.
- Fase 0–2 dikerjakan per fondasi; mulai Fase 3–4 menggunakan **vertical slice** (backend + test + UI dalam 1 branch fitur utuh).

| Urutan | Nama Branch | Cakupan Checklist |
|---|---|---|
| 1 | `chore/setup-foundation` | Langkah 1–2 + dokumen rencana |
| 2 | `feat/budget-domain-engine` | Langkah 3–5 (Enums + `app/Support/Budget` + unit tests) |
| 3 | `feat/budget-schema-models` | Langkah 6–8 (Migrations PostgreSQL, Models, Factories, Policies) |
| 4 | `feat/budget-ui-primitives` | Langkah 15 (formatter `Rp`, input numerik `44px`, navigasi mobile) |
| 5 | `feat/templates-categories` | Langkah 9 + 16 (Template & Kategori + seed 8 default) |
| 6 | `feat/payday-period` | Langkah 10 + 17 (Mulai gajian, validasi gaji kurang, snapshot alokasi) |
| 7 | `feat/transactions` | Langkah 11 + sebagian 19 (Catat/edit/hapus transaksi + riwayat) |
| 8 | `feat/dashboard-bills` | Langkah 12 + 14 + 18 (Dashboard aktif, checklist tagihan/tabungan, top 5) |
| 9 | `feat/balance-check` | Langkah 13 + bagian cek saldo di 19 (Cek saldo mingguan & adjustment) |
| 10 | `feat/period-evaluation` | Bagian evaluasi di 14 + 19 + Langkah 20 (Riwayat/perbandingan & command CLI) |

---

## 5. Kasus Tepi (Edge Cases) yang Perlu Diwaspadai

1. **Isolasi Database Testing PostgreSQL & Verifikasi Constraint**:
   Pastikan `phpunit.xml` menunjuk ke database PostgreSQL khusus testing (terpisah dari DB lokal) agar `RefreshDatabase` tidak menghapus data development. Seluruh partial unique index (`WHERE end_date IS NULL`, `WHERE is_bill_payment = true`), composite FK dengan `NULL` (`MATCH SIMPLE`), dan `CHECK` constraint wajib diuji langsung di PostgreSQL lewat feature test.
2. **Pembulatan Basis Poin & Batas Integer**:
   Wajib memakai `intdiv($salary * $bp, 10_000)` (tanpa float). Sisa pembulatan ke bawah otomatis masuk ke `remainder` sehingga `SUM(planned_amount) === salary` selalu tepat. Batasi `salary` di validasi (mis. `max:1_000_000_000_000`) agar perkalian `$salary * 10_000` aman dari integer overflow 64-bit.
3. **Invarian Tepat 1 Pos `remainder` Aktif**:
   Cegah user menonaktifkan satu-satunya pos `remainder`, mengubah tipenya tanpa pengganti, atau mengaktifkan `remainder` kedua.
4. **Race Condition di Mobile (Double-Tap)**:
   Klik ganda tombol "Mulai Periode" atau "Tandai Dibayar" pada koneksi lambat dapat memicu 2 request bersamaan. Mitigasi: `DB::transaction()` + `lockForUpdate()` pada record induk + partial unique index DB + tangkap `UniqueConstraintViolationException` menjadi pesan ramah, bukan HTTP 500.
5. **Template/Kategori Baru di Tengah Periode Berjalan**:
   Karena periode aktif menyimpan *snapshot* (`allocations`), template/kategori baru yang ditambahkan setelah periode berjalan tidak otomatis punya baris di `allocations` periode aktif (aturan #7). Dropdown kategori pada form cepat pengeluaran harus dibatasi hanya pada kategori yang `template_id`-nya ada di `allocations` periode aktif.
6. **Tanggal & Zona Waktu (`Asia/Jakarta`)**:
   Default `occurred_on` dan `start_date` wajib memakai `now($user->timezone)->toDateString()`, bukan UTC server (menghindari transaksi jam 00:00–06:59 WIB tercatat kemarin). Saat memulai periode baru pada hari yang sama dengan `start_date` periode lama, `end_date` periode lama tidak boleh lebih kecil dari `start_date`-nya (`end_date >= start_date`).
7. **Transaksi pada Periode yang Sudah Ditutup**:
   Jika transaksi di periode lama masih bisa diubah/dihapus, riwayat evaluasi dan `opening_balance` periode berikutnya bisa tidak konsisten. Transaksi periode tertutup sebaiknya dibuat **read-only**.
8. **Rekonsiliasi Saldo & Pos "Tabungan & Invest"**:
   Di `ERD.md`, *Saldo asli* = rekening harian + e-wallet + tunai (**tanpa rekening tabungan**). Agar rumus `expected_balance` cocok, transfer ke tabungan harus dicatat sebagai transaksi keluar (lewat checklist tabungan di `USER_FLOW.md`), sehingga pos "Tabungan & Invest" idealnya memakai `is_bill = true` pada template default.
9. **Edit/Hapus Transaksi Pembayaran Tagihan**:
   Nominal aktual tagihan (mis. listrik Rp215.000 vs rencana Rp200.000) sering sedikit berbeda dari `planned_amount`; jika transaksi `is_bill_payment = true` dihapus, tagihan otomatis kembali berstatus belum dibayar.
10. **Privasi & Keamanan Data Keuangan**:
    Jangan pernah log nominal, gaji, saldo, atau `note` transaksi (termasuk di exception handler/debug log). Validasi `exists` di semua Form Request wajib scoped ke `user_id` (dan `period_id` aktif bila relevan); seluruh props Inertia disaring hanya field yang dipakai UI.

---

## 6. Keputusan Desain

Keputusan yang sudah final dan yang masih perlu dikonfirmasi sebelum implementasi Fase 1 / Fase 2:

- [x] **Database lokal, testing, & production**: **PostgreSQL** (`pgsql`), dengan database testing terpisah di `phpunit.xml` agar seluruh constraint DB teruji langsung.
- [x] **Pos "Tabungan & Invest"**: setuju dijadikan `is_bill = true` pada template default agar muncul di checklist tabungan & tagihan serta cocok dengan rumus saldo harian?
- [x] **Nominal saat menandai tagihan "Dibayar"**: apakah default-nya `planned_amount` dan boleh disesuaikan nominal aktualnya saat konfirmasi?
- [x] **`payment_method` pada transaksi `adjustment`**: setuju dibuat `nullable` khusus tipe `adjustment` (dan wajib untuk `expense`/`income`)?

---

## 7. Roadmap Pengembangan — Notifikasi Email (Pasca-MVP)

Pengembangan lanjutan untuk mengirim pengingat berkala dan peringatan penting lewat email tanpa membuat inbox menjadi spam (bukan notifikasi untuk setiap transaksi).

### Prinsip Privasi & Arsitektur Notifikasi

1. **Preferensi opt-in/toggle per user**: User dapat menyalakan/mematikan setiap jenis notifikasi email, memilih hari pengingat cek saldo mingguan, dan mengatur toggle privasi **"Sertakan nominal rupiah di email"** (default **nonaktif** — email hanya menampilkan status atau persentase).
2. **Anti-dobel (*Idempotency*)**: Setiap pengiriman dicatat di tabel PostgreSQL `notification_deliveries` dengan unique constraint `(user_id, period_id, notification_type, dedupe_key)` agar retry queue atau eksekusi ulang scheduler tidak pernah mengirim email kembar.
3. **Queue & Zona Waktu**: Gunakan Laravel 13 `Notification` + `ShouldQueue` (tabel `jobs` PostgreSQL) dan penjadwalan di `routes/console.php` yang berjalan per jam dengan mengecek jam lokal masing-masing `users.timezone` (default `Asia/Jakarta`).
4. **Privasi Log**: Tetap dilarang menulis nominal rupiah, gaji, saldo, atau catatan transaksi ke log aplikasi maupun pesan error queue.
5. **Provider Production**: Gunakan layanan SMTP/API transaksional seperti Resend atau Postmark saat deployment production.

### Checklist Pengembangan (Fondasi + Prioritas 1–5)

- [ ] **Fondasi — Preferensi, Idempotency Log, & Halaman Settings Notifikasi**: buat migration `user_notification_preferences` & `notification_deliveries` (PostgreSQL, unique constraint anti-dobel, composite FK `(user_id, period_id)` bila `period_id` terisi), Model, Policy, Form Request, serta halaman Settings **Notifikasi** (toggle tiap jenis email, hari pengingat mingguan, dan toggle privasi nominal). *Verifikasi: feature test isolasi user A vs B, simpan preferensi, & penolakan duplicate delivery key di PostgreSQL.*
- [ ] **Prioritas 1 — Pengingat Cek Saldo Mingguan**: buat `Notification` + scheduled command yang mengirim email mingguan sesuai hari & `users.timezone` user, **hanya jika** user memiliki periode aktif dan belum melakukan cek saldo dalam `>= 7` hari terakhir. Isi email memuat jarak hari sejak cek saldo terakhir dan tombol langsung ke `/balance-checks`. *Verifikasi: feature test dengan `Notification::fake()` untuk kondisi belum cek >= 7 hari, sudah cek < 7 hari, preferensi nonaktif, zona waktu berbeda, dan anti-dobel.*
- [ ] **Prioritas 2 — Pengingat Tagihan & Tabungan Belum Lunas**: kirim email pada `H+3` atau `H+5` sejak `start_date` periode aktif (atau `H-2` jika nanti ditambahkan kolom opsional `due_day` pada `allocation_templates`), **hanya jika** masih terdapat pos `is_bill = true` berstatus `Belum bayar`. Isi email menampilkan daftar nama pos yang belum lunas dan tombol ke `/dashboard`. *Verifikasi: feature test dengan `Notification::fake()` untuk kondisi sebagian belum lunas, seluruhnya sudah lunas (tidak kirim), dan anti-dobel per periode.*
- [ ] **Prioritas 3 — Peringatan Pos Hampir Habis / Minus**: kirim via queue setelah `RecordTransaction` ketika pemakaian suatu pos menembus ambang **80%** (peringatan) atau **>100% / Minus** (overbudget). Maksimal **1 kali per ambang per pos per periode** (`dedupe_key` memuat `allocation_id` + level ambang), menghormati toggle privasi nominal. *Verifikasi: feature test crossing 80%, crossing >100%, transaksi lanjutan di ambang sama tidak mengirim ulang, dan toggle tanpa nominal.*
- [ ] **Prioritas 4 — Ringkasan Evaluasi Akhir Periode**: kirim email otomatis saat periode lama ditutup ketika `StartNewPeriod` dijalankan. Isi email merangkum persentase jatah terpakai, status checklist tagihan (mis. `5/5 lunas`), 3 kategori terbesar, dan perbandingan terhadap periode sebelumnya (nominal disertakan hanya bila opt-in aktif). *Verifikasi: feature test integrasi `StartNewPeriod` dengan `Notification::fake()`, periode pertama tanpa pembanding, dan toggle privasi nominal.*
- [ ] **Prioritas 5 — Pengingat Mulai Periode Gajian Baru *(Opsional)***: tambahkan kolom opsional `payday_day` pada `user_notification_preferences` (atau gunakan fallback bila periode aktif sudah berjalan `> 30` hari) untuk mengingatkan user memulai periode baru agar transaksi bulan baru tidak tercatat di periode lama. *Verifikasi: feature test dengan `Notification::fake()` untuk `payday_day` aktif, fallback >30 hari, periode baru sudah dibuat (tidak kirim), dan anti-dobel per siklus.*

### Pemetaan Branch (GitHub Flow)

| Urutan | Nama Branch | Cakupan |
|---|---|---|
| 1 | `feat/email-notifications-foundation` | Preferensi, `notification_deliveries`, Policy, & Settings Notifikasi |
| 2 | `feat/notify-weekly-balance-check` | Prioritas 1 — Pengingat Cek Saldo Mingguan |
| 3 | `feat/notify-unpaid-bills` | Prioritas 2 — Pengingat Tagihan & Tabungan Belum Lunas |
| 4 | `feat/notify-budget-threshold` | Prioritas 3 — Peringatan Pos Hampir Habis / Minus |
| 5 | `feat/notify-period-summary` | Prioritas 4 — Ringkasan Evaluasi Akhir Periode |
| 6 | `feat/notify-payday-reminder` | Prioritas 5 — Pengingat Mulai Periode Gajian Baru *(Opsional)* |
