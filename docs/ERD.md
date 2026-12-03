# ERD KasKu AI

Entitas utama untuk tugas kuliah adalah **transactions** (CRUD lengkap + API).
Semua tabel data membawa `workspace_id` (multi-tenant); `transactions.user_id`
menyimpan siapa yang mencatat transaksi.

```mermaid
erDiagram
    USERS ||--o{ WORKSPACES : "memiliki (owner_id)"
    USERS ||--o{ WORKSPACE_USER : "anggota"
    WORKSPACES ||--o{ WORKSPACE_USER : "punya anggota"
    WORKSPACES ||--o{ CATEGORIES : "punya"
    WORKSPACES ||--o{ TRANSACTIONS : "punya"
    WORKSPACES ||--o{ BUDGETS : "punya"
    USERS ||--o{ TRANSACTIONS : "mencatat (user_id)"
    CATEGORIES |o--o{ TRANSACTIONS : "mengelompokkan"
    CATEGORIES ||--o{ BUDGETS : "dibatasi"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "token API (Sanctum)"
    USERS ||--o{ ORDERS : "membeli lisensi"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password "nullable (akun Google)"
        string google_id UK "nullable"
        bigint current_workspace_id
        timestamp trial_ends_at "nullable"
        timestamp lifetime_at "nullable"
        timestamps created_updated
    }
    WORKSPACES {
        bigint id PK
        bigint owner_id FK
        string name
        timestamps created_updated
    }
    WORKSPACE_USER {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        string role "owner | member"
    }
    CATEGORIES {
        bigint id PK
        bigint workspace_id FK
        string name
        string type "income | expense"
        string icon
        string color
        boolean is_default
    }
    TRANSACTIONS {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        bigint category_id FK "nullable"
        string type "income | expense"
        bigint amount "rupiah"
        date transaction_date
        string wallet
        string note "nullable"
        string source "manual | import | scan | ai"
        timestamps created_updated
    }
    BUDGETS {
        bigint id PK
        bigint workspace_id FK
        bigint category_id FK
        date month "tanggal 1"
        bigint amount
    }
    ORDERS {
        bigint id PK
        bigint user_id FK
        string order_code UK
        bigint amount
        string status "pending | paid | failed | expired"
        string midtrans_ref "nullable"
        string payment_type "nullable"
        timestamp paid_at "nullable"
        json raw_payload "nullable"
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string token UK
    }
```

## Catatan desain

- **transactions** memenuhi ketentuan kuliah: lebih dari 4 kolom data (`type`, `amount`,
  `transaction_date`, `wallet`, `note`, `category_id`, `source`) + `user_id` + `timestamps`.
- Isolasi data: trait `BelongsToWorkspace` memasang *global scope* `workspace_id` secara otomatis,
  ditambah policy per model. Data workspace lain selalu menghasilkan 404.
- `categories.type` harus sama dengan `transactions.type` (divalidasi di FormRequest).
- Menghapus kategori tidak menghapus transaksi (`category_id` menjadi NULL).
- `orders` milik user (lisensi per akun), bukan data workspace; tidak memakai `workspace_id`.
- Tabel `ai_usage` dan `category_corrections` menyusul di Tahap 4.
