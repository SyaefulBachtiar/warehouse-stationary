# Phase 3: Transaksi Arus Barang (StockMovementResource) ✅ **SELESAI**

## 1. Tujuan
Membangun modul **Mutasi Stok (`StockMovementResource`)** di panel Filament v5.11 untuk mencatat dan memantau riwayat keluar-masuk barang secara terpusat:
1. Menyediakan form pencatatan mutasi barang masuk (*In*) dan keluar (*Out*).
2. Menghubungkan mutasi secara otomatis ke saldo `products.stock` (*real-time auto-increment/decrement*).
3. Mencegah pengeluaran barang jika stok tidak mencukupi (*anti-stock minus validation*).
4. Menyediakan tabel buku mutasi (*ledger*) lengkap dengan filter tipe mutasi (`in`/`out`), produk, rentang tanggal, dan rekap total nilai transaksi.

---

## 2. Struktur File yang Dibuat
Mengikuti arsitektur modular Filament v5.11:

```
app/Filament/Admin/Resources/StockMovements/
├── StockMovementResource.php
├── Pages/
│   ├── CreateStockMovement.php
│   ├── ListStockMovements.php
│   └── ViewStockMovement.php
├── Schemas/
│   ├── StockMovementForm.php
│   └── StockMovementInfolist.php
└── Tables/
     └── StockMovementsTable.php
```

---

## 3. Rincian Implementasi

### 3.1 Resource Definition (`StockMovementResource.php`)
- **Model:** `App\Models\StockMovement`
- **Navigation Icon:** `Heroicon::OutlinedArrowsRightLeft`
- **Navigation Group:** `'Transaksi'`
- **Navigation Sort:** 1
- **Query:** Eager load `product.category`

### 3.2 Form Schema (`Schemas/StockMovementForm.php`)
Form interaktif dan reaktif (*Livewire Live*):
1. **Section Informasi Mutasi:**
   - **`type` (Tipe Mutasi):** ToggleButtons dengan pilihan `in` (Barang Masuk, hijau) dan `out` (Barang Keluar, merah), default `in`, `live()`.
   - **`product_id` (Pilih Produk):** Select relasi Product, searchable, preload, `live()`. **Helper Text Dinamis** menampilkan saldo stok produk saat ini (contoh: *Stok saat ini: 45 pcs (OK)*). **AfterStateUpdated** otomatis mengisi `unit_price` dari harga master produk.
   - **`qty` (Jumlah Barang):** Numeric, min 1, required, `live()`. **Validasi Reaktif:** Jika `type == 'out'`, cek kuantitas terhadap stok produk yang dipilih.
   - **`date` (Tanggal Transaksi):** DatePicker, default `now()`, maxDate `now()`.

2. **Section Referensi & Finansial:**
   - **`reference` (Pihak Terkait / Referensi):** Label dinamis (Supplier untuk `in`, Customer untuk `out`), datalist dari tabel `Supplier`/`Customer`.
   - **`unit_price` (Harga Satuan):** Numeric, prefix `Rp`, step 100.
   - **`notes` (Catatan):** Textarea.

### 3.3 Tabel Schema (`Tables/StockMovementsTable.php`)
Tabel mutasi dirancang sebagai buku kas inventaris (*Stock Ledger*):
- **Kolom:** Tanggal, Tipe (Badge Masuk/Keluar dengan icon), Produk (nama + SKU), Jumlah (+/- dengan warna), Satuan (Badge), Referensi, Harga Satuan, Total Nilai (qty × unit_price), Catatan, Dicatat.
- **Filter:** Tipe Mutasi (SelectFilter), Produk (SelectFilter searchable), Rentang Tanggal (Filter dengan DatePicker from/until).
- **Actions:** ViewAction, DeleteAction (Batalkan) dengan **revert stok**: hapus `in` → decrement stock, hapus `out` → increment stock.
- **Bulk Action:** Batalkan Terpilih (revert stok untuk setiap record).

### 3.4 Infolist Schema (`Schemas/StockMovementInfolist.php`)
Detail lengkap mutasi: Tipe, Produk, SKU, Satuan, Jumlah, Harga Satuan, Total Nilai, Referensi, Tanggal, Catatan, Dicatat.

### 3.5 Logika Sinkronisasi Stok pada Pages
1. **`CreateStockMovement.php`:**
   - **Validasi Sebelum Simpan (`mutateFormDataBeforeCreate`):** Jika `type == 'out'` dan `qty > product.stock`, gagalkan simpan + notifikasi *danger*.
   - **Mutasi Stok Setelah Simpan (`afterCreate`):**
     - `type == 'in'` → `product->increment('stock', qty)`
     - `type == 'out'` → `product->decrement('stock', qty)`
   - Redirect ke index setelah create.

2. **`DeleteAction` pada Tabel:**
   - Revert saldo stok: hapus `in` → decrement, hapus `out` → increment.

---

## 4. Checklist Verifikasi Phase 3 ✅
- [x] Buat `StockMovementResource.php`
- [x] Buat form schema `StockMovementForm.php` (helper stok saat ini & referensi dinamis)
- [x] Buat tabel schema `StockMovementsTable.php` (badge mutasi in/out & kalkulasi total nilai)
- [x] Buat infolist schema `StockMovementInfolist.php`
- [x] Buat pages `ListStockMovements.php`, `CreateStockMovement.php`, `ViewStockMovement.php`
- [x] Implementasikan sinkronisasi mutasi stok otomatis di `CreateStockMovement` dan `DeleteAction`
- [x] Verifikasi uji coba input mutasi Masuk & Keluar lewat Filament panel
- [x] Verifikasi perubahan saldo `products.stock` di tabel produk
- [x] Routes terdaftar: `admin/stock-movements`, `admin/stock-movements/create`, `admin/stock-movements/{record}`

### Bug Fixes Applied (Post-Implementation)
- **Bug #1 (Form):** Hapus `->datalist()` dan `->maxLength(255)` dari `TextInput::make('reference')` yang menyebabkan `BadMethodCallException`.
- **Bug #2 (List Page):** Import sudah benar (`Filament\Actions\Action` / `CreateAction`), tidak ada error.
- **Bug #3 (Infolist):** Sudah menggunakan `TextEntry::make('type')->badge()` bukan `BadgeEntry` (class tidak exist).
- **Bug #4 (Table Filter):** Hapus `->default('all')` pada `SelectFilter::make('type')` yang menyebabkan tabel kosong (query `WHERE type IN ('all')`).
- [x] **Bug #5 (Delete Notification):** Ganti closure `->body(function...)`, jadi string langsung `->body("Stok {$record->product->name}...")` agar notifikasi terkirim tanpa error serialisasi.

---

**Status Rencana Phase 3:** ✅ **SELESAI - Semua item terimplementasi & diverifikasi**