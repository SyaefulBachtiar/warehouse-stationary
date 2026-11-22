# Phase 2: Filament Master Resources (Simplified v2)

## 1. Tujuan
Menyesuaikan seluruh Master Resource di panel Filament v5.11 dengan arsitektur **SPEC.md v2.0**:
1. Menghapus resource usang **`UnitResource`** (karena tabel dan model `Unit` sudah ditiadakan).
2. Memperbaiki dan merampingkan **`ProductResource`** agar menggunakan kolom `products.stock` dan `products.unit` statis, bebas dari relasi lama (`unit` & `stock`).
3. Mengaktifkan **Quick Action Stock In & Stock Out** di tabel produk yang terhubung langsung ke tabel `stock_movements`.
4. Memastikan **`CategoryResource`**, **`SupplierResource`**, dan **`CustomerResource`** berfungsi stabil dengan dukungan Soft Deletes.

---

## 2. Penghapusan Resource Usang

### 2.1 Hapus Folder `app/Filament/Admin/Resources/Units/`
Menghapus seluruh file berikut agar tidak muncul di menu navigasi dan tidak menyebabkan error:
- `UnitResource.php`
- `Pages/CreateUnit.php`, `EditUnit.php`, `ListUnits.php`, `ViewUnit.php`
- `Schemas/UnitForm.php`, `UnitInfolist.php`
- `Tables/UnitsTable.php`
*(Status: ✅ Selesai dibersihkan)*

---

## 3. Penyesuaian `ProductResource` (Filament v5 Architecture)

### 3.1 Form Schema (`app/Filament/Admin/Resources/Products/Schemas/ProductForm.php`)
- **Section Informasi Produk:**
  - `sku`: Kode unik barang (auto-generate jika baru).
  - `name`: Nama barang ATK.
  - `category_id`: Select relasi ke `Category` (preload & searchable).
- **Section Stok & Harga:**
  - `unit`: Select statis pilihan satuan (`pcs`, `box`, `rim`, `pack`, `set`).
  - `min_stock`: Batas minimum stok (integer, default 0).
  - `price`: Harga beli satuan (format rupiah).
  - `stock`: Saldo stok saat ini (integer, `disabled()`, `dehydrated(false)`).
- **Section Gambar:**
  - `image`: FileUpload ke direktori `products` (max 2MB, format gambar).
*(Status: ✅ Selesai & Terverifikasi)*

### 3.2 Tabel Schema (`app/Filament/Admin/Resources/Products/Tables/ProductsTable.php`)
- **Query Dasar:** `Product::query()->with(['category'])`.
- **Kolom Tabel:** `image`, `sku`, `name`, `category.name` (badge), `unit` (badge), `price`, `stock` (warna dinamis + warning label), `min_stock`.
- **Filter Tabel:** `SelectFilter` Kategori (`category_id`), `SelectFilter` Status Stok (Normal, Low Stock, Out of Stock), `TrashedFilter`.
- **Quick Actions:**
  - `stockIn`: Modal input langsung menambah `products.stock` dan membuat record `StockMovement` (in).
  - `stockOut`: Modal input dengan validasi stok, mengurangi `products.stock` dan membuat record `StockMovement` (out).
*(Status: ✅ Selesai & Terverifikasi)*

### 3.3 Infolist Schema (`app/Filament/Admin/Resources/Products/Schemas/ProductInfolist.php`)
- Menggunakan `TextEntry::make('unit')->badge()` untuk satuan.
- Menggunakan `TextEntry::make('isLowStock')->badge()` untuk status ketersediaan.
- Menggunakan `IconEntry::make('isOutOfStock')->boolean()` untuk indikator out-of-stock.
*(Status: ✅ Selesai & Terverifikasi)*

### 3.4 Pages (`CreateProduct.php` & `EditProduct.php`)
- Dibersihkan dari custom handler legacy `stock()` dan `mutateFormDataBeforeFill`.
- Menggunakan standar native Filament sehingga pengisian data produk bersih dan aman.
*(Status: ✅ Selesai & Terverifikasi)*

---

## 4. Penyesuaian `CategoryResource`, `SupplierResource`, `CustomerResource`
- Verifikasi schema form & table menggunakan arsitektur Filament v5.
- Memastikan pencarian (*searchable*), pengurutan (*sortable*), dan Soft Deletes (*Restore* / *ForceDelete*) berjalan normal.
*(Status: ✅ Selesai & Terverifikasi)*

---

## 5. Checklist Verifikasi Phase 2
- [x] Folder dan file `app/Filament/Admin/Resources/Units/` bersih/dihapus
- [x] Migrasi kolom `unit` (varchar) pada tabel `products` sudah dijalankan
- [x] `ProductForm.php` dan `ProductsTable.php` selesai diperbarui
- [x] `ProductInfolist.php` diperbaiki menggunakan `TextEntry()->badge()` & `IconEntry()->boolean()`
- [x] `CreateProduct.php` & `EditProduct.php` dibersihkan dari relasi legacy `stock()`
- [x] Modal Quick Action `Stock In` dan `Stock Out` diuji dan mutasi stok di `products.stock` berhasil
- [x] Akses halaman `/admin/categories`, `/admin/suppliers`, `/admin/customers`, dan `/admin/products` bebas error
- [x] Laravel Pint formatting dijalankan (`vendor/bin/pint --dirty`)

---

**Status:** Phase 2 Master Resources **100% COMPLETE & VERIFIED** ✅
