# Progress Tracker - Warehouse Stationary (Simplified v2)

> **Aturan Pengerjaan:** Sebelum mengeksekusi perubahan kode pada setiap phase, wajib membuat rancangan detail di folder `docs/pekerjaan/<nama-phase>.md` dan menunggu pemeriksaan/persetujuan dari pengguna terlebih dahulu. Jangan langsung modifikasi kode sebelum ada konfirmasi.

---

## Phase 1: Foundation (Migration & Model Refactor) - ✅ COMPLETE
- [x] Migration: Tambah kolom `stock` ke `products`
- [x] Migration: Buat tabel `stock_movements`
- [x] Migration: Hapus tabel legacy (`stocks`, `units`, `stock_ins`, `stock_outs`, dll.)
- [x] Migration: Tambah kolom string `unit` ke `products`
- [x] Model Refactor (`Product.php`, `StockMovement.php`, hapus model lama)
- [x] Factory & Seeder Update (`ProductFactory.php`, `StockMovementFactory.php`, `DatabaseSeeder.php`)
- [x] Review & Verifikasi Phase 1 (Dokumen: `docs/pekerjaan/phase-01-migration-model-refactor.md`)

## Phase 2: Filament Master Resources - ✅ COMPLETE
- [x] Hapus/Nonaktifkan `UnitResource` (karena tabel `units` sudah ditiadakan)
- [x] Perbaiki `ProductResource` (Schemas, Tables, Infolists, Pages tanpa ketergantungan relasi `unit` & `stock`)
- [x] Sesuaikan `CategoryResource`, `SupplierResource`, `CustomerResource`
- [x] Perbaiki `ProductInfolist` (`BadgeEntry` &rarr; `TextEntry()->badge()`, `IconEntry`)
- [x] Bersihkan `CreateProduct` & `EditProduct` dari mutasi legacy `stock()`
- [x] Quick Action Stock In & Stock Out di tabel produk berbasis `StockMovement` aktif
- [x] Review & Verifikasi Phase 2 (Dokumen: `docs/pekerjaan/phase-02-filament-master-resources.md`)

## Phase 3: Transaksi Arus Barang (Stock Movement Resource) - ✅ COMPLETE
- [x] Buat `StockMovementResource.php` di grup navigasi 'Transaksi'
- [x] Buat form schema `StockMovementForm.php` (dengan helper stok saat ini & referensi dinamis)
- [x] Buat tabel schema `StockMovementsTable.php` (dengan badge mutasi in/out & kalkulasi total nilai)
- [x] Buat infolist schema `StockMovementInfolist.php`
- [x] Buat pages `ListStockMovements.php`, `CreateStockMovement.php`, `ViewStockMovement.php`
- [x] Implementasikan sinkronisasi mutasi stok otomatis di `CreateStockMovement` dan `DeleteAction`
- [x] Perbaiki sorting dinamis dan namespace `Get`/`Set` Filament v5
- [x] Review & Verifikasi Phase 3 (Dokumen: `docs/pekerjaan/phase-03-stock-movement-resource.md`)

## Phase 4: Dashboard & Reporting Refactor - ⏳ READY FOR REVIEW
- [ ] Refactor `StockSummaryWidget.php` (metrik berbasis `products.stock` & `stock_movements`)
- [ ] Refactor `LowStockWidget.php` (query kolom `stock` & tambah quick restock action)
- [ ] Refactor `RecentActivityWidget.php` (baca dari `StockMovement` & integrasi filter tanggal)
- [ ] Refactor `StockReport.php` (query produk, kolom nilai aset, filter status)
- [ ] Implementasi ekspor data laporan inventaris ke format CSV/Excel
- [ ] Review & Verifikasi Phase 4 (Dokumen: `docs/pekerjaan/phase-04-dashboard-and-reporting.md`)

## Phase 5: Polish & Testing - ⏳ PENDING
- [ ] Buat dokumen rancangan: `docs/pekerjaan/phase-05-polish-and-testing.md`
- [ ] Pembersihan file temporary di root workspace
- [ ] Tambah trait `use HasFactory;` pada model untuk pengujian
- [ ] Unit & Feature Tests (Pest) untuk mutasi stok dan validasi stok minus
- [ ] Static Analysis & Linting (PHPStan & Pint)
- [ ] Review & Verifikasi Phase 5

---

**Status Saat Ini:** Menunggu Review Dokumen Phase 4  
**Dokumen Aktif Siap Direview:**  
📄 [docs/pekerjaan/phase-04-dashboard-and-reporting.md](file:///home/syaefulbachtiar/Documents/MAGANG-AKTI/WEBSITE/warehouse-stationary/docs/pekerjaan/phase-04-dashboard-and-reporting.md)
