# Phase 4: Dashboard & Reporting Refactor (Simplified v2)

## 1. Tujuan
Memperbarui seluruh widget analitik di **Dashboard** dan halaman **Laporan Stok (`StockReport`)** agar selaras 100% dengan **SPEC.md v2.0**:
1. Membersihkan query dari tabel/model legacy yang sudah dihapus (`stocks`, `units`, `stock_ins`, `stock_outs`).
2. Menghubungkan metrik analitik dashboard langsung ke kolom `products.stock` dan tabel `stock_movements`.
3. Memastikan filter rentang tanggal dashboard (`DashboardFilterService`) berjalan reaktif pada seluruh widget mutasi.
4. Memperbarui halaman Laporan Inventaris (`StockReport`) dengan kalkulasi nilai aset riil dan menyediakan fitur **Ekspor Data (Excel/CSV)**.

---

## 2. Rincian Pekerjaan Komponen

### 2.1 Refactor `StockSummaryWidget.php`
- **Lokasi:** `app/Filament/Admin/Widgets/StockSummaryWidget.php`
- **Masalah Saat Ini:** Masih mengimpor model yang sudah dihapus (`Stock`, `StockIn`, `StockOut`) dan melakukan `join('stocks', ...)`.
- **Rancangan Baru (Simplified v2):**
  - **Total Produk:** `Product::count()`
  - **Total Nilai Aset Stok:** `Product::query()->sum(DB::raw('stock * price'))`
  - **Low Stock:** `Product::query()->whereColumn('stock', '<=', 'min_stock')->where('stock', '>', 0)->count()`
  - **Out of Stock:** `Product::query()->where('stock', '<=', 0)->count()`
  - **Barang Masuk (Periode Filter):**
    - Qty Masuk: `StockMovement::in()` difilter tanggal via `DashboardFilterService` &rarr; `sum('qty')`.
    - Nilai Masuk: `sum(DB::raw('qty * unit_price'))`.
  - **Barang Keluar (Periode Filter):**
    - Qty Keluar: `StockMovement::out()` difilter tanggal via `DashboardFilterService` &rarr; `sum('qty')`.
    - Nilai Keluar: `sum(DB::raw('qty * unit_price'))`.
  - Tautan kartu stat mengarah ke daftar produk dengan filter yang sesuai.

---

### 2.2 Refactor `LowStockWidget.php`
- **Lokasi:** `app/Filament/Admin/Widgets/LowStockWidget.php`
- **Masalah Saat Ini:** Menggunakan `join('stocks')` dan relasi `unit.name` yang sudah dihapus.
- **Rancangan Baru (Simplified v2):**
  - **Query:**
    ```php
    Product::query()
        ->whereColumn('stock', '<=', 'min_stock')
        ->with('category')
        ->orderByRaw('(stock / NULLIF(min_stock, 0)) ASC')
    ```
  - **Kolom Tabel:**
    - `sku`: Kode barang.
    - `name`: Nama produk ATK.
    - `category.name`: Badge kategori.
    - `unit`: Badge satuan (`pcs`, `box`, dll.).
    - `stock`: Stok saat ini (Warna `danger` jika 0, `warning` jika <= min_stock).
    - `min_stock`: Batas minimum stok.
  - **Quick Restock Action:**
    - Menambahkan tombol aksi cepat *"Stock In"* langsung di baris tabel widget ini agar admin bisa langsung menambah stok barang yang menipis tanpa perlu pindah menu.

---

### 2.3 Refactor `RecentActivityWidget.php`
- **Lokasi:** `app/Filament/Admin/Widgets/RecentActivityWidget.php`
- **Masalah Saat Ini:** Masih memanggil query ke model `StockIn` dan `StockOut` yang sudah tidak ada.
- **Rancangan Baru (Simplified v2):**
  - Mengambil data langsung dari model tunggal: **`StockMovement`**:
    ```php
    $query = StockMovement::query()->with('product')->latest('date')->latest('created_at');
    DashboardFilterService::applyDateFilter($query, 'date');
    $activities = $query->limit(10)->get();
    ```
  - **Format Tampilan:**
    - Icon: `heroicon-o-arrow-down-tray` (Hijau/Masuk) atau `heroicon-o-arrow-up-tray` (Merah/Keluar).
    - Label Aktivitas: `Masuk: +{qty} {unit} {product_name}` atau `Keluar: -{qty} {unit} {product_name}`.
    - Referensi & Pihak Terkait: Menampilkan nama supplier/customer/unit kerja.
    - Tanggal & Waktu: Format waktu relatif (*time ago / since*) dan tanggal pasti.
    - URL Link: Tautan langsung ke modal/halaman detail `ViewStockMovement`.

---

### 2.4 Refactor Halaman Laporan Stok (`StockReport.php`)
- **Lokasi:** `app/Filament/Admin/Pages/StockReport.php`
- **Masalah Saat Ini:** Menggunakan `join('stocks')` dan query manual relasi `unit.name`.
- **Rancangan Baru (Simplified v2):**
  - **Query:** `Product::query()->with('category')`.
  - **Kolom Tabel Laporan:**
    - `sku`: Kode unik barang.
    - `image`: Thumbnail gambar produk.
    - `name`: Nama produk.
    - `category.name`: Kategori.
    - `unit`: Satuan barang.
    - `stock`: Stok fisik saat ini.
    - `min_stock`: Batas minimum stok.
    - `stock_status`: Badge status (*Normal*, *Low Stock*, *Out of Stock*).
    - `price`: Harga beli satuan (IDR).
    - `total_value`: Nilai aset stok (`stock * price`), sortable via raw query `(stock * price)`.
  - **Filter Tabel:**
    - Kategori barang (`category_id`).
    - Status stok: Normal, Low Stock, Out of Stock.
    - Trashed Filter.
  - **Fitur Ekspor (Export to CSV/Excel):**
    - Mengimplementasikan action ekspor data laporan stok berbasis CSV (kompatibel langsung dibuka di Microsoft Excel / Google Sheets) dengan header: `Kode Barang`, `Nama Produk`, `Kategori`, `Satuan`, `Stok Saat Ini`, `Batas Minimum`, `Status Stok`, `Harga Satuan`, `Total Nilai Aset`.

---

## 3. Checklist Eksekusi Phase 4
- [x] Refactor `StockSummaryWidget.php` (metrik berbasis `products.stock` & `stock_movements`)
- [x] Refactor `LowStockWidget.php` (query kolom `stock` & tambah quick restock action)
- [x] Refactor `RecentActivityWidget.php` (baca dari `StockMovement` & integrasi filter tanggal)
- [x] Refactor `StockReport.php` (query produk, kolom nilai aset, filter status)
- [x] Implementasi ekspor data laporan inventaris ke format CSV/Excel
- [x] Verifikasi filter tanggal dashboard bekerja reaktif pada widget
- [x] Uji coba akses dashboard dan halaman laporan bebas error

---

**Status Dokumen:** Siap Diperiksa Pengguna Sebelum Eksekusi Kode.
