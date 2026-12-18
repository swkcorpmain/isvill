# Koperasi Pondok Pesantren (`isvill`)

Aplikasi web responsif berbasis **Laravel 12** dan **Tailwind CSS v4** untuk mengelola ekosistem keuangan santri dan kasir koperasi pesantren:

- **Setoran QRIS & Virtual Account (Flip for Business):** Donatur/Wali Santri dapat mengirim titipan saldo pribadi santri maupun donasi umum yayasan.
- **Biaya Transaksi Parameterized:** Admin Website dapat mengatur tarif referensi ESPAY per channel, markup platform (default **1%**), dan pihak yang menanggung biaya transaksi.
- **Penyaluran ke E-Wallet (DANA / GoPay / ShopeePay):** Mendukung penyaluran berkala otomatis dan pengajuan santri di luar jadwal, melewati ACC Pengurus Santri, serta eksekusi via **Flip Business API** atau **Kirim Manual**.
- **Validasi Saldo & Hold Balance:** Saldo santri yang kurang otomatis ditolak/dilewati saat penyaluran, dan saldo yang sedang mengantre pencairan otomatis di-*hold* agar tidak dobel terpakai.
- **Kasir Koperasi (POS) Responsif:** Scan barcode kartu santri dan barcode barang (USB scanner / kamera), manajemen stok toko, potong saldo otomatis, dan cetak struk thermal `58mm`/`80mm`.

---

## Peran Pengguna (6 Stakeholder)

| Role | Hak Akses Utama |
| :--- | :--- |
| **Donatur / Wali Santri** | Kirim titipan santri atau donasi umum via QRIS/VA, lihat rincian biaya channel dan markup, pantau saldo & riwayat transaksi anak asuh. |
| **Santri** | Cek saldo aktif/tertahan/tersedia, kelola nomor e-wallet pribadi, ajukan pencairan di luar jadwal, lihat riwayat pencairan & belanja koperasi. |
| **Pengurus Santri** | Kelola profil & barcode kartu santri, **ACC / Tolak** pengajuan pencairan di luar jadwal dan pengiriman manual ke e-wallet. |
| **Admin Keuangan** | Atur mode penyaluran (Flip API vs Manual), kelola Kas Donasi Umum, jalankan jadwal penyaluran berkala, eksekusi antrean pencairan, dan pantau buku besar (*ledger*). |
| **Admin Website** | Atur biaya channel ESPAY + markup transaksi, buat akun untuk semua role, dan mendelegasikan beberapa role kepada user non-Santri. |
| **Kasir Koperasi (POS)** | Kelola master barang & stok barcode, layani belanja santri dengan scan barcode kartu & produk, serta cetak struk thermal. |

---

## Arsitektur Sistem

```mermaid
flowchart TD
    subgraph Stakeholders["Pengguna Web Responsif (6 Role)"]
        Wali["Donatur / Wali Santri"]
        Santri["Santri"]
        Pengurus["Pengurus Santri"]
        Admin["Admin Keuangan"]
        Website["Admin Website"]
        Kasir["Kasir Koperasi (POS)"]
    end

    subgraph WebLayer["Laravel Routes & Middleware (auth, role)"]
        WaliCtrl["WaliDonaturController"]
        SantriCtrl["SantriController"]
        PengurusCtrl["PengurusController"]
        AdminCtrl["AdminKeuanganController"]
        WebsiteCtrl["AdminWebsiteController"]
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
    Website --> WebsiteCtrl
    Kasir --> KasirCtrl
    Wali --> PayCtrl

    WaliCtrl --> FlipSvc
    PayCtrl --> WalletSvc
    PayCtrl --> FlipSvc
    SantriCtrl --> DisbSvc
    PengurusCtrl --> DisbSvc
    AdminCtrl --> DisbSvc
    AdminCtrl --> WalletSvc
    WebsiteCtrl --> DB
    KasirCtrl --> WalletSvc

    DisbSvc --> WalletSvc
    DisbSvc --> FlipSvc
    WalletSvc --> DB
    DisbSvc --> DB
    FlipSvc --> FlipAPI
    FlipAPI -. "Webhook Callback (/webhooks/flip)" .-> PayCtrl
    KasirCtrl --> Printer
```

### Alur Dana Masuk (QRIS / VA & Biaya Transaksi)

Tarif ESPAY dipakai sebagai acuan biaya. Gateway aktif tetap Flip untuk QRIS dan Virtual Account; channel lainnya hanya konfigurasi referensi dan belum dapat dipilih untuk pembayaran.

```mermaid
sequenceDiagram
    actor Wali as Wali / Donatur
    participant Web as WaliDonaturController
    participant Setting as CooperativeSetting
    participant Flip as FlipGatewayService
    participant Pay as PaymentController
    participant Wallet as WalletService

    Wali->>Web: Pilih tujuan (Titipan Santri / Donasi Umum), nominal, channel (QRIS/VA)
    Web->>Setting: calculateAdminFee(base_amount, payment_channel)
    Setting-->>Web: biaya channel + markup 1%, total_paid_amount, net_credited_amount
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

### Siklus Pencairan ke E-Wallet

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

### Alur POS Kasir Koperasi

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

Detail lengkap termasuk Entity Relationship Diagram (ERD) dan daftar file modul tersedia di [ARCHITECTURE.md](ARCHITECTURE.md).

---

## Cara Menjalankan di Lokal

Pastikan sudah terpasang **PHP >= 8.2**, **Composer**, dan **Node.js**.

```powershell
# 1. Masuk ke direktori proyek
cd C:\Project\isvill

# 2. Install dependensi PHP & Frontend (jika belum)
composer install
npm install
npm run build

# 3. Siapkan database & data demo
php artisan migrate:fresh --seed

# 4. Jalankan server lokal
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

### Menjalankan Pengujian Otomatis

```powershell
php artisan test
```

---

## Akun Demo (Seeder)

Password semua akun demo: `password`

| Role | Email | Catatan |
| :--- | :--- | :--- |
| **Admin Keuangan** | `admin@pesantren.test` | Kas umum, jadwal, eksekusi Flip/Manual |
| **Admin Website** | `website@pesantren.test` | Parameter biaya transaksi dan pembuatan akun semua role |
| **Pengurus Santri** | `pengurus@pesantren.test` | ACC/tolak pengajuan pencairan & kelola santri |
| **Kasir Koperasi** | `kasir@pesantren.test` | POS scan barcode, stok barang, cetak struk |
| **Donatur / Wali Santri** | `wali@pesantren.test` | Kirim setoran via QRIS/VA & pantau anak asuh |
| **Santri** | `santri@pesantren.test` | Ahmad Fauzan (Kartu barcode: `SNT-2026001`) |

---

## Konfigurasi Produksi (MySQL & Flip for Business)

Sesuaikan variabel berikut pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=koperasi_santri
DB_USERNAME=root
DB_PASSWORD=

FLIP_API_KEY=your_flip_secret_key
FLIP_VALIDATION_TOKEN=your_flip_validation_token
FLIP_SANDBOX=true
```
