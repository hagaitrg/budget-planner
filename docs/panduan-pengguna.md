# Panduan Pengguna — Payday Budget Planner

Selamat datang di **Payday Budget Planner**! Aplikasi ini dibuat khusus untuk membantu kamu menjawab satu pertanyaan penting setiap bulan:

> **"Uang gajian saya sebenarnya habis ke mana, ya?"**

Dirancang agar nyaman dipakai langsung dari HP, aplikasi ini berfokus pada **kecepatan mencatat pengeluaran** (cukup beberapa detik) dan **ringkasan yang mudah dibaca** — tanpa perlu ribet dengan rumus spreadsheet atau istilah akuntansi yang membingungkan.

---

## Kenalan Singkat: Cara Kerja "Amplop Gajian"

Bayangkan setiap kali gajian, kamu membagi uangmu ke dalam beberapa amplop digital:

1. **Periode Gajian**
   Hitungan anggaran berjalan **dari gajian ke gajian** (misalnya tanggal 25 bulan ini sampai tanggal 24 bulan depan), bukan kaku dari tanggal 1 sampai 30. Hanya ada **satu periode aktif** pada satu waktu.
2. **Template Pos Anggaran (Amplop)**
   Daftar pos tempat gajimu dibagi. Ada 3 jenis:
   - **Tetap** — jumlah rupiahnya selalu sama (contoh: Sewa Kost `Rp1.500.000`).
   - **Persen** — dihitung dari persentase gaji bersihmu (contoh: Keinginan `10% dari gaji`).
   - **Sisa Gaji** — otomatis menampung seluruh sisa uang setelah dikurangi semua pos Tetap dan Persen. Wajib ada **tepat satu** pos bertipe ini (contoh: Kebutuhan Bulanan).
3. **Kategori**
   Sub-kelompok kecil di dalam sebuah pos agar laporan pengeluaranmu lebih rapi (contoh: di dalam *Kebutuhan Bulanan* ada kategori *Makan Siang*, *Belanja Bulanan*, *Kopi*).
4. **Aman Mengubah Rencana Kapan Saja**
   Kalau kamu mengubah daftar template di tengah bulan, **anggaran periode yang sedang berjalan tidak akan berubah**. Perubahanmu baru berlaku saat kamu memulai gajian berikutnya.

---

## Panduan Langkah demi Langkah

### 1. Masuk & Mengatur Akun

- Buka alamat aplikasi. Jika belum masuk, kamu akan langsung diarahkan ke halaman **Masuk** (atau klik **Daftar** untuk membuat akun baru).
- Setelah masuk, kamu langsung berada di **Beranda (Dashboard)**.
- Di menu **Pengaturan**, kamu bisa:
  - Memperbarui **Profil** (nama, email, dan zona waktu — default `Asia/Jakarta` / WIB agar tanggal transaksi selalu tepat).
  - Mengatur **Keamanan** (password, verifikasi dua langkah / 2FA, dan passkey bila perangkatmu mendukung).
  - Memilih **Tampilan** (Mode Terang atau Mode Gelap sesuai kenyamanan mata).

---

### 2. Mengatur Pos & Kategori *(Menu: Pos / Template)*

Saat pertama kali menggunakan aplikasi, kamu belum punya pos anggaran.

- Klik tombol **`Pakai 8 Pos Default`** untuk langsung mengisi 8 pos siap pakai:

| Nama Pos | Jenis | Rencana Bawaan | Masuk Checklist? |
|---|---|---|---|
| Tabungan & Invest | Tetap | Rp3.000.000 | Ya |
| Keinginan | Persen | 10% dari gaji | Tidak |
| Sewa Kost | Tetap | Rp1.500.000 | Ya |
| Listrik | Tetap | Rp200.000 | Ya |
| AI Subscription | Tetap | Rp350.000 | Ya |
| Internet | Tetap | Rp200.000 | Ya |
| Bensin | Tetap | Rp250.000 | Tidak |
| Kebutuhan Bulanan | Sisa Gaji | Otomatis sisa gaji | Tidak |

- Kamu bebas menyesuaikan semuanya:
  - Klik **`Tambah Pos`** untuk membuat amplop baru.
  - Klik ikon **pensil** untuk mengubah nama, jenis, nominal, atau mencentang *"Tampilkan di checklist tagihan & tabungan"*.
  - Klik ikon **tombol daya (nonaktifkan)** bila sebuah pos sudah tidak dipakai. Pos lama **dinonaktifkan (bukan dihapus)** agar riwayat bulan-bulan sebelumnya tetap utuh.
  - Klik **`Kategori`** pada pos tertentu untuk menambahkan sub-kategori (mis. *Makan*, *Jajan*, *Laundry*).

> **Catatan:** Satu-satunya pos bertipe **Sisa Gaji** tidak bisa dinonaktifkan dan tidak bisa diganti menjadi tipe lain tanpa pengganti, karena pos ini menjadi tempat menampung sisa gajimu.

---

### 3. Memulai Periode Gajian *(Tombol `+` / Menu: Gajian Baru)*

Setiap kali gaji masuk ke rekeningmu, buat periode baru:

1. Masukkan **Gaji Bersih Diterima** (angka otomatis diformat seperti `Rp10.000.000`).
2. Masukkan **Saldo Sebelum Gajian** — jumlahkan uang yang sudah ada di **rekening harian, e-wallet, dan dompet tunai** sebelum gaji masuk *(jangan ikutkan rekening tabungan/investasi)*.
3. Cek **Tanggal Gajian** (otomatis terisi tanggal hari ini sesuai zona waktumu).
4. Perhatikan kotak **Simulasi Pembagian Gaji** di samping/bawah form:
   - Semua pos langsung dihitung otomatis.
   - Kalau muncul kotak merah muda **"Gaji Kurang"** beserta nominal kekurangannya, artinya total pos Tetap & Persen melebihi gajimu. Tombol simpan akan dikunci sampai kamu menyesuaikan pos di menu **Template**.
5. Bila sudah pas, klik **`Mulai Periode Gajian`**. Periode sebelumnya (jika ada) akan otomatis ditutup dengan rapi.

---

### 4. Mencatat Tabungan & Tagihan Rutin *(Checklist di Beranda)*

Di **Beranda**, semua pos yang kamu tandai sebagai tagihan/tabungan (termasuk *Tabungan & Invest*, *Sewa Kost*, *Listrik*, dll.) akan muncul di bagian **Checklist Tabungan & Tagihan**.

1. Setelah kamu benar-benar mentransfer tabungan atau membayar tagihan, tekan tombol **`Bayar`**.
2. Nominal akan otomatis terisi sesuai rencana. **Kamu bisa mengubahnya** bila tagihan aktual berbeda (misalnya rencana Listrik `Rp200.000`, tapi bayar aktual `Rp215.000`).
3. Pilih **Metode Bayar** lalu tekan **`Konfirmasi Lunas`**.
4. Status otomatis berubah menjadi **`Lunas`**, dan satu catatan pengeluaran langsung dibuat. Satu tagihan tidak bisa terbayar dua kali secara tidak sengaja.

> **Salah klik atau salah nominal?** Kamu bisa mengedit atau menghapus transaksinya di menu **Transaksi**. Jika transaksi pembayaran tagihan dihapus, statusnya di checklist otomatis kembali menjadi **`Belum bayar`**.

---

### 5. Mencatat Pengeluaran & Pemasukan Harian *(Tombol `+ Catat`)*

Inilah fitur yang paling sering kamu pakai sehari-hari:

1. Tekan tombol **`+ Catat`** dari Beranda atau menu Transaksi.
2. Pilih mode **`Pengeluaran`** (bawaan) atau **`Pemasukan`** (misalnya bonus atau transfer masuk tambahan).
3. Ketik **Nominal** memakai keypad angka.
4. Untuk pengeluaran, cukup ketuk salah satu tombol **Kategori Cepat** — pos anggarannya akan terpilih otomatis! *(Atau pilih langsung **Pos Alokasi** bila tanpa kategori.)*
5. **Metode Bayar** (`QRIS`, `E-Wallet`, `Transfer`, `Tunai`) otomatis memilih **metode terakhir yang kamu pakai** supaya lebih cepat.
6. Tanggal (hari ini) dan catatan singkat bersifat opsional.
7. Tekan **`Simpan Transaksi`**.

**Bagaimana kalau uang di suatu pos habis / minus?**
Aplikasi **tetap menyimpan** transaksimu (karena uangnya memang sudah keluar), lalu menampilkan peringatan nominal minus serta label **`Minus`** pada pos tersebut agar kamu bisa lebih berhati-hati.

**Mengubah atau Menghapus Catatan:**
Buka menu **Transaksi** untuk melihat seluruh riwayat periode aktif, memfilter berdasarkan tipe/pos/kategori, mengedit catatan, atau menghapus transaksi yang salah input.

---

### 6. Cek Saldo Mingguan *(Menu: Saldo / Cek Saldo)*

Supaya catatan di aplikasi selalu cocok dengan uang asli di dunia nyata, luangkan 1 menit seminggu sekali:

1. Buka menu **Saldo**.
2. Lihat angka **Saldo Seharusnya Saat Ini** (dihitung otomatis dari saldo awal + gaji + pemasukan + penyesuaian − semua pengeluaran).
3. Jumlahkan uang aslimu di **rekening harian + e-wallet + uang tunai** *(tanpa rekening tabungan)*, lalu masukkan ke kolom **Saldo Asli Sekarang**.
4. Lihat hasilnya:
   - **Cocok (`Rp0`)**: Mantap! Semua catatanmu akurat. Tekan **`Simpan Cek Saldo`**.
   - **Ada Selisih**:
     - Jika kamu **ingat** ada transaksi yang belum tercatat (mis. parkir atau jajan kecil), klik tautan **Catat dulu di Transaksi**, lalu kembali cek saldo.
     - Jika kamu benar-benar **lupa**, centang **"Buat penyesuaian otomatis: Tidak diketahui"** lalu simpan. Aplikasi akan mencatat selisihnya agar saldo aplikasi kembali akurat, dan angka ini nanti muncul pada laporan evaluasimu.

---

### 7. Evaluasi Sebelum Gajian Berikutnya *(Beranda & Menu: Periode)*

Sebelum menekan **Gajian Baru**, buka **Beranda** atau menu **Periode → pilih periode** untuk melihat gambaran utuh keuanganmu:

- **Sisa Jatah Keseluruhan** — berapa sisa uang terencana bulan ini.
- **5 Pengeluaran Terbesar** — pos atau kejadian yang paling menyedot uangmu.
- **Ringkasan per Kategori** — total belanja per jenis keperluan (Makan, Bensin, Kopi, dll.).
- **Total Tidak Diketahui** — seberapa banyak uang yang "hilang tanpa catatan" selama satu periode.
- **Perbandingan Periode Lalu** — apakah pengeluaran bulan ini lebih hemat atau lebih boros dibanding periode sebelumnya, lengkap dengan perubahan per kategori.

Dari evaluasi ini, kamu bisa kembali ke menu **Template** untuk menyesuaikan anggaran bulan depan (misalnya memperbesar pos *Listrik* atau memangkas pos *Keinginan*).

---

## Arti Warna & Label di Layar

Agar cepat terbaca hanya dalam sekilas pandang:

| Warna / Pola | Arti |
|---|---|
| **Hijau Mint** | Aman (sisa pos masih `>= 30%`), status **`Lunas`**, **`Aktif`**, saldo **`Cocok`**, atau pemasukan |
| **Kuning Mentega** | Waspada (sisa pos `< 30%`), status **`Belum bayar`**, ada **`Selisih`**, atau label **`Tagihan`** |
| **Merah Muda + garis miring** | Pos sudah melewati jatah (**`Minus`**), pesan kesalahan input, atau tombol hapus/nonaktifkan |
| **Biru Langit** | Informasi netral, pos bertipe **`Tetap`**, atau metode bayar yang sedang dipilih |
| **Ungu Pastel (Lavender)** | Pos bertipe **`Persen`**, kategori cepat, atau label penyesuaian |

---

## Tanya Jawab Singkat (FAQ)

**1. Kenapa rekening tabungan tidak boleh dihitung saat Cek Saldo?**
Karena setiap kali kamu menabung lewat checklist *Tabungan & Invest*, uang itu sudah dicatat keluar dari uang harianmu. Memasukkannya lagi ke *Saldo Asli* akan membuat selisih besar yang membingungkan.

**2. Kenapa saya tidak bisa menghapus pos template, hanya menonaktifkannya?**
Supaya catatan dan riwayat evaluasi bulan-bulan lalu yang pernah memakai pos tersebut tidak ikut rusak atau hilang.

**3. Saya baru membuat kategori baru, kenapa belum muncul di tombol Catat Cepat?**
Karena periode yang sedang berjalan memakai salinan pos saat gajian dimulai. Pos & kategori baru akan otomatis aktif ketika kamu memulai **Periode Gajian** berikutnya.

**4. Kenapa transaksi di periode bulan lalu tidak bisa diedit atau dihapus?**
Periode yang sudah ditutup dikunci sebagai arsip agar hasil evaluasi dan perhitungan saldo awal bulan berikutnya tetap konsisten.

**5. Apakah aplikasi ini meminta PIN, password bank, atau nomor kartu?**
**Tidak pernah.** Aplikasi ini sepenuhnya pencatatan manual dan **tidak** terhubung ke rekening bank. Jangan pernah menuliskan PIN, password, atau nomor kartu di kolom catatan.

**6. Saya tinggal di WITA atau WIT, bagaimana agar tanggal transaksi tidak salah hari?**
Buka menu **Pengaturan → Profil** dan ubah zona waktu sesuai lokasimu (`Asia/Makassar` untuk WITA, `Asia/Jayapura` untuk WIT).
