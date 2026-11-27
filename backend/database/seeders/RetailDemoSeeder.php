<?php

namespace Database\Seeders;

use App\Services\InventoryService;
use App\Services\SalesService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RetailDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('products')->exists()) {
            $this->command?->warn('Data sudah tersedia; seeder tidak menghapus data operasional.');

            return;
        }
        mt_srand(42);
        $hash = Hash::make('SmartPOS123!');
        foreach ([['JKT', 'Jakarta Pusat', 'Jl. Cikini Raya No. 24, Jakarta Pusat'], ['BDG', 'Bandung Dago', 'Jl. Ir. H. Juanda No. 118, Bandung'], ['SBY', 'Surabaya Darmo', 'Jl. Raya Darmo No. 56, Surabaya']] as [$code,$name,$address]) {
            DB::table('branches')->insert(['code' => $code, 'name' => $name, 'address' => $address, 'phone' => '021-555-0124', 'timezone' => 'Asia/Jakarta', 'tax_rate' => 1100, 'created_at' => now(), 'updated_at' => now()]);
        }
        $users = [['Dimas Pratama', 'owner', 'owner@smartpos.test'], ['Anisa Putri', 'admin', 'admin@smartpos.test'], ['Rizky Ramadhan', 'manager', 'manager@smartpos.test'], ['Siti Rahma', 'cashier', 'cashier@smartpos.test'], ['Budi Santoso', 'inventory', 'inventory@smartpos.test'], ['Dewi Lestari', 'auditor', 'auditor@smartpos.test'], ['Fajar Nugraha', 'cashier', 'fajar@smartpos.test'], ['Nadia Safira', 'cashier', 'nadia@smartpos.test']];
        foreach ($users as $idx => [$name,$role,$email]) {
            $id = DB::table('users')->insertGetId(['name' => $name, 'role' => $role, 'email' => $email, 'password' => $hash, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($role === 'cashier' ? [$idx === 6 ? 2 : ($idx === 7 ? 3 : 1)] : [1, 2, 3] as $b) {
                DB::table('user_branches')->insert(['user_id' => $id, 'branch_id' => $b]);
            }
        }
        DB::table('store_settings')->insert(['name' => 'Nusantara Mart', 'receipt_footer' => 'Terima kasih sudah berbelanja di Nusantara Mart. Sampai jumpa kembali!', 'return_days' => 30, 'cashier_discount_limit' => 10, 'currency' => 'IDR']);
        foreach (['Makanan & Snack', 'Minuman', 'Sembako', 'Perawatan Diri', 'Rumah Tangga', 'Produk Segar'] as $name) {
            DB::table('categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        $catalog = [
            [1, 'Chitato Sapi Panggang 68g', 12500, '🥔'], [1, 'Indomie Goreng Original', 3500, '🍜'], [1, 'Oreo Original 133g', 10500, '🍪'], [1, 'SilverQueen Cashew 65g', 18500, '🍫'], [1, 'Tango Wafer Vanilla 130g', 11500, '🧇'], [1, 'Roma Kelapa 300g', 14500, '🍪'], [1, 'Qtela Singkong Original', 11000, '🥔'], [1, 'Biskuit Regal 230g', 22500, '🍪'],
            [2, 'Kopi Susu Gula Aren 250ml', 18000, '☕'], [2, 'Aqua Mineral 600ml', 4500, '💧'], [2, 'Teh Pucuk Harum 350ml', 5000, '🍵'], [2, 'Ultra Milk Full Cream 1L', 22000, '🥛'], [2, 'Pocari Sweat 500ml', 8500, '🧊'], [2, 'Coca-Cola Original 390ml', 7000, '🥤'], [2, 'Buavita Orange 250ml', 9500, '🍊'], [2, 'Le Minerale 1500ml', 7500, '💧'], [2, 'Good Day Cappuccino', 8500, '☕'], [2, 'Sariwangi Teh Asli 25s', 12500, '🍵'],
            [3, 'Beras Pandan Wangi 5kg', 78500, '🍚'], [3, 'Minyak Bimoli 2L', 38500, '🫙'], [3, 'Gula Pasir Gulaku 1kg', 17500, '🧂'], [3, 'Tepung Terigu Segitiga 1kg', 14500, '🌾'], [3, 'Telur Ayam Negeri 1kg', 29000, '🥚'], [3, 'Garam Cap Kapal 500g', 6500, '🧂'], [3, 'Kecap Bango Manis 275ml', 22500, '🍶'], [3, 'Saus ABC Sambal 335ml', 16500, '🌶️'],
            [4, 'Lifebuoy Body Wash 450ml', 32500, '🧴'], [4, 'Pepsodent White 190g', 16500, '🪥'], [4, 'Pantene Shampoo 170ml', 28500, '🧴'], [4, 'Sunsilk Black Shine 160ml', 24000, '🧴'], [4, 'Garnier Facial Wash 100ml', 32500, '🧼'], [4, 'Sikat Gigi Formula', 12500, '🪥'], [4, 'Rexona Roll On 45ml', 22500, '🧴'], [4, 'Citra Body Lotion 230ml', 25500, '🧴'],
            [5, 'Sunlight Jeruk Nipis 755ml', 18500, '🧽'], [5, 'Rinso Molto 770g', 22500, '🧺'], [5, 'Tisu Paseo 250s', 18500, '🧻'], [5, 'Baygon Aerosol 600ml', 42000, '🪳'], [5, 'Wipol Karbol 780ml', 19500, '🪣'], [5, 'Spons Scotch-Brite 3pcs', 14000, '🧽'], [5, 'Kantong Sampah 20pcs', 15000, '🗑️'], [5, 'Stella Pengharum 250ml', 23500, '🌸'],
            [6, 'Apel Fuji Premium 1kg', 42500, '🍎'], [6, 'Pisang Cavendish 1kg', 24500, '🍌'], [6, 'Jeruk Mandarin 1kg', 32500, '🍊'], [6, 'Roti Tawar Sari Roti', 18500, '🍞'], [6, 'Yogurt Cimory Strawberry', 11500, '🥣'], [6, 'Keju Kraft Cheddar 165g', 24500, '🧀'], [6, 'Wortel Segar 500g', 9500, '🥕'], [6, 'Tomat Merah Segar 500g', 12000, '🍅'],
        ];
        $inv = app(InventoryService::class);
        foreach ($catalog as $idx => [$category,$name,$price,$emoji]) {
            $id = DB::table('products')->insertGetId(['category_id' => $category, 'sku' => 'NSM-'.str_pad($idx + 1, 4, '0', STR_PAD_LEFT), 'name' => $name, 'unit' => 'pcs', 'price' => $price, 'cost' => (int) round($price * .68), 'min_stock' => 15, 'emoji' => $emoji, 'description' => 'Produk pilihan Nusantara Mart. Tersedia di seluruh cabang.', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('product_barcodes')->insert(['product_id' => $id, 'barcode' => '899'.str_pad($idx + 1, 10, '0', STR_PAD_LEFT)]);
            foreach ([1, 2, 3] as $b) {
                DB::table('branch_stocks')->insert(['branch_id' => $b, 'product_id' => $id, 'quantity' => 0, 'average_cost' => (int) round($price * .68)]);
                DB::transaction(fn () => $inv->move($b, $id, mt_rand(300, 650), 1, 'opening', 'OPENING-2026', 'Saldo awal demo', (int) round($price * .68)));
            }
        }
        foreach (['PT Sumber Pangan Sejahtera', 'PT Tirta Investama', 'PT Indofood Distribusi', 'CV Segar Nusantara', 'PT Unilever Indonesia', 'PT Mitra Retail Abadi', 'CV Berkah Mandiri', 'PT Sinar Sosro'] as $i => $name) {
            DB::table('suppliers')->insert(['name' => $name, 'email' => 'supplier'.($i + 1).'@example.test', 'phone' => '021-555-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT), 'address' => 'Kawasan Industri Blok '.($i + 1).', Jakarta', 'created_at' => now(), 'updated_at' => now()]);
        }
        $names = ['Andi Wijaya', 'Maya Sari', 'Rina Kusuma', 'Agus Setiawan', 'Putri Amelia', 'Hendra Gunawan', 'Wulan Pertiwi', 'Dian Permata', 'Yoga Pratama', 'Intan Maharani', 'Arif Hidayat', 'Sarah Aulia', 'Taufik Akbar', 'Nina Kartika', 'Farhan Maulana', 'Laras Ayuningtyas', 'Aditya Saputra', 'Citra Dewanti', 'Reza Prakoso', 'Ayu Wulandari', 'Bayu Nugroho', 'Melati Safitri', 'Eko Prasetyo', 'Fitria Ningsih', 'Galih Pamungkas', 'Hana Zahra', 'Ilham Fauzi', 'Jihan Ananda', 'Kevin Santoso', 'Lina Marlina'];
        foreach ($names as $i => $name) {
            DB::table('customers')->insert(['name' => $name, 'email' => 'member'.($i + 1).'@example.test', 'phone' => '0812'.str_pad($i + 1, 8, '0', STR_PAD_LEFT), 'address' => 'Jl. Nusantara No. '.($i + 1).', Indonesia', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('stock_movements')->where('type', 'opening')->update(['created_at' => now()->subDays(31)]);
        $service = app(SalesService::class);
        $now = now();
        try {
            for ($day = 29; $day >= 0; $day--) {
                $count = mt_rand(12, 24);
                for ($n = 0; $n < $count; $n++) {
                    $when = $now->copy()->subDays($day)->setTime(mt_rand(2, 13), mt_rand(0, 59), mt_rand(0, 59));
                    if ($when->gt($now)) {
                        $when = $now->copy()->subMinutes(mt_rand(1, 120));
                    }Carbon::setTestNow($when);
                    $branch = mt_rand(1, 3);
                    $uid = match ($branch) {
                        1 => 4,2 => 7,3 => 8
                    };
                    $actor = DB::table('users')->find($uid);
                    $req = Request::create('/api/sales', 'POST', ['branch_id' => $branch]);
                    $req->attributes->set('actor', $actor);
                    $chosen = array_rand($catalog, mt_rand(2, 6));
                    $items = [];
                    $net = 0;
                    $tax = 0;
                    foreach ($chosen as $p) {
                        $qty = mt_rand(1, 3);
                        $value = $catalog[$p][2] * $qty;
                        $net += $value;
                        $tax += (int) round($value * .11);
                        $items[] = ['product_id' => $p + 1, 'quantity' => $qty];
                    }$total = $net + $tax;
                    $method = ['cash', 'qris', 'debit', 'cash'][mt_rand(0, 3)];
                    DB::transaction(fn () => $service->checkout($req, ['branch_id' => $branch, 'customer_id' => mt_rand(0, 4) ? mt_rand(1, 30) : null, 'discount' => 0, 'items' => $items, 'payments' => [['method' => $method, 'amount' => $total, 'received' => $method === 'cash' ? (int) (ceil($total / 50000) * 50000) : $total, 'reference' => $method === 'cash' ? null : 'DEMO-'.mt_rand(100000, 999999)]]]));
                }
            }
        } finally {
            Carbon::setTestNow();
        }
        foreach ([1, 4, 9, 20, 32, 40] as $idx) {
            DB::transaction(function () use ($inv, $idx) {
                $s = $inv->lock(1, $idx);
                $inv->move(1, $idx, mt_rand(2, 12) - $s->quantity, 1, 'adjustment', 'DEMO-LOW-'.$idx, 'Contoh stok minimum');
            });
        }
        foreach (['posted', 'draft'] as $status) {
            DB::transaction(function () use ($status, $inv) {
                $num = 'PO-DEMO-'.$status;
                $id = DB::table('purchase_receipts')->insertGetId(['number' => $num, 'supplier_id' => 1, 'branch_id' => 1, 'user_id' => 5, 'status' => $status, 'total' => 250000, 'note' => 'Dokumen contoh penerimaan', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('purchase_receipt_items')->insert(['purchase_receipt_id' => $id, 'product_id' => 1, 'quantity' => 25, 'cost' => 10000]);
                if ($status === 'posted') {
                    $inv->move(1, 1, 25, 5, 'purchase', $num, null, 10000);
                }
            });
        }
        $recent = DB::table('sales')->where('branch_id', 1)->orderByDesc('created_at')->first();
        $line = DB::table('sale_items')->where('sale_id', $recent->id)->first();
        $req = Request::create('/api/sales/'.$recent->id.'/returns', 'POST', ['branch_id' => 1]);
        $req->attributes->set('actor', DB::table('users')->find(1));
        DB::transaction(fn () => $service->reverse($req,$recent->id,['reason' => 'Contoh retur: kemasan rusak', 'method' => 'cash', 'items' => [['sale_item_id' => $line->id, 'quantity' => 1, 'condition' => 'damaged']]]));
        $this->command?->info('Demo: 3 cabang, 8 akun, 50 produk, 30 pelanggan, 8 pemasok, 30 hari transaksi, retur, penerimaan dan ledger.');
    }
}
