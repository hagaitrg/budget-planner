# ERD

```mermaid
erDiagram
  USERS ||--o{ ALLOCATION_TEMPLATES : punya
  USERS ||--o{ PERIODS : punya
  USERS ||--o{ CATEGORIES : punya
  PERIODS ||--|{ ALLOCATIONS : berisi
  ALLOCATION_TEMPLATES ||--o{ ALLOCATIONS : disalin
  ALLOCATION_TEMPLATES ||--o{ CATEGORIES : induk
  PERIODS ||--o{ TRANSACTIONS : mencatat
  ALLOCATIONS |o--o{ TRANSACTIONS : dipotong
  CATEGORIES |o--o{ TRANSACTIONS : mengelompokkan
  PERIODS ||--o{ BALANCE_CHECKS : dicek

  USERS {
    bigint id PK
    string email
    string timezone "default Asia/Jakarta"
  }
  ALLOCATION_TEMPLATES {
    bigint id PK
    bigint user_id FK
    string name
    string type "fixed, percent, remainder"
    bigint value "rupiah atau basis poin"
    boolean is_bill
    boolean is_active
  }
  PERIODS {
    bigint id PK
    bigint user_id FK
    date start_date
    date end_date "null = aktif"
    bigint salary
    bigint opening_balance
  }
  ALLOCATIONS {
    bigint id PK
    bigint user_id FK
    bigint period_id FK
    bigint template_id FK
    string name "salinan"
    string type "salinan"
    bigint value "salinan"
    bigint planned_amount
    boolean is_bill "salinan"
  }
  CATEGORIES {
    bigint id PK
    bigint user_id FK
    bigint template_id FK
    string name
    boolean is_active
  }
  TRANSACTIONS {
    bigint id PK
    bigint user_id FK
    bigint period_id FK
    bigint allocation_id FK "null untuk income dan adjustment"
    bigint category_id FK "opsional"
    string type "expense, income, adjustment"
    bigint amount
    string payment_method "qris, ewallet, transfer, cash"
    date occurred_on
    string note
    boolean is_bill_payment
  }
  BALANCE_CHECKS {
    bigint id PK
    bigint user_id FK
    bigint period_id FK
    bigint actual_balance
    bigint expected_balance
    timestamp checked_at
  }
```

## Constraint
- `amount > 0` untuk expense dan income; adjustment boleh negatif, tidak boleh 0.
- Unik: satu periode dengan `end_date IS NULL` per user.
- Unik: `(period_id, template_id)` di allocations.
- Unik parsial: `allocation_id` di transactions jika `is_bill_payment`.
- Foreign key menyertakan `user_id` agar tidak bisa merujuk data user lain.
- Data yang sudah dipakai dinonaktifkan, bukan dihapus.

## Rumus
- Sisa pos = planned_amount - total expense pada pos itu.
- Saldo seharusnya = opening_balance + salary + income + adjustment - expense.
- Selisih = saldo asli - saldo seharusnya.
- Saldo asli = total rekening harian, e-wallet, dan tunai (tanpa rekening tabungan).
- Unik parsial dibuat dengan `DB::statement` di migration PostgreSQL.
