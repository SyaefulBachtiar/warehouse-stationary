# Warehouse Stationary System - Technical Specification (v2.0 Simplified)

## 1. Overview
Sistem inventaris gudang alat tulis kantor (ATK) yang ringkas, terpadu, dan efisien untuk dikelola oleh 1 admin user via Filament v5.11 panel (Laravel 13, PHP 8.4). 

Sistem berfokus pada kemudahan:
- Pengelolaan data master ATK (Kategori, Supplier, Customer, Produk).
- Pencatatan mutasi arus barang masuk (*In*) dan barang keluar (*Out*) secara instan (*direct mutation*).
- Pemantauan stok *real-time* dan peringatan dini stok menipis (*low stock*).
- Visibilitas nilai aset pergudangan melalui dashboard analitik dan laporan stok.

---

## 2. Arsitektur Data Models

Sistem menggunakan **5 model inti** yang ramping (mengeliminasi tabel relasi sekunder yang redundan):

### 2.1 Master Data
| Model | Table | Fields | Deskripsi |
|---|---|---|---|
| **Category** | `categories` | `id`, `name`, `slug`, `deleted_at`, `created_at`, `updated_at` | Kategori ATK (ATK, Kertas, Tinta, dll.) |
| **Supplier** | `suppliers` | `id`, `name`, `contact`, `address`, `deleted_at`, `created_at`, `updated_at` | Vendor penyedia barang masuk |
| **Customer** | `customers` | `id`, `name`, `contact`, `address`, `deleted_at`, `created_at`, `updated_at` | Unit kerja / pemesan barang keluar |
| **Product** | `products` | `id`, `sku`, `name`, `category_id`, `unit`, `min_stock`, `stock`, `price`, `image`, `deleted_at`, `created_at`, `updated_at` | Data produk ATK. Stok disimpan langsung pada kolom `stock` |

> *Catatan Kolom `unit`:* Satuan barang disimpan sebagai teks/enum langsung di kolom `products.unit` (pilihan: `pcs`, `box`, `rim`, `pack`, `set`) tanpa perlu tabel master relasi tersendiri.

### 2.2 Transaksi Mutasi Barang (*Single-Table Ledger*)
| Model | Table | Fields | Deskripsi |
|---|---|---|---|
| **StockMovement** | `stock_movements` | `id`, `product_id`, `type` (`in`/`out`), `qty`, `unit_price`, `date`, `reference`, `notes`, `created_at`, `updated_at` | Kartu mutasi stok. Menyimpan seluruh riwayat keluar-masuk barang |

*Keterangan Field `stock_movements`:*
- `type`: Jenis mutasi (`in` untuk barang masuk, `out` untuk barang keluar).
- `reference`: Nama pihak terkait (nama Supplier jika *in*, atau nama Customer/unit jika *out*).
- `unit_price`: Harga satuan pembelian/pengeluaran barang (opsional).

---

## 3. Relasi Antar Model
- `Category` **hasMany** `Product`
- `Product` **belongsTo** `Category`
- `Product` **hasMany** `StockMovement`
- `StockMovement` **belongsTo** `Product`

*(Supplier dan Customer berfungsi sebagai master entitas referensi pihak luar yang namanya dapat dipilih/diisi pada field `reference` di mutasi stok).*

---

## 4. Alur Bisnis & Aturan Mutasi Stok (*Business Rules*)

### 4.1 Pencatatan Mutasi Barang
1. **Mutasi Masuk (`type = 'in'`):**
   - Mengisi: Produk, Qty, Tanggal, Supplier (`reference`), Harga Satuan, Catatan.
   - Sistem menyimpan mutasi dan langsung memperbarui stok:  
     `Product::where('id', $productId)->increment('stock', $qty)`
2. **Mutasi Keluar (`type = 'out'`):**
   - Mengisi: Produk, Qty, Tanggal, Customer/Unit (`reference`), Catatan.
   - **Validasi Ketersediaan:** Sistem memverifikasi `product.stock >= qty`. Jika stok tidak mencukupi, mutasi diblokir dan sistem menampilkan notifikasi kesalahan.
   - Jika valid: sistem menyimpan mutasi dan langsung memotong stok:  
     `Product::where('id', $productId)->decrement('stock', $qty)`

### 4.2 Dua Kanal Input Transaksi
Admin dapat mencatat mutasi melalui dua cara:
1. **Quick Action (Tabel Produk):** Tombol modal instan "Stock In" dan "Stock Out" langsung pada setiap baris produk. Sangat cepat untuk operasional harian per-barang.
2. **Menu Mutasi Stok (`StockMovementResource`):** Form standar untuk pencatatan dan monitoring daftar riwayat mutasi lengkap.

### 4.3 Logika Status Stok
- **Out of Stock (Kritis):** `stock <= 0` &rarr; Label warna *Danger* (Merah).
- **Low Stock (Peringatan):** `stock > 0` dan `stock <= min_stock` &rarr; Label warna *Warning* (Kuning/Oranye).
- **Normal (Aman):** `stock > min_stock` &rarr; Label warna *Success* (Hijau).

---

## 5. Modul Filament Admin (Arsitektur v5.11)

### 5.1 Dashboard Analitik
- **Filter Tanggal Terpadu (`DashboardFilterService`):**
  - Mengatur `start_date` dan `end_date` yang disimpan pada sesi dan disiarkan via Livewire event (`dashboard-filters-updated`).
- **Widgets:**
  1. `StockSummaryWidget`: Total Produk, Total Nilai Aset Stok (`SUM(stock * price)`), Jumlah Low Stock, Jumlah Out of Stock, serta Total Qty/Nilai Masuk & Keluar pada rentang tanggal filter.
  2. `LowStockWidget`: Tabel produk dengan `stock <= min_stock` yang diurutkan dari persentase stok terkritis.
  3. `RecentActivityWidget`: Daftar 10 transaksi mutasi `StockMovement` terbaru.

### 5.2 Master Resources
- **CategoryResource:** CRUD Kategori barang.
- **SupplierResource:** CRUD Data vendor/supplier.
- **CustomerResource:** CRUD Data pemesan/unit kerja internal.
- **ProductResource:**
  - Form: SKU, Nama, Kategori, Satuan (Select statis), Stok Minimum, Harga, Gambar, dan Stok (Read-only).
  - Tabel: Gambar, SKU, Nama, Kategori, Satuan, Harga, Stok saat ini (indikator warna), status badge, serta Quick Action modal *Stock In* dan *Stock Out*.

### 5.3 Transaction Resource
- **StockMovementResource:**
  - Form: Pilihan tipe (Masuk / Keluar), Produk, Qty, Harga Satuan, Tanggal, Referensi (Supplier/Customer), Catatan.
  - Tabel: Tanggal, Tipe (Badge Hijau/Merah), Produk, Qty, Referensi, Nilai Transaksi, Catatan. Filter berdasarkan jenis mutasi (`in`/`out`) dan rentang tanggal.

### 5.4 Laporan Inventaris
- **StockReport (Page):**
  - Rekapitulasi seluruh produk, jumlah stok fisik saat ini, batas minimum, harga satuan, dan total nilai aset (`stock * price`).
  - Filter: Kategori, Status Stok (*Normal*, *Low Stock*, *Out of Stock*).
  - Action: Ekspor ke Excel (*Export to Excel*).

---

## 6. Standar Teknis & Validasi
- **Struktur Filament v5:** Mengikuti arsitektur Filament v5 modular (`Schemas/`, `Tables/`, `Pages/`) atau kelas Resource yang menggunakan tipe `Filament\Schemas\Schema` dan `Filament\Tables\Table`.
- **Soft Deletes:** Diterapkan pada seluruh tabel master (`categories`, `suppliers`, `customers`, `products`).
- **Validasi Integritas:**
  - SKU produk harus unik.
  - Qty mutasi minimal bernilai 1.
  - Stok produk tidak boleh negatif.
- **Pengujian (Pest PHP):** Unit dan Feature test untuk memastikan kalkulasi mutasi stok dan pencegahan stok minus berjalan konsisten.

---

**Status Dokumen:** Approved - Simplified Specification v2.0  
**Tanggal Rilis:** 22 November 2026
