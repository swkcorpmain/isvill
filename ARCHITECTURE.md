# Arsitektur Sistem — Koperasi Pondok Pesantren (`isvill`)

Dokumen ini menjelaskan arsitektur aplikasi web responsif **Koperasi Santri** berbasis **Laravel 12**, **Tailwind CSS v4**, dan integrasi **Flip for Business** (QRIS/VA masuk + transfer ke e-wallet DANA/GoPay/ShopeePay), lengkap dengan mode manual dan POS Kasir barcode.

---

## 1. Arsitektur Tingkat Tinggi (High-Level Architecture)

```mermaid
flowchart TD
    subgraph Stakeholders["Pengguna Web Responsif (5 Role)"]
        Wali["Donatur / Wali Santri"]
        Santri["Santri"]
        Pengurus["Pengurus Santri"]
        Admin["Admin Keuangan"]
        Kasir["Kasir Koperasi (POS)"]
    end

    subgraph WebLayer["Laravel Routes & Middleware (auth, role)"]
        WaliCtrl["WaliDonaturController"]
        SantriCtrl["SantriController"]
        PengurusCtrl["PengurusController"]
        AdminCtrl["AdminKeuanganController"]
        KasirCtrl["KasirPosController"]
        PayCtrl["PaymentController (Checkout & Webhook)"]
    end

    subgraph DomainServices["Service Layer (Atomic & Idempotent)"]
        WalletSvc["WalletService (DB::transaction + lockForUpdate)"]
        DisbSvc["DisbursementService (Hold, ACC, Flip/Manual, Schedule)"]
        FlipSvc["FlipGatewayService (API Adapter + Sandbox Simulator)"]
    end

    subgraph Storage["Database & Eksternal"]
        DB[("SQLite / MySQL Database")]
        FlipAPI["Flip for Business API (QRIS/VA & E-Wallet Disbursement)"]
        Printer["Thermal Printer 58mm/80mm & Barcode Scanner"]
    end

    Wali --> WaliCtrl
    Santri --> SantriCtrl
    Pengurus --> PengurusCtrl
    Admin --> AdminCtrl
    Kasir --> KasirCtrl
    Wali --> PayCtrl

    WaliCtrl --> FlipSvc
    PayCtrl --> WalletSvc
    PayCtrl --> FlipSvc
    SantriCtrl --> DisbSvc
    PengurusCtrl --> DisbSvc
    AdminCtrl --> DisbSvc
    AdminCtrl --> WalletSvc
    KasirCtrl --> WalletSvc

    DisbSvc --> WalletSvc
    DisbSvc --> FlipSvc
    WalletSvc --> DB
    DisbSvc --> DB
    FlipSvc --> FlipAPI
    FlipAPI -. "Webhook Callback (/webhooks/flip)" .-> PayCtrl
    KasirCtrl --> Printer
```

---

## 2. Alur Dana Masuk (QRIS / VA & Biaya Admin Fleksibel)

```mermaid
sequenceDiagram
    actor Wali as Wali / Donatur
    participant Web as WaliDonaturController
    participant Setting as CooperativeSetting
    participant Flip as FlipGatewayService
    participant Pay as PaymentController
    participant Wallet as WalletService

    Wali->>Web: Pilih tujuan (Titipan Santri / Donasi Umum), nominal, channel (QRIS/VA)
    Web->>Setting: calculateAdminFee(base_amount) [default Rp2.500]
    Setting-->>Web: admin_fee, total_paid_amount, net_credited_amount
    Web->>Flip: createPaymentBill(FundingTransaction)
    Flip-->>Web: bill_id, payment_code_or_qr
    Web-->>Wali: Redirect ke /pembayaran/{referenceCode}

    Wali->>Flip: Bayar via QRIS / Virtual Account
    Flip->>Pay: POST /webhooks/flip (atau Simulasi Bayar Sandbox)
    Pay->>Wallet: markFundingPaid(tx) [lockForUpdate + Idempotent]
    alt target_type = santri_deposit
        Wallet->>Wallet: Kredit SantriProfile.balance + tulis WalletLedger
    else target_type = common_donation
        Wallet->>Wallet: Kredit CooperativeSetting.common_pool_balance + tulis WalletLedger
    end
```

---

## 3. Siklus Pencairan ke E-Wallet (Terjadwal & Di Luar Jadwal)

Setiap pencairan menggunakan mekanisme **Hold Saldo** (`available_balance = balance - held_balance`) agar santri tidak dapat membelanjakan saldo yang sedang mengantre untuk dikirim ke e-wallet.

```mermaid
stateDiagram-v2
    [*] --> pending_approval : Santri ajukan (on_demand) atau Admin jalankan Jadwal (saldo cukup -> hold_balance)
    pending_approval --> approved : Pengurus Santri ACC
    pending_approval --> rejected : Pengurus Tolak (release held_balance)
    approved --> completed : Admin Eksekusi Manual (+ bukti) -> Potong balance & release hold
    approved --> processing : Admin Eksekusi Flip API (menunggu callback)
    approved --> completed : Flip Sandbox / Status DONE -> Potong balance & release hold
    processing --> completed : Webhook Flip DONE -> Potong balance & release hold
    processing --> failed : Webhook Flip FAILED / CANCELLED (release held_balance)
    approved --> failed : Flip API Error (release held_balance)
```

---

## 4. Alur POS Kasir Koperasi (Scan Barcode & Cetak Struk)

```mermaid
flowchart LR
    A["1. Kasir Scan Barcode Kartu Santri / NIS"] --> B["GET /kasir/lookup-santri"]
    B --> C["Tampil Saldo Tersedia Santri"]
    C --> D["2. Scan Barcode Produk (USB / Kamera)"]
    D --> E["GET /kasir/lookup-product"]
    E --> F["Tambah ke Keranjang & Hitung Total"]
    F --> G{"available_balance >= total dan stok >= qty?"}
    G -- "Tidak" --> H["Checkout Diblokir / Tampil Peringatan"]
    G -- "Ya" --> I["POST /kasir/checkout -> WalletService::processPosCheckout"]
    I --> J["Atomic Update: Saldo Santri, Stok Produk, StockMovement, WalletLedger"]
    J --> K["Redirect ke /kasir/struk/{id} (Cetak Thermal 58mm/80mm)"]
```

---

## 5. Entity Relationship Diagram (Database Schema)

```mermaid
erDiagram
    users ||--o| santri_profiles : "akun santri (user_id)"
    users ||--o{ santri_profiles : "wali santri (wali_user_id)"
    users ||--o{ funding_transactions : "mengirim"
    users ||--o{ pos_transactions : "melayani (cashier_id)"

    santri_profiles ||--o{ funding_transactions : "menerima deposit"
    santri_profiles ||--o{ wallet_ledgers : "mutasi saldo"
    santri_profiles ||--o{ disbursement_requests : "pencairan e-wallet"
    santri_profiles ||--o{ pos_transactions : "belanja koperasi"

    disbursement_schedules ||--o{ disbursement_requests : "menghasilkan batch"

    products ||--o{ stock_movements : "riwayat stok"
    products ||--o{ pos_transaction_items : "item terjual"
    pos_transactions ||--|{ pos_transaction_items : "memiliki item"

    cooperative_settings {
        bigint id PK
        string foundation_name
        string admin_fee_type
        decimal admin_fee_value
        string admin_fee_bearer
        string disbursement_mode
        bigint common_pool_balance
        bigint admin_fee_revenue
    }

    santri_profiles {
        bigint id PK
        string nis UK
        string full_name
        string card_barcode UK
        string ewallet_provider
        string ewallet_number
        bigint balance
        bigint held_balance
    }

    funding_transactions {
        bigint id PK
        string reference_code UK
        string target_type
        string payment_channel
        bigint base_amount
        bigint admin_fee
        bigint net_credited_amount
        bigint total_paid_amount
        string status
    }

    disbursement_requests {
        bigint id PK
        string reference_code UK
        string request_type
        string funding_source
        string ewallet_provider
        string ewallet_number
        bigint amount
        string status
        string execution_method
    }

    wallet_ledgers {
        bigint id PK
        string ledger_scope
        string direction
        string category
        bigint amount
        bigint balance_before
        bigint balance_after
    }

    products {
        bigint id PK
        string barcode UK
        string name
        bigint price
        int stock
    }

    pos_transactions {
        bigint id PK
        string receipt_number UK
        bigint total_amount
        bigint santri_balance_before
        bigint santri_balance_after
    }
```

---

## 6. Struktur Modul & Keamanan Inti

| Komponen | Lokasi File | Tanggung Jawab |
| :--- | :--- | :--- |
| **Role Middleware** | `app/Http/Middleware/EnsureUserRole.php` | Membatasi akses rute sesuai 5 role pengguna (`admin_keuangan`, `pengurus_santri`, `kasir_koperasi`, `wali_donatur`, `santri`). |
| **Wallet Engine** | `app/Services/WalletService.php` | Operasi kredit/debit saldo berbasis `DB::transaction` + `lockForUpdate()`, *hold/release* saldo, pencatatan `wallet_ledgers`, dan checkout POS atomik. |
| **Disbursement Engine** | `app/Services/DisbursementService.php` | Pengajuan pencairan di luar jadwal, ACC/Tolak oleh Pengurus, eksekusi Flip API atau Manual, serta eksekusi jadwal berkala (skip otomatis jika saldo kurang). |
| **Flip Adapter** | `app/Services/FlipGatewayService.php` | Integrasi Flip PWF (`/v2/pwf/bill`) & Disbursement (`/v3/disbursement`), verifikasi token webhook, serta simulator lokal jika `FLIP_API_KEY` belum diisi. |
| **CSRF & Webhook** | `bootstrap/app.php` | Mengecualikan `/webhooks/flip` dari CSRF sambil tetap memvalidasi `FLIP_VALIDATION_TOKEN` di `PaymentController`. |
| **Responsive UI & Struk** | `resources/views/layouts/app.blade.php` & `resources/css/app.css` | Sidebar drawer mobile-friendly dengan Tailwind CSS v4 serta stylesheet `@media print` untuk kertas thermal 58mm/80mm. |
