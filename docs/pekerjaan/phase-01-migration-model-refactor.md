# Phase 1: Foundation (Simplified v2) - Migration & Model Refactor

## 1. Tujuan
Menyelaraskan struktur database dan model dari arsitektur awal (v1) ke arsitektur ringkas (v2) sesuai **SPEC.md v2.0**:
- Menghapus tabel-tabel legacy yang redundan (`stocks`, `units`, `stock_ins`, `stock_in_items`, `stock_outs`, `stock_out_items`).
- Menyimpan jumlah stok langsung pada tabel `products.stock`.
- Menambahkan kolom teks `unit` pada `products` (statis: `pcs`, `box`, `rim`, `pack`, `set`).
- Membuat tabel buku mutasi tunggal: `stock_movements`.
- Merapikan model dan factory agar bebas dari dependensi tabel lama.

---

## 2. Rincian Migrasi Database

### 2.1 Tambah Kolom `stock` & `unit` ke Tabel `products`
- **File:** `database/migrations/2026_11_22_022513_add_stock_to_products_table.php`  
  *Status:* ✅ Terverifikasi & Ran di Database.
- **File:** `database/migrations/2026_11_22_024841_add_unit_to_products_table.php`  
  *Status:* ✅ Terverifikasi & Ran di Database (`products.unit` default `'pcs'`).

### 2.2 Buat Tabel `stock_movements`
- **File:** `database/migrations/2026_11_22_022518_create_stock_movements_table.php`  
  *Status:* ✅ Terverifikasi & Ran di Database.
  - Kolom: `id`, `product_id` (foreign key), `type` (`in`/`out`), `qty`, `unit_price`, `date`, `reference`, `notes`, timestamps.
  - Index: `['product_id', 'type']` dan `date`.

### 2.3 Hapus Tabel Legacy
- **File:** `database/migrations/2026_11_22_022524_drop_legacy_stock_tables.php` & `2026_11_22_022816_drop_unit_id_from_products.php`  
  *Status:* ✅ Terverifikasi & Ran di Database.
  - Tabel yang di-drop: `stock_out_items`, `stock_outs`, `stock_in_items`, `stock_ins`, `stocks`, `units`.
  - Foreign key dan kolom `unit_id` di `products` sudah di-drop.

---

## 3. Penyesuaian Model Eloquent

### 3.1 `app/Models/Product.php`
- ✅ Relasi legacy `unit()`, `stock()`, `stockInItems()`, dan `stockOutItems()` sudah bersih.
- ✅ Kolom `supplier_id` dan `customer_id` sudah dibersihkan dari `$fillable` dan methods.
- ✅ Relasi `stockMovements()` aktif.
- ✅ Accessor `isLowStock` dan `isOutOfStock` aktif.
- ⚠️ Catatan: Perlu ditambahkan trait `use HasFactory;` agar factory dapat dipanggil di test.

### 3.2 `app/Models/StockMovement.php`
- ✅ Model baru aktif dengan `$fillable` dan `$casts`.
- ✅ Relasi `product(): BelongsTo` aktif.
- ✅ Scopes: `scopeIn` dan `scopeOut` aktif.
- ⚠️ Catatan: Perlu ditambahkan trait `use HasFactory;`.

### 3.3 Pembersihan Model Lama
- ✅ File model legacy (`Stock.php`, `Unit.php`, `StockIn.php`, `StockInItem.php`, `StockOut.php`, `StockOutItem.php`) sudah dihapus.

---

## 4. Penyesuaian Factory & Seeder

### 4.1 `database/factories/ProductFactory.php`
- ✅ Import `App\Models\Unit` sudah dihapus.
- ✅ Menggunakan `'unit' => fake()->randomElement(['pcs', 'box', 'rim', 'pack', 'set'])`.

### 4.2 `database/factories/StockMovementFactory.php`
- ✅ File factory aktif untuk mutasi `in` dan `out`.

### 4.3 `database/seeders/DatabaseSeeder.php`
- ✅ Menggunakan `StockMovement` dan `products.stock`.

---

## 5. Checklist Verifikasi Akhir Phase 1
- [x] Migrasi `stock` ke `products` jalan
- [x] Migrasi tabel `stock_movements` jalan
- [x] Migrasi drop tabel legacy (`stocks`, `units`, `stock_ins`, dll.) jalan
- [x] Migrasi penambahan kolom string `unit` pada `products` jalan
- [x] Pembersihan `ProductFactory.php` dari `unit_id`
- [x] Pembersihan relasi hantu `supplier_id`/`customer_id` di `Product.php`
- [x] Query model `Product` dan `StockMovement` berhasil dievaluasi tanpa error
- [ ] Tambahkan trait `use HasFactory;` pada `Product.php` dan `StockMovement.php` (opsional untuk testing)

---

**Status:** Phase 1 Foundation **98% Selesai & Terverifikasi di Database & Model**!
