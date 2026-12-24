# Design Guide — Cozy Pixel Ledger (Pixeled & Pastel)

> Referensi wajib untuk seluruh pekerjaan UI/frontend di Payday Budget Planner (Laravel 13 + Inertia 3 + Vue 3 + Tailwind CSS 4 + shadcn-vue `reka-ui`).
> Melengkapi aturan UI & Anti-AI-Slop di [AGENTS.md](../AGENTS.md).

---

## 1. Identitas Visual & Prinsip Inti

**Konsep:** *Cozy Pixel Ledger* — buku kas retro 16-bit bernuansa pastel hangat yang tajam, padat informasi, cepat dipindai, dan nyaman dioperasikan dengan satu tangan di ponsel (`360px+`).

**5 Prinsip Wajib:**
1. **Tegas & Pixel-Crisp**: sudut tajam (`--radius: 0px`), border solid `2px`, dan *hard pixel offset shadow* tanpa blur (`0px blur`).
2. **Pastel dengan Tinta Kontras Tinggi**: permukaan pastel hangat dipasangkan dengan warna tinta gelap (light mode) atau krem hangat (dark mode). Semua teks isi dan nominal wajib lolos **WCAG AA minimal `4.5:1`** (target AAA `7:1+` untuk nominal utama).
3. **Angka Rupiah Raja**: setiap nominal rupiah memakai format `Rp1.500.000` dengan `tabular-nums` dan font monospace agar kolom sejajar vertikal.
4. **Grounded & Anti-AI-Slop**: tanpa hero gradien neon ungu/indigo, tanpa floating pill badge / emoji sparkle (`✨`), tanpa `backdrop-blur` glassmorphism, tanpa grid 3 kartu generik bertinggi sama.
5. **Mobile-First & Tactile**: dirancang mulai lebar `360px`, semua target sentuh minimal `44×44px`, dan tombol memiliki efek tekan mekanis ala tombol handheld retro.

---

## 2. Sistem Warna (Pastel Tokens + Kontras Terverifikasi)

### A. Light Mode *(default — Cozy Cream Paper)*

| Token | Hex | Peran & Pasangan Tinta |
|---|---|---|
| `--background` | `#FAF6EE` | Latar halaman (warm cream) |
| `--card` / `--popover` | `#FFFDF9` | Permukaan kartu, sheet, modal |
| `--foreground` | `#1E1B2E` | Tinta utama (deep plum-charcoal, kontras > 15:1) |
| `--muted` | `#F1EBE0` | Latar area sekunder / header tabel |
| `--muted-foreground` | `#4E4766` | Teks sekunder / caption (kontras > 8:1) |
| `--border` | `#1E1B2E` | Border utama `2px` pada kartu, tombol, input |
| `--border-subtle` | `#DDD4C2` | Garis pemisah tipis/dashed antar baris ledger |
| `--pixel-shadow` | `#1E1B2E` | Warna hard offset shadow |
| `--primary` / `--primary-foreground` | `#B8EBD0` / `#123325` | **Pastel Mint** — aksi utama, status aman, `Lunas` (hover `#9FE2BF`) |
| `--secondary` / `--secondary-foreground` | `#DDD8FF` / `#231A4E` | **Pastel Lavender** — aksi sekunder, label kategori, tipe `%` |
| `--accent` / `--accent-foreground` | `#FFE8A3` / `#472D04` | **Pastel Butter** — peringatan hampir habis, `Belum bayar` |
| `--destructive` / `--destructive-foreground` | `#FFC7D1` / `#5C1124` | **Pastel Rose-Coral** — jatah `Minus`, error validasi (border kuat `#B82947`) |
| `--info` / `--info-foreground` | `#CBE8FF` / `#123252` | **Pastel Sky** — pos tabungan, `Fixed`, informasi netral |

### B. Dark Mode *(Night Slate-Plum — hindari `#000` dan jangan pakai `#6B7280`)*

| Token | Hex | Peran & Pasangan Tinta |
|---|---|---|
| `--background` | `#1A1826` | Latar halaman |
| `--card` / `--popover` | `#242134` | Permukaan kartu, sheet, modal |
| `--foreground` | `#F5F0E6` | Tinta utama (krem hangat, kontras > 14:1) |
| `--muted` | `#2F2B42` | Latar area sekunder / header tabel |
| `--muted-foreground` | `#C8C2DA` | Teks sekunder / caption (kontras > 8.5:1 — **dilarang** `#6B7280`) |
| `--border` | `#6E678F` | Border utama `2px` |
| `--border-subtle` | `#3E3957` | Garis pemisah tipis/dashed antar baris ledger |
| `--pixel-shadow` | `#0C0A14` | Warna hard offset shadow |
| `--primary` / `--primary-foreground` | `#8EE0B8` / `#102B1F` | **Mint** — aksi utama, aman, `Lunas` |
| `--secondary` / `--secondary-foreground` | `#C4BCFF` / `#1C1540` | **Lavender** — sekunder, kategori |
| `--accent` / `--accent-foreground` | `#F7D77E` / `#3B2404` | **Butter** — hampir habis, `Belum bayar` |
| `--destructive` / `--destructive-foreground` | `#FF9EB2` / `#4D0D1E` | **Rose** — jatah `Minus`, error (border kuat `#FF6B8A`) |
| `--info` / `--info-foreground` | `#9BD2FF` / `#0E2740` | **Sky** — tabungan, info |

### C. Palet Grafik & Pos (`--chart-1` s.d. `--chart-5`)

| Token | Light | Dark | Contoh Penggunaan |
|---|---|---|---|
| `--chart-1` | `#B8EBD0` | `#8EE0B8` | Tabungan & Invest / Sisa aman |
| `--chart-2` | `#CBE8FF` | `#9BD2FF` | Sewa Kost / Utilitas |
| `--chart-3` | `#FFE8A3` | `#F7D77E` | Kebutuhan Bulanan / Bensin |
| `--chart-4` | `#DDD8FF` | `#C4BCFF` | Keinginan / AI Subscription |
| `--chart-5` | `#FFC7D1` | `#FF9EB2` | Pengeluaran berlebih / Tidak diketahui |

*(Untuk grafik batang/segmen, selalu beri `border-2` warna `--border` agar batas pastel tetap tegas dan mudah dibedakan.)*

### D. Contoh Mapping ke `resources/css/app.css`

> Catatan: Terapkan token ini saat mengerjakan **Fase 4 — Langkah 15** di [rencana-fitur-inti.md](./rencana-fitur-inti.md).

```css
@theme inline {
    --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
    --font-pixel: 'Pixelify Sans', 'Silkscreen', ui-monospace, monospace;
    --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;

    --radius-lg: var(--radius);
    --radius-md: var(--radius);
    --radius-sm: var(--radius);

    --color-background: var(--background);
    --color-foreground: var(--foreground);
    --color-card: var(--card);
    --color-card-foreground: var(--card-foreground);
    --color-popover: var(--popover);
    --color-popover-foreground: var(--popover-foreground);
    --color-primary: var(--primary);
    --color-primary-foreground: var(--primary-foreground);
    --color-secondary: var(--secondary);
    --color-secondary-foreground: var(--secondary-foreground);
    --color-muted: var(--muted);
    --color-muted-foreground: var(--muted-foreground);
    --color-accent: var(--accent);
    --color-accent-foreground: var(--accent-foreground);
    --color-destructive: var(--destructive);
    --color-destructive-foreground: var(--destructive-foreground);
    --color-info: var(--info);
    --color-info-foreground: var(--info-foreground);
    --color-border: var(--border);
    --color-border-subtle: var(--border-subtle);
    --color-input: var(--input);
    --color-ring: var(--ring);
}

:root {
    --background: #faf6ee;
    --foreground: #1e1b2e;
    --card: #fffdf9;
    --card-foreground: #1e1b2e;
    --popover: #fffdf9;
    --popover-foreground: #1e1b2e;
    --primary: #b8ebd0;
    --primary-foreground: #123325;
    --secondary: #ddd8ff;
    --secondary-foreground: #231a4e;
    --muted: #f1ebe0;
    --muted-foreground: #4e4766;
    --accent: #ffe8a3;
    --accent-foreground: #472d04;
    --destructive: #ffc7d1;
    --destructive-foreground: #5c1124;
    --info: #cbe8ff;
    --info-foreground: #123252;
    --border: #1e1b2e;
    --border-subtle: #ddd4c2;
    --input: #1e1b2e;
    --ring: #1e1b2e;
    --pixel-shadow: #1e1b2e;
    --radius: 0px;
}

.dark {
    --background: #1a1826;
    --foreground: #f5f0e6;
    --card: #242134;
    --card-foreground: #f5f0e6;
    --popover: #242134;
    --popover-foreground: #f5f0e6;
    --primary: #8ee0b8;
    --primary-foreground: #102b1f;
    --secondary: #c4bcff;
    --secondary-foreground: #1c1540;
    --muted: #2f2b42;
    --muted-foreground: #c8c2da;
    --accent: #f7d77e;
    --accent-foreground: #3b2404;
    --destructive: #ff9eb2;
    --destructive-foreground: #4d0d1e;
    --info: #9bd2ff;
    --info-foreground: #0e2740;
    --border: #6e678f;
    --border-subtle: #3e3957;
    --input: #6e678f;
    --ring: #f5f0e6;
    --pixel-shadow: #0c0a14;
    --radius: 0px;
}
```

**Sinkronisasi `resources/views/app.blade.php`:**
Ubah inline `<style>` fallback agar sesuai warna canvas baru dan tidak terjadi flash putih saat dark mode:
```css
html { background-color: #faf6ee; }
html.dark { background-color: #1a1826; }
```

---

## 3. Tipografi Hybrid (Pixel + Keterbacaan Finansial)

Pendekatan hybrid menjaga nuansa *pixeled* yang kuat tanpa mengorbankan kecepatan membaca nominal rupiah.

| Peran | Font Family | Kelas / Token | Aturan Pakai |
|---|---|---|---|
| Display, Judul Halaman, Header Kartu, Badge, Tombol Utama | `'Pixelify Sans'` atau `'Silkscreen'` (fallback `'VT323', monospace`) | `font-pixel` | **Jangan** dipakai untuk paragraf panjang, deskripsi, atau catatan transaksi |
| Nominal Rupiah & Persentase | `'JetBrains Mono'` (fallback `'IBM Plex Mono', ui-monospace`) | `font-mono tabular-nums` | Wajib `tabular-nums` agar digit sejajar lurus |
| Teks Isi, Label Form, Catatan Transaksi | `'Instrument Sans'` *(sudah ada di starter kit)* | `font-sans` | Minimum `14px` (`text-sm`); input mobile wajib `16px` (`text-base`) agar iOS Safari tidak auto-zoom |

**Skala Ukuran:**
- **Hero Saldo / Sisa Jatah**: `28px–36px` (`text-3xl sm:text-4xl`), `font-mono font-bold tabular-nums leading-tight`
- **Judul Halaman**: `20px–24px` (`text-xl sm:text-2xl`), `font-pixel font-semibold tracking-wide`
- **Header Seksi / Label Kartu**: `12px–13px` (`text-xs`), `font-pixel uppercase tracking-wider`
- **Body & Baris Ledger**: `14px–15px` (`text-sm`), `font-sans` (nama pos/catatan) + `font-mono tabular-nums` (nominal)
- **Caption / Meta**: `12px` (`text-xs`), warna `--muted-foreground` (tetap ≥ `4.5:1`)

**Pemuatan Font:**
Konfigurasikan di `resources/views/app.blade.php` (selaras dengan `@fonts` starter kit) atau Google Fonts / self-hosted font sesuai kebijakan proyek. **Jangan menambah package npm font baru tanpa izin** (sesuai batasan di `AGENTS.md`).

---

## 4. Geometri Pixel, Border, Shadow, & Motion

- **Radius**: `--radius: 0px` di seluruh komponen (`Card`, `Button`, `Input`, `Select`, `Badge`, `Dialog`, `Sheet`, `Checkbox`). Hindari `rounded-full` — gunakan kotak tajam atau sudut bertingkat CSS bila diperlukan.
- **Border**:
  - Elemen utama (kartu, modal, tombol, input, badge): `border-2 border-border`.
  - Garis pemisah internal baris ledger/list: `border-b border-dashed border-border-subtle`.
- **Hard Pixel Shadow (0 blur)**:
  - `.pixel-shadow` → `box-shadow: 4px 4px 0 0 var(--pixel-shadow);` (kartu utama, dialog, drawer)
  - `.pixel-shadow-sm` → `box-shadow: 2px 2px 0 0 var(--pixel-shadow);` (tombol, badge, chip, kartu ringkas)
- **Tactile Press State (tombol & chip interaktif)**:
  ```css
  transition-transform duration-75
  active:translate-x-[2px] active:translate-y-[2px] active:shadow-none
  ```
- **Focus Ring Aksesibilitas**:
  ```css
  focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground
  ```
- **Latar Tekstur Halus (opsional)**:
  Grid titik/kotak `16px × 16px` dengan opacity maksimal `4%` di `body` — tetap solid, tidak mengganggu keterbacaan angka.

**Utilitas CSS Siap Pakai (`@layer components` di `resources/css/app.css`):**
```css
@layer components {
    .pixel-card {
        @apply rounded-none border-2 border-border bg-card text-card-foreground;
        box-shadow: 4px 4px 0 0 var(--pixel-shadow);
    }

    .pixel-btn {
        @apply inline-flex min-h-11 items-center justify-center gap-2 rounded-none border-2 border-border px-4 font-pixel text-sm font-semibold transition-transform duration-75;
        box-shadow: 2px 2px 0 0 var(--pixel-shadow);
    }

    .pixel-btn:active:not(:disabled) {
        transform: translate(2px, 2px);
        box-shadow: none;
    }

    .pixel-input {
        @apply min-h-12 w-full rounded-none border-2 border-input bg-card px-3 text-base text-foreground placeholder:text-muted-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground;
    }

    .pixel-badge {
        @apply inline-flex items-center rounded-none border-2 border-border px-2 py-0.5 font-pixel text-[11px] font-semibold uppercase tracking-wide;
        box-shadow: 2px 2px 0 0 var(--pixel-shadow);
    }
}
```

---

## 5. Katalog Komponen & Adaptasi Starter Kit (`shadcn-vue`)

**Aturan:** Adaptasi komponen bawaan di `resources/js/components/ui/` — **jangan** memasang library UI tambahan tanpa persetujuan.

### A. Adaptasi Komponen Bawaan
- `Button`: `rounded-none border-2 border-border`, hard shadow `2px`, tactile active state, `min-h-11` (`44px`) untuk tombol aksi mobile.
- `Card`: `rounded-none border-2 border-border bg-card pixel-shadow`. Hindari `shadow-sm` kabur bawaan.
- `Badge`: hanya untuk **status fungsional** (`LUNAS`, `BELUM BAYAR`, `MINUS`, `AKTIF`, `SELESAI`, `FIXED`, `%`, `SISA`). Tanpa emoji sparkle (`✨`).
- `Input` / `Select`: `rounded-none border-2`, tinggi minimal `44px–48px`, `text-base` di mobile.
- `Sheet` / `Dialog`: permukaan solid (`bg-popover`), border `2px`, **tanpa** `backdrop-blur` berat pada overlay (cukup overlay solid semi-transparan seperti `bg-black/45`).
- `Checkbox`: kotak tajam `24×24px` dengan area klik/label minimal `44px` tinggi (cocok untuk checklist tagihan/tabungan).
- `Skeleton`: kotak tajam `rounded-none border-2 border-border-subtle bg-muted animate-pulse`.
- `Sonner` (toast): gunakan styling persegi tajam dengan border `2px` dan warna pastel sesuai tipe (`success` mint, `warning` butter, `error` rose).

### B. Komponen Domain Budget (`resources/js/components/budget/`)
1. **`RupiahInput.vue`** — `inputmode="numeric"`, prefix `Rp`, auto-format `Rp1.500.000`, `font-mono tabular-nums text-base`, tinggi minimal `48px`, dan state error yang jelas.
2. **`PixelProgressBar.vue`** — meter sisa jatah ala HP bar 16-bit: tinggi `14px–16px`, border `2px`, terbagi segmen pixel diskrit.
   - `>= 30%` tersisa → Pastel Mint (`--primary`)
   - `< 30%` tersisa → Pastel Butter (`--accent`)
   - Minus (`< 0`) → Pastel Rose (`--destructive`) + pola garis miring (*striped*) sebagai penanda non-warna agar ramah buta warna.
3. **`StatusBadge.vue`** — pemetaan status domain ke warna pastel + border `2px`.
4. **`QuickExpenseDrawer.vue`** — bottom sheet di mobile (`Sheet side="bottom"`) / dialog di desktop. Fokus langsung ke `RupiahInput`, tombol kategori `>= 44px`, dan 4 chip metode bayar (`QRIS`, `E-Wallet`, `Transfer`, `Tunai`) dengan pilihan terakhir otomatis aktif.
5. **`MobileBottomNav.vue`** — bar bawah solid (`bg-card border-t-2 border-border`, **tanpa** `backdrop-blur`), tinggi `>= 60px`, tiap item `>= 44×44px`, tombol `+` tengah menonjol (Pastel Mint dengan border `2px` + `pixel-shadow-sm`).

### C. Ikonografi
- Gunakan `@lucide/vue` (sudah terpasang) dengan ukuran `16px`/`20px` dan `stroke-width="2.25"` agar tegas seimbang dengan border `2px`.
- Untuk ilustrasi *empty state* atau ikon domain sangat kecil (`16×16` / `32×32`), gunakan inline SVG kotak-kotak dengan `shape-rendering="crispEdges"`.

---

## 6. Blueprint Layout per Layar (Mobile-First `360px` → Desktop)

1. **Dashboard (`/dashboard`)** — komposisi asimetris *high-density*, **bukan** grid 3 kartu seragam:
   - *(1) Kartu Utama (dominan)*: Sisa Jatah Periode Aktif (angka besar `tabular-nums`), tanggal periode, dan 1 tombol cepat `+ Catat`.
   - *(2) Checklist Tabungan & Tagihan*: baris `>= 44px` dengan badge `LUNAS` (mint) / `BELUM BAYAR` (butter) dan aksi 1 tap.
   - *(3) Daftar Pos Alokasi*: nama pos, sisa rupiah rata kanan (`tabular-nums`), dan `PixelProgressBar`.
   - *(4) Ringkasan Evaluasi Singkat*: 5 pengeluaran terbesar, total "Tidak diketahui", dan selisih vs periode lalu.
2. **Template & Kategori (`/templates`)**:
   - Daftar padat dengan badge tipe (`FIXED` / `%` / `SISA`) dan tombol aksi `>= 44px`.
   - *Empty state* langsung menampilkan tombol utama **"Pakai 8 Pos Default"**.
3. **Mulai Gajian (`/periods/create`)**:
   - Form input gaji, tanggal gajian, dan saldo sebelum gajian.
   - Tabel preview pembagian gaji real-time (`tabular-nums`). Saat `remainder < 0`, tampilkan panel pastel rose yang menyebut nominal kekurangan eksak dan tombol simpan ditolak.
4. **Transaksi (`/transactions`)**, **Cek Saldo (`/balance-checks`)**, & **Evaluasi Periode (`/periods/{period}`)**:
   - Ledger padat berbaris (`border-b border-dashed`), filter ringkas di bagian atas, nominal rata kanan (`tabular-nums`).
5. **Welcome & Auth (`Welcome.vue`, `auth/*`)**:
   - Kartu pixel pastel solid di atas latar cream/grid halus.
   - Langsung tampilkan ringkasan nilai guna (1–2 kalimat) + tombol **Masuk** / **Daftar** — tanpa hero section gradien neon ungu/indigo.

---

## 7. State Wajib & Checklist QA UI

**State yang selalu harus ditangani:**
- **Loading**: skeleton kotak tajam (`rounded-none border-2`) sesuai bentuk konten.
- **Empty**: pesan singkat, jelas, opsional ikon pixel kecil (`<= 48px`), dan 1 tombol aksi utama.
- **Error Validasi** (gagal simpan, mis. gaji kurang): panel pastel rose dengan teks `--destructive-foreground` + daftar alasan spesifik.
- **Peringatan Jatah Minus** (transaksi **tetap tersimpan**): toast/banner pastel rose yang menyebut nominal kekurangan pos dan tetap menampilkan sisa saldo ter-update.

**Checklist Review UI sebelum commit:**
- [ ] Tampilan rapi dan tidak ada horizontal scroll di lebar `360px`.
- [ ] Semua tombol, link navigasi, chip metode bayar, dan checkbox memiliki target sentuh minimal `44px`.
- [ ] Input nominal memakai `inputmode="numeric"`, `text-base` (`16px`), dan format `Rp1.500.000`.
- [ ] Semua nominal rupiah memakai `font-mono tabular-nums`.
- [ ] Kontras teks dan nominal lolos `>= 4.5:1` di **light mode** dan **dark mode** (tidak ada `#6B7280` untuk teks penting di latar gelap).
- [ ] Sudut komponen `0px`, border `2px`, hard shadow tanpa blur, dan tidak ada `backdrop-blur` berlebihan.
- [ ] Tidak ada gradien neon ungu/indigo, badge sparkle (`✨`), atau grid 3 kartu generik bertinggi sama.
- [ ] State loading, empty, error, dan jatah minus sudah ditangani.
