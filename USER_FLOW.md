# User Flow

## 1. Gajian
```mermaid
flowchart TD
  A[Login] --> B{Ada template?}
  B -- Belum --> C[Atur template dan kategori]
  B -- Sudah --> D[Input gaji, tanggal, saldo sebelum gajian]
  C --> D
  D --> E{Gaji cukup?}
  E -- Tidak --> F[Tampilkan kekurangan, ubah alokasi]
  F --> E
  E -- Ya --> G[Tutup periode lama, buat periode baru]
  G --> H[Checklist tabungan dan tagihan]
  H --> I[Dashboard]
```

## 2. Catat pengeluaran
```mermaid
flowchart TD
  A[Tombol +] --> B[Ketik nominal]
  B --> C[Pilih kategori]
  C --> D[Metode bayar terakhir terpilih otomatis]
  D --> E[Simpan]
  E --> F{Jatah pos minus?}
  F -- Ya --> G[Simpan tetap berhasil, tampilkan peringatan]
  F -- Tidak --> H[Tampilkan sisa jatah]
```

## 3. Cek saldo mingguan
```mermaid
flowchart TD
  A[Masukkan saldo asli] --> B{Ada selisih?}
  B -- Tidak --> C[Selesai]
  B -- Ya --> D{Ingat transaksinya?}
  D -- Ya --> E[Catat transaksi yang terlewat]
  E --> B
  D -- Tidak --> F[Buat adjustment: Tidak diketahui]
  F --> C
```

## 4. Evaluasi
Dashboard menampilkan total per kategori, 5 pengeluaran terbesar,
total tidak diketahui, dan perbandingan dengan periode lalu.
Dari sini user bisa mengubah template untuk periode berikutnya.
