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

## Phase 3: Transaksi Arus Barang (Stock Movement Resource) - ⏳ READY FOR PLAN
- [ ] Buat dokumen rancangan: `docs/pekerjaan/phase-03-stock-movement-resource.md`
- [ ] Buat `StockMovementResource` (Form pencatatan In/Out & tabel log riwayat mutasi stok)
- [ ] Integrasi filter jenis mutasi (`in`/`out`) dan rentang tanggal
- [ ] Review & Verifikasi Phase 3

## Phase 4: Dashboard & Reporting Refactor - ⏳ PENDING
- [ ] Buat dokumen rancangan: `docs/pekerjaan/phase-04-dashboard-and-reporting.md`
- [ ] Sesuaikan `StockSummaryWidget` (hitung total nilai dari `products.stock` & arus barang dari `stock_movements`)
- [ ] Sesuaikan `LowStockWidget` (query langsung `products.stock <= products.min_stock`)
- [ ] Sesuaikan `RecentActivityWidget` (baca dari `stock_movements`)
- [ ] Sesuaikan `StockReport` (laporan inventaris berbasis `products.stock`)
- [ ] Implementasi Ekspor Excel pada Laporan Stok
- [ ] Review & Verifikasi Phase 4

## Phase 5: Polish & Testing - ⏳ PENDING
- [ ] Buat dokumen rancangan: `docs/pekerjaan/phase-05-polish-and-testing.md`
- [ ] Pembersihan file temporary di root workspace
- [ ] Tambah trait `use HasFactory;` pada model untuk pengujian
- [ ] Unit & Feature Tests (Pest) untuk mutasi stok dan validasi stok minus
- [ ] Static Analysis & Linting (PHPStan & Pint)
- [ ] Review & Verifikasi Phase 5

---

**Status Saat Ini:** Phase 1 & Phase 2 Selesai & Terverifikasi ✅  
**Langkah Berikutnya:** Menyiapkan dokumen rancangan untuk **Phase 3 (Stock Movement Resource)**
