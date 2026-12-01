<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class AssetWarehouseProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'atk' => Category::firstOrCreate(['slug' => 'atk'], ['name' => 'ATK']),
            'kertas' => Category::firstOrCreate(['slug' => 'kertas'], ['name' => 'Kertas']),
            'tinta-toner' => Category::firstOrCreate(['slug' => 'tinta-toner'], ['name' => 'Tinta & Toner']),
            'perlengkapan-kantor' => Category::firstOrCreate(['slug' => 'perlengkapan-kantor'], ['name' => 'Perlengkapan Kantor']),
            'lainnya' => Category::firstOrCreate(['slug' => 'lainnya'], ['name' => 'Lainnya']),
        ];

        $items = [
            // Kertas
            ['name' => 'Kertas A3', 'category' => 'kertas', 'unit' => 'rim', 'image' => 'products/kertas-a3.jpg'],
            ['name' => 'Kertas A4', 'category' => 'kertas', 'unit' => 'rim', 'image' => 'products/kertas-a4.jpg'],
            ['name' => 'Kertas Concorde', 'category' => 'kertas', 'unit' => 'pack', 'image' => 'products/kertas-concorde.jpg'],
            ['name' => 'Kertas F4', 'category' => 'kertas', 'unit' => 'rim', 'image' => 'products/kertas-f4.jpg'],
            ['name' => 'Kertas Folio', 'category' => 'kertas', 'unit' => 'pack', 'image' => 'products/kertas-folio.jpg'],
            ['name' => 'Kertas HVS A4 Kop AKTI', 'category' => 'kertas', 'unit' => 'rim', 'image' => 'products/kertas-hvs-a4-kop-akti.jpg'],
            ['name' => 'Kertas Putih AKTI', 'category' => 'kertas', 'unit' => 'rim', 'image' => 'products/kertas-putih-akti.jpg'],
            ['name' => 'Photo Paper', 'category' => 'kertas', 'unit' => 'pack', 'image' => 'products/photo-paper.jpg'],
            ['name' => 'Post It', 'category' => 'kertas', 'unit' => 'pack', 'image' => 'products/post-it.jpg'],
            ['name' => 'Requisition Form', 'category' => 'kertas', 'unit' => 'pack', 'image' => 'products/requisition-form.jpg'],
            ['name' => 'Notebook Toyota', 'category' => 'kertas', 'unit' => 'pcs', 'image' => 'products/notebook-toyota.jpg'],
            ['name' => 'Activity Report Book A9', 'category' => 'kertas', 'unit' => 'pcs', 'image' => 'products/activity-report-book-a9.jpg'],
            ['name' => 'Buku Tulis Kecil', 'category' => 'kertas', 'unit' => 'pcs', 'image' => 'products/buku-tulis-kecil.jpg'],

            // Tinta & Toner
            ['name' => 'Refill Tinta Hijau', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-hijau.jpg'],
            ['name' => 'Refill Tinta Merah', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-merah.jpg'],
            ['name' => 'Refill Tinta Printer 057 (C)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-057-c.jpg'],
            ['name' => 'Refill Tinta Printer 057 (LC)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-057-lc.jpg'],
            ['name' => 'Refill Tinta Printer 057 (LM)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-057-lm.jpg'],
            ['name' => 'Refill Tinta Printer 057 (M)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-057-m.jpg'],
            ['name' => 'Refill Tinta Printer 057 (Y)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-057-y.jpg'],
            ['name' => 'Refill Tinta Printer 664 (C)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-664-c.jpg'],
            ['name' => 'Refill Tinta Printer 664 (M)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-664-m.jpg'],
            ['name' => 'Refill Tinta Printer 664 (Y)', 'category' => 'tinta-toner', 'unit' => 'pcs', 'image' => 'products/refill-tinta-printer-664-y.jpg'],

            // ATK
            ['name' => 'Crayon', 'category' => 'atk', 'unit' => 'set', 'image' => 'products/crayon.jpg'],
            ['name' => 'Oil Pastel Joyko 24 Warna', 'category' => 'atk', 'unit' => 'set', 'image' => 'products/oil-pastel-joyko-24-warna.jpg'],
            ['name' => 'Penghapus Joyko Soft', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/penghapus-joyko-soft.jpg'],
            ['name' => 'Pensil', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/pensil.jpg'],
            ['name' => 'Pulpen Biru', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/pulpen-biru.jpg'],
            ['name' => 'Pulpen Hitam', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/pulpen-hitam.jpg'],
            ['name' => 'Rautan', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/rautan.jpg'],
            ['name' => 'Spidol Hitam Kecil', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spido-hitam-kecil.jpg'],
            ['name' => 'Spidol Biru Kecil', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spidol-biru-kecil.jpg'],
            ['name' => 'Spidol Hijau Kecil', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spidol-hijau-kecil.jpg'],
            ['name' => 'Spidol Hitam Besar', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spidol-hitam-besar.jpg'],
            ['name' => 'Spidol Merah Besar', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spidol-merah-besar.jpg'],
            ['name' => 'Spidol Biru Besar', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/spidol-biru-besar.jpg'],
            ['name' => 'Stabilo Biru', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/stabilo-biru.jpg'],
            ['name' => 'Stabilo Hijau', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/stabilo-hijau.jpg'],
            ['name' => 'Stabilo Kuning', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/stabilo-kuning.jpg'],
            ['name' => 'Stabilo Pink', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/stabilo-pink.jpg'],
            ['name' => 'Tip-X Kering', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/tip-x-kering.jpg'],
            ['name' => 'Tip-X Cair', 'category' => 'atk', 'unit' => 'pcs', 'image' => 'products/tip-x-cair.jpg'],

            // Perlengkapan Kantor
            ['name' => '3M PE Foam Tape', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/3m-pe-foam-tape.jpg'],
            ['name' => 'Amplop Coklat A3', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-coklat-a3.jpg'],
            ['name' => 'Amplop Coklat A4', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-coklat-a4.jpg'],
            ['name' => 'Amplop Coklat F4', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-coklat-f4.jpg'],
            ['name' => 'Amplop Coklat Kecil', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-coklat-kecil.jpg'],
            ['name' => 'Amplop Kop YTI', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-kop-yti.jpg'],
            ['name' => 'Amplop Putih', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/amplop-putih.jpg'],
            ['name' => 'Bantex', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/bantex.jpg'],
            ['name' => 'Business File', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/business-file.jpg'],
            ['name' => 'Card Case A4', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/card-case-a4.jpg'],
            ['name' => 'Clear Holder', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/clear-holder.jpg'],
            ['name' => 'Clip No. 155', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/clip-no-155.jpg'],
            ['name' => 'Lem Dextone', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/dextone.jpg'],
            ['name' => 'Kalender 2026 UKI', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/kalender-2026-uki.jpg'],
            ['name' => 'Lakban', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/lakban.jpg'],
            ['name' => 'Lem Aibon', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/lem-aibon.jpg'],
            ['name' => 'Lem FOX', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/lem-fox.jpg'],
            ['name' => 'Lem Kertas', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/lem-kertas.jpg'],
            ['name' => 'Lem Korea', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/lem-korea.jpg'],
            ['name' => 'Map AKTI', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/map-akti.jpg'],
            ['name' => 'Map Toyota', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/map-toyota.jpg'],
            ['name' => 'Plastik Laminating A3', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/plastik-laminating-a3.jpg'],
            ['name' => 'Plastik Laminating A4', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/plastik-laminating-a4.jpg'],
            ['name' => 'Push Pin', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/push-pin.jpg'],
            ['name' => 'Self-Adhesive No. 103', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/self-adhesive-no-103.jpg'],
            ['name' => 'Self-Adhesive No. 97 (Hijau)', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/self-adhesive-no-97gre.jpg'],
            ['name' => 'Self-Adhesive No. 97 (Merah)', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/self-adhesive-no-97red.jpg'],
            ['name' => 'Self-Adhesive No. 97 (Kuning)', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/self-adhesive-no-97yel.jpg'],
            ['name' => 'Stapler', 'category' => 'perlengkapan-kantor', 'unit' => 'pcs', 'image' => 'products/stapler.jpg'],
            ['name' => 'Staples Joyko', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/staples-joyko.jpg'],
            ['name' => 'Staples Kenko', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/staples-kenko.jpg'],
            ['name' => 'Staples Max', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/staples-max.jpg'],
            ['name' => 'Trigonal Clip', 'category' => 'perlengkapan-kantor', 'unit' => 'box', 'image' => 'products/trigonal.jpg'],
            ['name' => 'V-TECH PVC Card', 'category' => 'perlengkapan-kantor', 'unit' => 'pack', 'image' => 'products/v-tech-pvc-card.jpg'],

            // Lainnya
            ['name' => 'Baterai AA', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/baterai-2a.jpg'],
            ['name' => 'Baterai AAA', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/baterai-a3.jpg'],
            ['name' => 'Baterai ABC Biru-Putih', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/baterai-abc-biru-putih.jpg'],
            ['name' => 'Baterai ABC Hitam', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/baterai-abc-hitam.jpg'],
            ['name' => 'Kabel Ties 200L', 'category' => 'lainnya', 'unit' => 'pack', 'image' => 'products/kabel-ties-200l.jpg'],
            ['name' => 'Kabel Ties 250L', 'category' => 'lainnya', 'unit' => 'pack', 'image' => 'products/kabel-ties-250l.jpg'],
            ['name' => 'Oravel Hijau', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/oravel-hijau.jpg'],
            ['name' => 'Oravel Kuning', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/oravel-kuning.jpg'],
            ['name' => 'Oravel Merah', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/oravel-merah.jpg'],
            ['name' => 'Pita Hijau', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/pita-hijau.jpg'],
            ['name' => 'Pita Kuning', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/pita-kuning.jpg'],
            ['name' => 'Pita Merah', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/pita-merah.jpg'],
            ['name' => 'Spray Paint', 'category' => 'lainnya', 'unit' => 'pcs', 'image' => 'products/spray-paint.jpg'],
        ];

        foreach ($items as $item) {
            Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'unit' => $item['unit'],
                    'min_stock' => 5,
                    'price' => 0,
                    'image' => $item['image'],
                ]
            );
        }
    }
}
