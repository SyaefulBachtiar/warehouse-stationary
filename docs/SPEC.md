# Warehouse Stationary System - Technical Specification

## 1. Overview
Sistem warehouse sederhana untuk mengelola barang masuk (Stock In) dan barang keluar (Stock Out) dengan 1 admin user via Filament panel.

## 2. Data Models

### 2.1 Master Data
| Model | Table | Fields |
|-------|-------|--------|
| Category | `categories` | id, name, slug, created_at, updated_at |
| Unit | `units` | id, name, code, created_at, updated_at |
| Supplier | `suppliers` | id, name, contact, address, created_at, updated_at |
| Customer | `customers` | id, name, contact, address, created_at, updated_at |
| Product | `products` | id, sku, name, category_id, unit_id, min_stock, price, image, created_at, updated_at |

### 2.2 Transaction
| Model | Table | Fields |
|-------|-------|--------|
| StockIn | `stock_ins` | id, code, supplier_id, date, notes, status (draft/approved), created_by, approved_by, approved_at, created_at, updated_at |
| StockInItem | `stock_in_items` | id, stock_in_id, product_id, qty, unit_price, created_at, updated_at |
| StockOut | `stock_outs` | id, code, customer_id, date, notes, status (draft/approved), created_by, approved_by, approved_at, created_at, updated_at |
| StockOutItem | `stock_out_items` | id, stock_out_id, product_id, qty, unit_price, created_at, updated_at |

### 2.3 Stock (Materialized/Computed)
| Model | Table | Fields |
|-------|-------|--------|
| Stock | `stocks` | id, product_id, qty_available, qty_reserved, created_at, updated_at |

## 3. Relationships
- Category `hasMany` Product
- Unit `hasMany` Product
- Product `belongsTo` Category, Unit; `hasMany` StockInItem, StockOutItem, Stock
- Supplier `hasMany` StockIn
- Customer `hasMany` StockOut
- StockIn `hasMany` StockInItem; `belongsTo` Supplier, User (created_by, approved_by)
- StockOut `hasMany` StockOutItem; `belongsTo` Customer, User (created_by, approved_by)
- Stock `belongsTo` Product

## 4. Business Rules

### Stock In Flow
1. Admin create StockIn (status: draft)
2. Add items via Repeater (product, qty, unit_price)
3. Click "Approve" → system:
   - Validasi: all items have qty > 0
   - For each item: `Stock::increment(product_id, qty)` (create if not exists)
   - Set status = approved, approved_by = auth user, approved_at = now
4. Cannot edit after approved

### Stock Out Flow
1. Admin create StockOut (status: draft)
2. Add items via Repeater (product, qty, unit_price)
3. Click "Approve" → system:
   - Validasi: all items have qty > 0
   - Validasi: `Stock.qty_available >= qty` for each product
   - If fail: block approve, show error per item
   - For each item: `Stock::decrement(product_id, qty)`
   - Set status = approved, approved_by = auth user, approved_at = now
4. Cannot edit after approved

### Stock Calculation
- `qty_available` = SUM(StockInItem.qty) - SUM(StockOutItem.qty) per product
- `qty_reserved` = future use (transfer, adjustment)
- Real-time: update on approve via Observer/Event

### Low Stock
- Product considered low stock if `Stock.qty_available < Product.min_stock`

## 5. Filament Resources

### Master (Simple CRUD)
- CategoryResource
- UnitResource
- SupplierResource
- CustomerResource

### ProductResource
- Fields: sku, name, category, unit, min_stock, price, image
- Image: FileUpload → storage/app/public/products
- Table column: stok tersedia (from Stock relationship)
- Filter: category, low stock

### StockInResource
- Form: supplier, date, notes, repeater items (product, qty, unit_price)
- Actions: Approve (only on draft)
- Table: code, supplier, date, status, total items, total value
- After approve: read-only

### StockOutResource
- Form: customer, date, notes, repeater items (product, qty, unit_price)
- Actions: Approve (only on draft) — disabled if validation fails
- Table: code, customer, date, status, total items, total value
- After approve: read-only

## 6. Dashboard Widgets
- LowStockWidget: count + list produk < min_stock
- RecentActivityWidget: 10 transaksi terakhir (in/out)
- StockSummaryWidget: total produk, total nilai stok

## 7. Permissions
- Single admin role (Filament default)
- All resources: view, create, edit (draft only), approve

## 8. Edge Cases
- Duplicate SKU: unique constraint
- Approve StockOut melebihi stok: block dengan message detail produk mana kurang
- Image upload: max 2MB, mimes: jpeg,png,webp
- Soft delete untuk master data (Category, Unit, Supplier, Customer, Product)
- Hard delete untuk transaksi (StockIn, StockOut) — hanya jika draft

## 9. API Contracts (Internal - Livewire/Filament)
No external API. All via Filament actions.

## 10. Seeder Data (Development)
- 5 Category: ATK, Kertas, Tinta, Perlengkapan, Lainnya
- 5 Unit: pcs, box, rim, pack, set
- 3 Supplier, 3 Customer
- 20 Product dengan stok awal via StockIn seeder

## 11. Testing Scenarios
- Unit: Stock calculation (increment/decrement)
- Feature: StockIn approve → stock updated
- Feature: StockOut approve validasi stok cukup
- Feature: StockOut approve gagal kalau stok tidak cukup
- Feature: Cannot edit approved transaction

## 12. File Storage
- Product images: `storage/app/public/products/{id}/{filename}`
- Symlink: `php artisan storage:link`

---

**Version**: 1.0
**Created**: 2024
**Status**: Draft - Ready for implementation