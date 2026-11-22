# Phase 3: Transaksi Arus Barang (StockMovementResource)

## 1. Tujuan
Membangun modul **Mutasi Stok (`StockMovementResource`)** di panel Filament v5.11 untuk mencatat dan memantau riwayat keluar-masuk barang secara terpusat:
1. Menyediakan form pencatatan mutasi barang masuk (*In*) dan keluar (*Out*).
2. Menghubungkan mutasi secara otomatis ke saldo `products.stock` (*real-time auto-increment/decrement*).
3. Mencegah pengeluaran barang jika stok tidak mencukupi (*anti-stock minus validation*).
4. Menyediakan tabel buku mutasi (*ledger*) lengkap dengan filter tipe mutasi (`in`/`out`), produk, rentang tanggal, dan rekap total nilai transaksi.

---

## 2. Struktur File yang Akan Dibuat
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
- **Navigation Icon:** `Heroicon::OutlinedArrowsRightLeft` (atau `ArrowPath`)
- **Navigation Group:** `'Transaksi'`
- **Navigation Sort:** 1
- **Navigation Badge:** Total mutasi hari ini (opsional untuk kemudahan monitoring).

---

### 3.2 Form Schema (`Schemas/StockMovementForm.php`)
Form dirancang interaktif dan reaktif (*Livewire Live*):

1. **Section Informasi Mutasi:**
   - **`type` (Tipe Mutasi):**
     - Komponen: `ToggleButtons::make('type')` atau `Radio::make('type')`.
     - Pilihan:
       - `'in'` &rarr; `Barang Masuk (Stock In)` (Warna: `success`, Icon: `heroicon-o-arrow-down-tray`).
       - `'out'` &rarr; `Barang Keluar (Stock Out)` (Warna: `danger`, Icon: `heroicon-o-arrow-up-tray`).
     - Default: `'in'`, required, `live()`.
   - **`product_id` (Pilih Produk):**
     - Select relasi `Product::query()->orderBy('name')->pluck('name', 'id')`.
     - Searchable, preload, required, `live()`.
     - **Helper Text Dinamis:** Menampilkan saldo stok produk saat ini (contoh: *Stok saat ini: 45 pcs*).
     - **AfterStateUpdated:** Otomatis mengisi nilai default `unit_price` dari harga master produk jika kosong.
   - **`qty` (Jumlah Barang):**
     - Numeric, min: 1, default: 1, required.
     - **Validasi Reaktif:** Jika `type == 'out'`, sistem mengecek kuantitas terhadap stok produk yang dipilih.
   - **`date` (Tanggal Transaksi):**
     - DatePicker, default `now()`, maxDate `now()`, required.

2. **Section Referensi & Finansial:**
   - **`reference` (Pihak Terkait / Referensi):**
     - Label dinamis:
       - Jika `type == 'in'`: Berlabel *"Supplier / Pemasok"* (Placeholder: *"Nama supplier, No. Surat Jalan / PO"*).
       - Jika `type == 'out'`: Berlabel *"Customer / Unit Kerja"* (Placeholder: *"Nama divisi, unit kerja, atau pemesan"*).
     - Disediakan datalist / options dari tabel `Supplier` (jika in) atau `Customer` (jika out).
   - **`unit_price` (Harga Satuan):**
     - Numeric, prefix `'Rp'`, step `100`, default `0`.
     - Label: *"Harga Satuan (Rp)"*.
   - **`notes` (Catatan):**
     - Textarea, rows: 2, placeholder: *"Catatan tambahan atau keterangan keperluan..."*.

---

### 3.3 Tabel Schema (`Tables/StockMovementsTable.php`)
Tabel mutasi dirancang sebagai buku kas inventaris (*Stock Ledger*):

1. **Kolom:**
   - **`date`:** Format `d/m/Y`, sortable.
   - **`type`:**
     - Badge warna: Hijau (`success`) untuk `in`, Merah (`danger`) untuk `out`.
     - Format teks: `Masuk` / `Keluar`.
     - Icon: `heroicon-o-arrow-down-tray` / `heroicon-o-arrow-up-tray`.
   - **`product.name`:** Nama produk, searchable, sortable.
     - Sub-keterangan: SKU produk (`product.sku`).
   - **`qty`:**
     - Format teks: `+ {qty}` jika Masuk, `- {qty}` jika Keluar.
     - Warna: `success` (Masuk), `danger` (Keluar), font `bold`.
   - **`product.unit`:** Badge satuan barang (`pcs`, `box`, dll.).
   - **`reference`:** Nama supplier/customer atau no. referensi, searchable.
   - **`unit_price`:** Format rupiah (`money('IDR')`).
   - **`total_value`:** Kolom kalkulasi (`qty * unit_price`), format rupiah.
   - **`notes`:** Keterangan, limit 30, toggleable.
   - **`created_at`:** Timestamp, toggleable.

2. **Filter Tabel:**
   - **Filter Tipe Mutasi:** SelectFilter `type` (`Semua`, `Barang Masuk`, `Barang Keluar`).
   - **Filter Produk:** SelectFilter `product_id` (searchable).
   - **Filter Tanggal:** Filter rentang tanggal transaksi (*Dari Tanggal* & *Sampai Tanggal*).

3. **Actions:**
   - `ViewAction`: Membuka modal detail transaksi.
   - `DeleteAction`: Pembatalan transaksi (disertai pengembalian saldo stok).

---

### 3.4 Infolist Schema (`Schemas/StockMovementInfolist.php`)
Menampilkan detail lengkap mutasi: Tipe mutasi, produk, jumlah, satuan, harga satuan, total nilai transaksi, referensi pihak terkait, tanggal, catatan, dan waktu pencatatan.

---

### 3.5 Logika Sinkronisasi Stok pada Pages

1. **`CreateStockMovement.php`:**
   - **Validasi Sebelum Simpan (`beforeCreate`):**
     - Jika `type == 'out'` dan `qty > product.stock`, gagalkan simpan dan tampilkan notifikasi bahaya (*Stok tidak mencukupi*).
   - **Mutasi Stok Setelah Simpan (`afterCreate`):**
     ```php
     protected function afterCreate(): void
     {
         $movement = $this->record;
         if ($movement->type === 'in') {
             $movement->product->increment('stock', $movement->qty);
         } elseif ($movement->type === 'out') {
             $movement->product->decrement('stock', $movement->qty);
         }
     }
     ```
   - Redirect URL setelah create: Kembali ke daftar mutasi (`index`).

2. **`DeleteAction` pada Tabel:**
   - Jika mutasi dibatalkan/dihapus, saldo stok dikembalikan (*revert*):
     - Menghapus mutasi `in` &rarr; `decrement('stock', qty)`.
     - Menghapus mutasi `out` &rarr; `increment('stock', qty)`.

---

## 4. Checklist Rencana Kerja Phase 3
- [ ] Buat `StockMovementResource.php`
- [ ] Buat form schema `StockMovementForm.php` (dengan helper stok saat ini & referensi dinamis)
- [ ] Buat tabel schema `StockMovementsTable.php` (dengan badge mutasi in/out & kalkulasi total nilai)
- [ ] Buat infolist schema `StockMovementInfolist.php`
- [ ] Buat pages `ListStockMovements.php`, `CreateStockMovement.php`, `ViewStockMovement.php`
- [ ] Implementasikan sinkronisasi mutasi stok otomatis di `CreateStockMovement` dan `DeleteAction`
- [ ] Verifikasi uji coba input mutasi Masuk & Keluar lewat Filament panel
- [ ] Verifikasi perubahan saldo `products.stock` di tabel produk

---

**Status Dokumen:** Siap Diperiksa Pengguna Sebelum Eksekusi Kode.
