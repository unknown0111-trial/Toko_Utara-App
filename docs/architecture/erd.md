# Entity Relationship Diagram (ERD) — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Diagram Relasi Entitas  
> **Cakupan:** Seluruh tabel inti Toko Utara sesuai PRD, DFD (`D1`–`D4`), dan baseline desain. (Tabel modul luar scope seperti `expenses`, `quotations`, `sale_returns`, `purchase_returns` tetap ada di database tetapi tidak masuk ruang lingkup operasional aktif).

---

## 1. Diagram ERD (Mermaid)

```mermaid
erDiagram
    users ||--o{ product_requests : "recorded_by / reviewed_by / fulfilled_by"
    users ||--o{ sales : "created_by / cancelled_by"
    users ||--o{ sale_payments : "created_by"
    users ||--o{ purchases : "created_by / approved_by / completed_by / cancelled_by"
    users ||--o{ purchase_payments : "created_by"
    users ||--o{ adjustments : "created_by"

    roles ||--o{ role_has_permissions : "has"
    permissions ||--o{ role_has_permissions : "granted_to"
    roles ||--o{ model_has_roles : "assigned"
    permissions ||--o{ model_has_permissions : "assigned"

    categories ||--o{ products : "categorizes"
    categories ||--o{ product_requests : "optional_category"

    products ||--o{ sale_details : "sold_in"
    products ||--o{ purchase_details : "purchased_in"
    products ||--o{ adjusted_products : "adjusted_in"
    products ||--o{ product_requests : "optional_existing_product"

    customers ||--o{ sales : "places"
    sales ||--|{ sale_details : "contains"
    sales ||--o{ sale_payments : "paid_by"

    suppliers ||--o{ purchases : "supplies"
    purchases ||--|{ purchase_details : "contains"
    purchases ||--o{ purchase_payments : "paid_by"

    adjustments ||--|{ adjusted_products : "records"

    currencies ||--o{ settings : "default_currency"

    users {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_active
    }

    categories {
        bigint id PK
        string category_code UK
        string category_name
    }

    products {
        bigint id PK
        bigint category_id FK
        string product_name
        string product_code UK
        string product_variant
        int product_quantity
        bigint product_cost
        bigint product_price
        string product_unit
        int product_stock_alert
    }

    customers {
        bigint id PK
        string customer_name
        string customer_phone
        string customer_email
    }

    sales {
        bigint id PK
        date date
        string reference UK
        bigint customer_id FK
        string customer_name
        bigint total_amount
        bigint paid_amount
        bigint due_amount
        string status
        string payment_status
        bigint created_by FK
        bigint cancelled_by FK
        timestamp cancelled_at
        text cancel_reason
    }

    sale_details {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        string product_name
        string product_code
        int quantity
        bigint price
        bigint unit_price
        bigint sub_total
    }

    sale_payments {
        bigint id PK
        bigint sale_id FK
        bigint amount
        date date
        string reference
        string payment_method
        string status
        bigint created_by FK
    }

    suppliers {
        bigint id PK
        string supplier_name
        string supplier_phone
        string supplier_email
    }

    purchases {
        bigint id PK
        date date
        string reference UK
        bigint supplier_id FK
        string supplier_name
        bigint total_amount
        bigint paid_amount
        bigint due_amount
        string status
        string payment_status
        bigint created_by FK
        bigint approved_by FK
        timestamp approved_at
        bigint completed_by FK
        timestamp completed_at
        bigint cancelled_by FK
    }

    purchase_details {
        bigint id PK
        bigint purchase_id FK
        bigint product_id FK
        string product_name
        string product_code
        int quantity
        bigint price
        bigint unit_price
        bigint sub_total
    }

    purchase_payments {
        bigint id PK
        bigint purchase_id FK
        bigint amount
        date date
        string reference
        string payment_method
        string status
        bigint created_by FK
    }

    product_requests {
        bigint id PK
        string reference UK
        date request_date
        string requester_name
        string requester_contact
        bigint category_id FK
        bigint product_id FK
        string requested_product_name
        string requested_variant
        int requested_quantity
        string status
        bigint recorded_by FK
        bigint reviewed_by FK
        timestamp reviewed_at
        bigint fulfilled_by FK
        timestamp fulfilled_at
    }

    adjustments {
        bigint id PK
        date date
        string reference UK
        text note
        bigint created_by FK
    }

    adjusted_products {
        bigint id PK
        bigint adjustment_id FK
        bigint product_id FK
        int quantity
        string type
    }
```

---

## 2. Ringkasan Kardinalitas & Aturan Integritas Referensial

1. **`categories` -> `products` (1 : N):** `RESTRICT ON DELETE`. Kategori yang masih memiliki produk tidak boleh dihapus (sudah diterapkan di migration dan `CategoriesController::destroy()`).
2. **`products` -> `sale_details` & `purchase_details` (1 : N):** `SET NULL ON DELETE`, karena `product_name` dan `product_code` di-snapshot pada detail transaksi agar histori nota tetap utuh. Namun sebagai pengaman operasional, produk yang memiliki riwayat transaksi sebaiknya tidak dihapus atau diblokir penghapusannya di controller.
3. **`products` -> `adjusted_products` (1 : N):** `RESTRICT ON DELETE` (penambahan FK direkomendasikan agar baris penyesuaian stok tidak mengarah ke ID produk yatim).
4. **`customers` -> `sales` (1 : N):** `SET NULL ON DELETE`. Record default `"Pelanggan Umum"` harus dilindungi agar tidak dapat dihapus dari UI/controller.
5. **`suppliers` -> `purchases` (1 : N):** `SET NULL ON DELETE`. Supplier yang masih memiliki transaksi pembelian tidak boleh dihapus sembarangan (validasi di controller).
6. **`sales` -> `sale_details` & `sale_payments` (1 : N):** `CASCADE ON DELETE` hanya relevan jika transaksi draft/test dibersihkan di level DB, namun pada aplikasi **transaksi `Completed` dilarang dihapus fisik** dan hanya boleh di-`Void/Cancel`.
7. **`purchases` -> `purchase_details` & `purchase_payments` (1 : N):** Sama seperti penjualan; transaksi `Approved`/`Completed` dilarang dihapus fisik.
8. **`product_requests` (Tabel D3):** Berdiri independen tanpa FK ke `purchases` (sesuai Baseline #2 bahwa pemenuhan permohonan tidak otomatis dihubungkan dengan pembelian atau pembuatan produk). `category_id` dan `product_id` bersifat `nullable` dengan `SET NULL ON DELETE`.
