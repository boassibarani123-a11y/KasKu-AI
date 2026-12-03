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
    USERS ||--o{ AI_USAGE : "memakai kuota AI"
    WORKSPACES ||--o{ CATEGORY_CORRECTIONS : "belajar dari koreksi"
    CATEGORIES ||--o{ CATEGORY_CORRECTIONS : "target koreksi"
    WORKSPACES ||--o{ RECEIPT_SCANS : "punya"
    RECEIPT_SCANS |o--o| TRANSACTIONS : "menjadi"
    WORKSPACES ||--o{ AI_MESSAGES : "riwayat chat"
    WORKSPACES ||--o{ AI_INSIGHTS : "insight bulanan"
    WORKSPACES ||--o{ WALLETS : "punya"
    WORKSPACES ||--o{ WALLET_TRANSFERS : "punya"
    WALLETS ||--o{ WALLET_TRANSFERS : "asal/tujuan"
    WORKSPACES ||--o{ RECURRING_TRANSACTIONS : "punya"
    RECURRING_TRANSACTIONS ||--o{ TRANSACTIONS : "menghasilkan (client_ref)"
    WORKSPACES ||--o{ SAVINGS_GOALS : "punya"
    SAVINGS_GOALS ||--o{ GOAL_DEPOSITS : "setoran"
    USERS ||--o{ PUSH_SUBSCRIPTIONS : "perangkat notifikasi"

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
        string categorized_by "user | rule | ai | fallback, nullable"
        string type "income | expense"
        bigint amount "rupiah"
        date transaction_date
        string wallet
        string note "nullable"
        string source "manual | import | scan | ai"
        uuid client_ref "nullable, unik per workspace (sinkron offline PWA)"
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
    AI_USAGE {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        string action "categorize | receipt | insight | chat"
        string status "queued | ok | invalid | unavailable"
        string provider "nullable"
        string model "nullable"
        int duration_ms "nullable"
        timestamps created_updated
    }
    CATEGORY_CORRECTIONS {
        bigint id PK
        bigint workspace_id FK
        string type
        string description_key "teks dinormalisasi"
        bigint category_id FK
        int hits
    }
    RECEIPT_SCANS {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        bigint transaction_id FK "nullable"
        string status "pending | processing | done | failed"
        string image_path "dihapus setelah disimpan"
        text ocr_text "nullable"
        json result "merchant, total, date"
        string error "nullable"
    }
    AI_MESSAGES {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        string role "user | assistant"
        text content "nullable saat pending"
        string status "pending | done | failed"
    }
    AI_INSIGHTS {
        bigint id PK
        bigint workspace_id FK
        date month
        json content "insight, tips"
        string source "ai | rule"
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
- Tabel AI (Tahap 4): `ai_usage` (log + kuota harian per user), `category_corrections`
  (koreksi kategori per workspace), `receipt_scans`, `ai_messages`, `ai_insights`. Semuanya
  memakai `workspace_id` + global scope yang sama. Detail: [AI.md](AI.md).
- Fitur keuangan lanjutan: `wallets` (saldo awal per dompet; `transactions.wallet` tetap teks nama
  dompet agar kompatibel), `wallet_transfers` (tidak dihitung sebagai pemasukan/pengeluaran),
  `recurring_transactions` (transaksi hasil jadwal memakai `client_ref` UUID v5 dari id + tanggal
  sehingga tidak bisa tercatat dua kali), `savings_goals` + `goal_deposits` (nominal bertanda: tarik = negatif).
- `push_subscriptions` milik user (bukan workspace): endpoint perangkat + kunci publik browser,
  `endpoint_hash` unik. Kolom `users.reminder_enabled`, `reminder_time`, `reminder_last_sent_on`.
- `ai_messages.meta` (JSON) menyimpan draf transaksi dari chat; draf tidak pernah disimpan sebagai transaksi otomatis.
