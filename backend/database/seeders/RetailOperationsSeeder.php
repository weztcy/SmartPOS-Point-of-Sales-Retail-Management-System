<?php

namespace Database\Seeders;

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SalesController;
use App\Services\Idempotency;
use App\Services\InventoryService;
use App\Services\SalesService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

class RetailOperationsSeeder extends Seeder
{
    private const RUN_KEY = 'retail-operations-2026-v1';

    private const BASKETS = [
        ['DRK', 'SNK', 'DRK', 'BRD', 'CHL'],
        ['BSC', 'FRS', 'SPC', 'CAN', 'FRZ', 'FRS'],
        ['BRD', 'CHL', 'BVR', 'DRK', 'SNK'],
        ['PCL', 'CLN', 'HOM', 'KID', 'BSC'],
        ['FRZ', 'CAN', 'SPC', 'DRK', 'FRS', 'CHL'],
        ['PET', 'PET', 'HOM', 'CLN', 'SNK'],
        ['BVR', 'BRD', 'SNK', 'DRK', 'CHL', 'HOM'],
    ];

    private Randomizer $random;

    private object $owner;

    private InventoryService $stock;

    private InventoryController $inventory;

    private CatalogController $catalog;

    private SalesController $sales;

    private SalesService $salesService;

    private Idempotency $idempotency;

    private int $sequence;

    private array $departments;

    private array $assortment;

    private array $staff;

    private array $customers;

    private array $familiarCustomers;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Pengisian operasional hanya tersedia untuk lingkungan lokal atau pengujian.');
        }

        $this->owner = DB::table('users')->where('role', 'owner')->where('active', true)->orderBy('id')->first()
            ?? throw new RuntimeException('Pengisian memerlukan akun owner aktif.');
        $this->idempotency = app(Idempotency::class);
        $request = $this->request($this->owner, '/seed/retail-operations', key: self::RUN_KEY);
        $today = CarbonImmutable::now('Asia/Jakarta');
        try {
            $result = $this->idempotency->run($request, fn () => $this->populate($today));
        } finally {
            Carbon::setTestNow();
        }
        $this->command?->info(sprintf(
            'Dataset operasional %s s.d. %s tersedia: %d cabang aktif, %d penjualan baru.',
            $result['from'], $result['to'], $result['branches'], $result['sales'],
        ));
    }

    private function populate(CarbonImmutable $today): array
    {
        $this->random = new Randomizer(new Mt19937(104971));
        $this->sequence = 0;
        $this->departments = $this->assortment = $this->staff = $this->customers = $this->familiarCustomers = [];
        $this->stock = app(InventoryService::class);
        $this->inventory = app(InventoryController::class);
        $this->catalog = app(CatalogController::class);
        $this->sales = app(SalesController::class);
        $this->salesService = app(SalesService::class);

        $settings = DB::table('store_settings')->first()
            ?? throw new RuntimeException('Pengaturan toko harus sudah tersedia.');
        $existingProducts = DB::table('products')->where('active', true)->orderBy('id')->get();
        $existingBranches = DB::table('branches')->where('active', true)->orderBy('id')->get();
        $existingCashiers = DB::table('users')->where('role', 'cashier')->where('active', true)->get()->keyBy('id');
        $existingAssignments = DB::table('user_branches')->whereIn('user_id', $existingCashiers->keys())->get()->groupBy('branch_id');
        $branchCodes = array_column(RetailOperationsCatalog::BRANCHES, 0);
        if (DB::table('branches')->whereIn('code', $branchCodes)->exists()) {
            throw new RuntimeException('Kode cabang untuk dataset sudah digunakan.');
        }

        $firstDay = $today->startOfDay()->subDays(69);
        $this->at($firstDay->subDays(2));
        foreach (RetailOperationsCatalog::BRANCHES as $index => [$code, $name, $address, $area]) {
            $id = $this->create('branches', [
                'code' => $code, 'name' => $name, 'address' => $address,
                'phone' => $area.'-555-01'.(40 + $index * 7),
                'timezone' => 'Asia/Jakarta', 'tax_rate' => 1100, 'negative_stock' => false, 'active' => true,
            ]);
            $branch = DB::table('branches')->find($id);
            foreach ($existingProducts as $product) {
                $quantity = $this->pick([7, 9, 12, 14, 18, 24, 32]);
                $this->stock->move($id, $product->id, $quantity, $this->owner->id, 'opening', 'BA-'.$code.'-'.$firstDay->format('ymd'), 'Hitung fisik saat serah terima rak', (int) $product->cost);
            }
            $existingBranches->push($branch);
        }
        $branches = $existingBranches->all();
        $this->createAssortments();
        $this->createPeople($branches);
        foreach ($branches as $branch) {
            $branchId = $branch->id;
            foreach ($existingAssignments->get($branchId, []) as $assignment) {
                $this->staff[$branchId]['cashiers'][] = $existingCashiers[$assignment->user_id];
            }
            foreach ($this->departments as $department) {
                $this->receiveGoods($branch, $department, $department['products'], 'posted', true);
            }
        }

        $pending = [];
        $sales = 0;
        for ($offset = 0; $offset < 70; $offset++) {
            $day = $firstDay->addDays($offset);
            $lastMinute = $offset === 69 ? $today->hour * 60 + $today->minute : 21 * 60;
            if ($lastMinute < 7 * 60) {
                continue;
            }
            $events = $pending[$offset] ?? [];
            foreach ($branches as $index => $branch) {
                $weekday = match ($day->dayOfWeekIso) {
                    5 => $this->between(4, 7),
                    6, 7 => $this->between(5, 10),
                    default => $this->between(3, 6),
                };
                $volume = $weekday + ($index === 0 || $branch->code === 'JKS' ? 2 : 0)
                    + ($day->day >= 25 || $day->day <= 2 ? 1 : 0);
                $this->scheduleInventory($events, $branch, $branches, $index, $offset, $pending);
                for ($i = 0; $i < $volume; $i++) {
                    $minute = $this->shoppingMinute();
                    if ($minute > $lastMinute) {
                        continue;
                    }
                    $events[] = [$minute, function (CarbonImmutable $time) use ($branch, $minute, $offset, $settings, &$pending, &$sales) {
                        $sale = $this->checkout($branch, $minute, (int) $settings->cashier_discount_limit);
                        $sales++;
                        $this->scheduleReturn($pending, $sale, $branch, $time, $offset, (int) $settings->return_days);
                    }];
                }
            }
            usort($events, fn (array $a, array $b) => $a[0] <=> $b[0]);
            foreach ($events as [$minute, $event]) {
                if ($minute > $lastMinute) {
                    continue;
                }
                $time = $day->addMinutes($minute);
                $this->at($time);
                $event($time);
            }
        }

        // A few cycle counts and orders are still open at the end of the last completed shift.
        $this->at($today);
        foreach ($branches as $branch) {
            $this->leaveWorkInProgress($branch);
        }

        return [
            'from' => $firstDay->toDateString(), 'to' => $today->toDateString(),
            'branches' => count($branches), 'sales' => $sales,
        ];
    }

    private function createAssortments(): void
    {
        foreach (RetailOperationsCatalog::DEPARTMENTS as $index => [$name, $prefix, $emoji, $costPercent, $suppliers, $description, $assortment]) {
            $category = DB::table('categories')->where('name', $name)->value('id')
                ?? $this->create('categories', ['name' => $name, 'active' => true]);
            $supplierIds = [];
            foreach ($suppliers as $position => $supplier) {
                $location = $this->pick([
                    ['Sentra Niaga Cakung', 'Jakarta Timur', '021'],
                    ['Pergudangan Jatake', 'Tangerang', '021'],
                    ['Kawasan Pergudangan Rancaekek', 'Bandung', '022'],
                    ['Komplek Pergudangan Tambak Osowilangun', 'Surabaya', '031'],
                    ['Sentra Distribusi Terboyo', 'Semarang', '024'],
                    ['Pergudangan Cibitung', 'Bekasi', '021'],
                ]);
                $supplierIds[] = $this->create('suppliers', [
                    'name' => $supplier,
                    'email' => ($position ? 'order@' : 'penjualan@').Str::slug($supplier).'.test',
                    'phone' => $location[2].'-555-01'.(51 + $index * 2 + $position),
                    'address' => $location[0].' Blok '.$this->pick(['A', 'B', 'D', 'F']).'-'.$this->between(2, 18).', '.$location[1],
                    'active' => true,
                ]);
            }
            $products = [];
            $position = 0;
            foreach ($assortment as $product => $price) {
                $position++;
                preg_match('/(\d+(?:[,.]\d+)?\s?(?:kg|g|ml|L|s|Roll|Butir))$/u', $product, $size);
                $variant = $size[1] ?? null;
                $unit = match (true) {
                    $prefix === 'FRS' => 'pack',
                    str_ends_with($variant ?? '', 'ml'), str_ends_with($variant ?? '', 'L') => 'botol',
                    str_ends_with($variant ?? '', 's'), str_contains($product, 'Refill') => 'pack',
                    str_ends_with($variant ?? '', 'kg') => 'sak',
                    default => 'pcs',
                };
                if (str_contains($product, 'UHT') || str_contains($product, 'Refill')) {
                    $unit = 'pack';
                }
                $cost = (int) (round($price * ($costPercent + $this->between(-4, 4)) / 5000) * 50);
                $sku = 'NM-'.$prefix.'-'.sprintf('%03d', 20 + $position * 3 + $index);
                $barcode = $this->barcode(sprintf('221725%02d%04d', $index + 1, 27 + $position * 13));
                $min = in_array($prefix, ['FRS', 'FRZ', 'CHL', 'BRD', 'KID', 'PET'], true)
                    ? $this->between(3, 7)
                    : $this->between(7, 14);
                $id = $this->create('products', [
                    'name' => $product, 'sku' => $sku, 'category_id' => $category, 'emoji' => $emoji,
                    'unit' => $unit, 'variant' => $variant, 'description' => $description, 'price' => $price,
                    'cost' => $cost, 'min_stock' => $min, 'barcodes' => [$barcode], 'active' => true,
                ]);
                $products[$id] = ['id' => $id, 'price' => $price, 'cost' => $cost, 'min' => $min];
            }
            $this->departments[$prefix] = ['suppliers' => $supplierIds, 'products' => $products, 'short_life' => in_array($prefix, ['FRS', 'CHL', 'BRD'], true)];
            $this->assortment += $products;
        }
    }

    private function createPeople(array $branches): void
    {
        $used = array_fill_keys(DB::table('customers')->pluck('name')->merge(DB::table('users')->pluck('name'))->all(), true);
        $branchIds = array_column($branches, 'id');
        $dispatch = $this->staffAccount('Yoga Darmawan', 'inventory', $branchIds);
        $this->staffAccount('Tania Kurniawati', 'auditor', $branchIds);
        $this->staffAccount('Reynaldi Hartono', 'cashier', [$branchIds[0]], false);

        foreach ($branches as $index => $branch) {
            $id = $branch->id;
            $this->staff[$id] = [
                'cashiers' => [
                    $this->staffAccount($this->person($used), 'cashier', [$id]),
                    $this->staffAccount($this->person($used), 'cashier', [$id]),
                ],
                'manager' => $this->staffAccount($this->person($used), 'manager', [$id]),
                'inventory' => $this->staffAccount($this->person($used), 'inventory', [$id]),
                'dispatch' => $dispatch,
            ];
            $city = match ($branch->code) {
                'JKT' => 'Jakarta Pusat', 'BDG' => 'Bandung', 'SBY' => 'Surabaya',
                'JKS' => 'Jakarta Selatan', 'BKS' => 'Bekasi', 'TGR' => 'Tangerang Selatan', 'SMG' => 'Semarang',
                default => null,
            };
            $area = match ($branch->code) {
                'BDG' => '022', 'SBY' => '031', 'SMG' => '024', default => '021',
            };
            $localities = match ($branch->code) {
                'JKT' => ['Cikini', 'Gondangdia', 'Kramat', 'Kenari'],
                'BDG' => ['Ciumbuleuit', 'Cigadung', 'Coblong', 'Sekeloa'],
                'SBY' => ['Wonokromo', 'Dukuh Kupang', 'Darmo', 'Ketintang'],
                'JKS' => ['Tebet Barat', 'Kebon Baru', 'Bukit Duri', 'Manggarai'],
                'BKS' => ['Jakasetia', 'Pekayon Jaya', 'Jatiasih', 'Bojong Rawalumbu'],
                'TGR' => ['Pondok Aren', 'Pondok Jaya', 'Jurang Mangu', 'Pondok Kacang'],
                'SMG' => ['Srondol Wetan', 'Padangsari', 'Pudakpayung', 'Ngesrep'],
                default => [],
            };
            $memberCount = $this->between(50, 62);
            $workplaceNames = ['Kedai Dua Meja', 'Dapur Sela Pagi', 'Kantin Beringin', 'Studio Tiga Arah', 'Rumah Singgah Melati', 'Koperasi Pagi Sejuk', 'Kedai Sore Mentari'];
            for ($i = 0; $i < $memberCount; $i++) {
                $name = $i === 0 && isset($workplaceNames[$index]) ? $workplaceNames[$index] : $this->person($used);
                $email = str_replace('-', '.', Str::slug($name));
                $active = $i < $memberCount - 2;
                $customer = $this->create('customers', [
                    'name' => $name,
                    'email' => $this->between(1, 100) <= 77 ? $email.'@'.strtolower($branch->code).'.member.test' : null,
                    'phone' => $i < 10 ? $area.'-555-01'.(10 + $i + $index * 10) : null,
                    'address' => $localities && $this->between(1, 100) <= 63
                        ? $this->pick($localities).', '.$city
                        : null,
                    'active' => $active,
                ]);
                if ($active) {
                    $this->customers[$id][] = ['id' => $customer, 'name' => $name];
                }
            }
            $this->familiarCustomers[$id] = array_slice($this->customers[$id], 0, 12);
        }
    }

    private function person(array &$used): string
    {
        do {
            $first = $this->pick(RetailOperationsCatalog::FIRST_NAMES);
            $last = $this->pick(RetailOperationsCatalog::LAST_NAMES);
            $name = match ($this->between(1, 14)) {
                1 => $first,
                2 => $first.' '.$this->pick(['Ayu', 'Dwi', 'Eka', 'Putra', 'Rizki']).' '.$last,
                3 => $first.' '.$last[0].'.',
                default => $first.' '.$last,
            };
        } while (isset($used[$name]));
        $used[$name] = true;

        return $name;
    }

    private function staffAccount(string $name, string $role, array $branches, bool $active = true): object
    {
        $id = $this->create('users', [
            'name' => $name, 'role' => $role, 'branch_ids' => $branches, 'active' => $active,
            'email' => str_replace('-', '.', Str::slug($name)).'@nusantaramart.test',
            'password' => Str::random(32),
        ]);

        return DB::table('users')->find($id);
    }

    private function scheduleInventory(array &$events, object $branch, array $branches, int $index, int $offset, array &$pending): void
    {
        if ($offset > 2 && ($offset + $index) % 5 === 0) {
            $events[] = [$this->between(465, 610), fn () => $this->replenish($branch)];
        }
        if ($offset > 11 && ($offset + $index * 2) % 9 === 0) {
            $events[] = [$this->between(720, 845), function () use ($branch) {
                $department = $this->pick($this->departments);
                $product = $this->pick($department['products']);
                $count = $this->quantity($branch, $product['id']);
                if ($count >= 5) {
                    $type = $this->pick(['stocktake', 'stocktake', 'adjustment']);
                    $reason = $type === 'stocktake'
                        ? $this->pick(['Opname rak dan cadangan belakang berbeda dua unit', 'Hitung ulang bin setelah rotasi rak', 'Koreksi hitung kemasan satuan saat opname'])
                        : $this->pick(['Segel terbuka saat penataan rak', 'Kemasan penyok dari rak promo dikeluarkan', 'Kemasan bocor ditemukan saat inspeksi sore']);
                    $this->adjust($branch, $product['id'], $count, $count - $this->between(1, 3), $type, $reason);
                }
            }];
        }
        if ($offset > 5 && ($offset * count($branches) + $index) % 6 === 0) {
            $events[] = [$this->between(570, 750), function () use ($branch, $branches, $index, $offset, &$pending) {
                $to = $branches[($index + $this->between(1, count($branches) - 1)) % count($branches)];
                $department = $this->pick($this->departments);
                $product = $this->pick($department['products']);
                $count = $this->quantity($branch, $product['id']);
                if ($count < $product['min'] + 7) {
                    return;
                }
                $request = $this->operation($this->staff[$branch->id]['dispatch'], '/api/inventory/transfers', [
                    'branch_id' => $branch->id, 'to_branch_id' => $to->id, 'product_id' => $product['id'],
                    'quantity' => min($count - $product['min'], $this->pick([6, 8, 12, 16, 24])),
                ]);
                $transfer = $this->inventory->transfer($request, $this->stock, $this->idempotency);
                $arrival = $offset + $this->between(1, 2);
                $pending[$arrival][] = [$this->between(480, 660), function () use ($to, $transfer) {
                    $this->inventory->receiveTransfer(
                        $this->operation($this->staff[$to->id]['inventory'], '/api/inventory/transfers/'.$transfer['id'].'/receive'),
                        $transfer['id'], $this->stock, $this->idempotency,
                    );
                }];
            }];
        }
    }

    private function replenish(object $branch): void
    {
        $stocks = $this->stockLevels($branch);
        $priority = $this->departments;
        $shortages = array_map(fn (array $department) => array_sum(array_map(
            fn (array $product) => max(0, $product['min'] * 2 - $stocks[$product['id']]),
            $department['products'],
        )), $priority);
        uksort($priority, fn (string $a, string $b) => $shortages[$b] <=> $shortages[$a]);
        $department = $this->pick(array_slice($priority, 0, 3));
        $products = $department['products'];
        uasort($products, fn (array $a, array $b) => ($stocks[$a['id']] - $a['min']) <=> ($stocks[$b['id']] - $b['min']));
        $items = array_slice($products, 0, $this->between(3, 7));
        if ($this->between(1, 5) === 1) {
            $draft = $this->receiveGoods($branch, $department, $items, 'draft');
            $this->inventory->postReceipt(
                $this->operation($this->staff[$branch->id]['manager'], '/api/purchase-receipts/'.$draft['id'].'/post'),
                $draft['id'], $this->stock, $this->idempotency,
            );

            return;
        }
        $this->receiveGoods($branch, $department, $items, 'posted');
    }

    private function receiveGoods(object $branch, array $department, array $products, string $status, bool $opening = false): array
    {
        $items = [];
        foreach ($products as $product) {
            $quantity = $department['short_life']
                ? $this->pick([12, 16, 20, 24, 30, 36])
                : $this->pick([24, 30, 36, 48, 60, 72]);
            $items[] = [
                'product_id' => $product['id'], 'quantity' => $quantity,
                'cost' => (int) (round($product['cost'] * $this->between(97, 103) / 5000) * 50),
            ];
        }
        $note = match (true) {
            $opening => 'Pengisian rak awal; jumlah fisik cocok dengan surat jalan.',
            $status === 'draft' => $this->pick(['Dokumen diterima, menunggu verifikasi faktur.', 'Penghitungan fisik belum selesai pada pergantian shift.', 'Barang datang sore, menunggu pengecekan segel.']),
            $department['short_life'] => $this->pick(['Lot lebih dulu masuk ditempatkan di depan rak.', 'Kondisi kemasan dan tanggal simpan sudah dicek.']),
            default => $this->pick([null, 'Karton utuh diterima di pintu belakang.', 'Harga sesuai faktur minggu ini.', 'Jumlah dicek bersama pengemudi sebelum bongkar.', 'Barang untuk pengisian ulang rak akhir pekan.']),
        };

        return $this->inventory->receipt($this->operation($this->staff[$branch->id]['inventory'], '/api/purchase-receipts', [
            'branch_id' => $branch->id, 'supplier_id' => $opening ? $department['suppliers'][0] : $this->pick($department['suppliers']),
            'status' => $status, 'note' => $note, 'items' => $items,
        ]), $this->stock, $this->idempotency);
    }

    private function checkout(object $branch, int $minute, int $cashierLimit): array
    {
        $team = $this->staff[$branch->id];
        $cashiers = $team['cashiers'];
        $actor = $this->between(1, 32) === 1 ? $team['manager'] : $cashiers[$minute < 14 * 60 ? 0 : 1];
        if (isset($cashiers[2]) && $this->between(1, 4) === 1) {
            $actor = $cashiers[2];
        }
        $basket = $this->basket($branch);
        $customer = $this->between(1, 100) <= 70
            ? $this->pick($this->between(1, 100) <= 56 ? $this->familiarCustomers[$branch->id] : $this->customers[$branch->id])
            : null;
        $subtotal = array_sum(array_map(fn (array $line) => $line['price'] * $line['quantity'], $basket));
        $cap = intdiv($subtotal * $cashierLimit, 100);
        $itemDiscount = 0;
        if ($this->between(1, 100) <= 18) {
            $itemDiscount = min($cap, $this->pick([500, 750, 1000, 1500]), intdiv($basket[0]['price'], 6));
            $basket[0]['discount'] = $itemDiscount;
        }
        $discount = $customer && $subtotal > 28000 && $this->between(1, 100) <= 11
            ? min($cap - $itemDiscount, $this->pick([1000, 1500, 2000, 2500, 3000]))
            : 0;
        $total = $this->amountDue($basket, $discount, (int) $branch->tax_rate);
        $payments = $this->payments($total, $branch, $minute);
        $note = $this->between(1, 100) <= 9 ? $this->pick([
            'Struk diminta untuk reimburse kantor.', 'Pisahkan barang dingin dari belanja kering.',
            'Barang dibawa tanpa kantong tambahan.', 'Pesanan sudah diambil di kasir.',
            'Pembeli membawa tas belanja sendiri.', 'Siapkan struk bersama bukti pembayaran.',
        ]) : null;
        $request = $this->operation($actor, '/api/sales', [
            'branch_id' => $branch->id, 'customer_id' => $customer['id'] ?? null, 'discount' => $discount,
            'items' => array_map(fn (array $line) => [
                'product_id' => $line['product_id'], 'quantity' => $line['quantity'], 'discount' => $line['discount'],
            ], $basket),
            'payments' => $payments, 'note' => $note,
        ]);
        $result = $this->sales->store($request, $this->idempotency, $this->salesService);

        return [...$result, 'method' => $payments[0]['method']];
    }

    private function basket(object $branch, bool $held = false): array
    {
        $profile = self::BASKETS[$this->pick([0, 0, 0, 1, 1, 1, 2, 2, 3, 3, 4, 4, 5, 6])];
        $count = $held ? $this->between(2, 4) : $this->pick([1, 2, 2, 3, 3, 3, 4, 4, 5, 6]);
        $available = $this->stockLevels($branch)->filter(fn (int $stock) => $stock > 0)->all();
        $selected = [];
        $priorities = $this->random->shuffleArray($profile);
        for ($i = 0; $i < $count; $i++) {
            $group = $priorities[$i % count($priorities)];
            $pool = array_intersect_key($available, $this->departments[$group]['products']);
            if ($available === []) {
                break;
            }
            $id = $this->random->pickArrayKeys($pool ?: $available, 1)[0];
            $quantity = min($available[$id], $this->pick([1, 1, 1, 1, 1, 2, 2, 3, 4]));
            $selected[$id] = ['product_id' => $id, 'price' => $this->assortment[$id]['price'], 'quantity' => $quantity, 'discount' => 0];
            unset($available[$id]);
        }
        if ($selected === []) {
            throw new RuntimeException('Tidak ada stok yang dapat dijual di '.$branch->code.'.');
        }
        ksort($selected);

        return array_values($selected);
    }

    private function amountDue(array $basket, int $discount, int $taxRate): int
    {
        $bases = array_map(fn (array $line) => $line['price'] * $line['quantity'] - $line['discount'], $basket);
        $base = array_sum($bases);
        $unallocated = $discount;
        $total = 0;
        foreach ($bases as $index => $line) {
            $share = $index === array_key_last($bases) ? $unallocated : intdiv($discount * $line, $base);
            $net = $line - $share;
            $total += $net + intdiv($net * $taxRate + 5000, 10000);
            $unallocated -= $share;
        }

        return $total;
    }

    private function payments(int $total, object $branch, int $minute): array
    {
        $urban = in_array($branch->code, ['JKT', 'JKS', 'TGR'], true);
        $method = $this->pick($urban
            ? ['qris', 'qris', 'qris', 'qris', 'cash', 'cash', 'debit', 'debit', 'transfer']
            : ['cash', 'cash', 'cash', 'cash', 'qris', 'qris', 'qris', 'debit', 'transfer']);
        if ($method === 'transfer' && $total < 65000) {
            $method = $minute < 12 * 60 ? 'cash' : 'qris';
        }
        if ($total >= 40000 && $this->between(1, 100) <= 7) {
            $cash = $this->pick([10000, 15000, 20000, 25000]);

            return [$this->payment('cash', $cash, $branch, true), $this->payment($this->pick(['qris', 'qris', 'debit', 'transfer']), $total - $cash, $branch)];
        }

        return [$this->payment($method, $total, $branch)];
    }

    private function payment(string $method, int $amount, object $branch, bool $exactCash = false): array
    {
        $received = $amount;
        $reference = null;
        if ($method === 'cash' && ! $exactCash && $this->between(1, 100) <= 79) {
            $denomination = $amount < 23000 ? $this->pick([5000, 10000, 20000]) : $this->pick([10000, 20000, 50000, 100000]);
            $received = intdiv($amount + $denomination - 1, $denomination) * $denomination;
        } elseif ($method !== 'cash') {
            $prefix = match ($method) {
                'qris' => 'QR', 'debit' => 'EDC', 'transfer' => 'MB',
            };
            $reference = $prefix.'-'.$branch->code.'-'.now()->format('ymdHis').'-'.$this->between(1020, 9899).'-'.$this->sequence;
        }

        return ['method' => $method, 'amount' => $amount, 'received' => $received, 'reference' => $reference];
    }

    private function scheduleReturn(array &$pending, array $sale, object $branch, CarbonImmutable $time, int $offset, int $returnDays): void
    {
        $draw = $this->between(1, 1000);
        if ($draw > 36) {
            return;
        }
        if ($draw <= 7) {
            $this->reverse($sale, $branch, 'void');

            return;
        }
        if ($returnDays < 1) {
            return;
        }
        $lag = $this->between(1, min(8, $returnDays));
        // Stay within the configured interval even when the clock time is later on the final day.
        $limit = $lag === $returnDays ? (int) ($time->hour * 60 + $time->minute) : 19 * 60;
        $minute = $this->between(min(9 * 60, $limit), $limit);
        $kind = match (true) {
            $draw <= 14 => 'full',
            $draw <= 24 => 'damaged',
            default => 'partial',
        };
        $pending[$offset + $lag][] = [$minute, fn () => $this->reverse($sale, $branch, $kind)];
    }

    private function reverse(array $sale, object $branch, string $kind): void
    {
        $reason = match ($kind) {
            'void' => $this->pick(['Struk tercatat dua kali saat pembayaran.', 'Metode pembayaran salah dipilih sebelum pelanggan meninggalkan kasir.', 'Pesanan dibatalkan sebelum barang diserahkan.']),
            'full' => $this->pick(['Pembeli menukar paket belanja dengan ukuran lain.', 'Seluruh paket dikembalikan; segel dan struk lengkap.']),
            'damaged' => $this->pick(['Kemasan bocor saat dibuka; pisahkan di karantina.', 'Segel terlepas saat barang diterima pembeli.']),
            default => $this->pick(['Pembeli salah mengambil ukuran; kemasan masih utuh.', 'Salah satu barang tidak sesuai kebutuhan. Segel masih utuh.', 'Kelebihan satu unit dalam belanja kantor.']),
        };
        $data = ['reason' => $reason, 'method' => $kind !== 'void' && $this->between(1, 6) === 1 ? 'store_credit' : $sale['method']];
        if ($kind !== 'void') {
            $lines = DB::table('sale_items')->where('sale_id', $sale['id'])->orderBy('id')->get();
            $chosen = $kind === 'full' ? $lines->all() : [$this->pick($lines->all())];
            $data['items'] = array_map(fn (object $line) => [
                'sale_item_id' => $line->id, 'quantity' => $kind === 'full' ? $line->quantity : 1,
                'condition' => $kind === 'damaged' ? 'damaged' : 'resellable',
            ], $chosen);
        }
        $route = '/api/sales/'.$sale['id'].($kind === 'void' ? '/void' : '/returns');
        $this->sales->reverse($this->operation($this->staff[$branch->id]['manager'], $route, $data),
            $sale['id'], $this->idempotency, $this->salesService);
    }

    private function leaveWorkInProgress(object $branch): void
    {
        $team = $this->staff[$branch->id];
        $counts = DB::table('branch_stocks as s')->join('products as p', 'p.id', '=', 's.product_id')
            ->where('s.branch_id', $branch->id)->whereIn('s.product_id', array_keys($this->assortment))->whereColumn('s.quantity', '>', 'p.min_stock')
            ->orderByRaw('s.quantity - p.min_stock')->orderBy('s.id')->limit(3)->get(['s.*', 'p.min_stock']);
        foreach ($counts as $i => $stock) {
            $this->adjust($branch, $stock->product_id, $stock->quantity, max(0, $stock->min_stock - $this->between(1, 4)),
                $i === 0 ? 'adjustment' : 'stocktake',
                ['Barang rusak dipisahkan setelah pemeriksaan rak', 'Opname rak depan sebelum pemesanan ulang', 'Sisa display cocok hitung fisik, cadangan belakang habis'][$i],
            );
        }
        foreach ($this->random->pickArrayKeys($this->departments, 2) as $group) {
            $department = $this->departments[$group];
            $products = array_values($department['products']);
            $this->receiveGoods($branch, $department, array_slice($this->random->shuffleArray($products), 0, $this->between(2, 5)), 'draft');
        }
        $holdNames = ['Titipan %s', 'Ambil sore — %s', 'Pesanan besok — %s', 'Kantong disiapkan untuk %s', 'Ambil setelah pulang kerja — %s'];
        foreach ([$this->owner, ...$team['cashiers']] as $index => $actor) {
            foreach (array_slice($this->familiarCustomers[$branch->id], $index * 2, 2) as $member) {
                $basket = $this->basket($branch, true);
                $this->sales->hold($this->request($actor, '/api/held-carts', [
                    'branch_id' => $branch->id,
                    'name' => sprintf($this->pick($holdNames), $member['name']),
                    'cart' => [
                        'items' => array_map(fn (array $line) => [
                            'product_id' => $line['product_id'], 'quantity' => $line['quantity'],
                        ], $basket),
                        'discount' => 0, 'customer_id' => $member['id'],
                        'note' => $this->pick(['Konfirmasi sebelum dibayar.', 'Titip di dekat meja kasir.', 'Pelanggan akan sekalian mengambil belanjaan dingin.', null]),
                    ],
                ]));
            }
        }
    }

    private function adjust(object $branch, int $product, int $before, int $after, string $type, string $reason): void
    {
        $this->inventory->adjust($this->operation($this->staff[$branch->id]['inventory'], '/api/inventory/adjustments', [
            'branch_id' => $branch->id, 'product_id' => $product, 'quantity' => $after,
            'expected_quantity' => $before, 'type' => $type, 'reason' => $reason,
        ]), $this->stock, $this->idempotency);
    }

    private function shoppingMinute(): int
    {
        return match ($this->between(1, 10)) {
            1, 2 => $this->between(425, 560),
            3, 4, 5 => $this->between(665, 840),
            6, 7, 8, 9 => $this->between(975, 1150),
            default => $this->between(1151, 1245),
        };
    }

    private function quantity(object $branch, int $product): int
    {
        return (int) DB::table('branch_stocks')->where('branch_id', $branch->id)->where('product_id', $product)->value('quantity');
    }

    private function stockLevels(object $branch): Collection
    {
        return DB::table('branch_stocks')->where('branch_id', $branch->id)
            ->whereIn('product_id', array_keys($this->assortment))->pluck('quantity', 'product_id');
    }

    private function create(string $table, array $data): int
    {
        return $this->catalog->save($this->request($this->owner, '/api/'.$table, $data), $table)['id'];
    }

    private function operation(object $actor, string $path, array $data = []): Request
    {
        return $this->request($actor, $path, $data, self::RUN_KEY.'-'.++$this->sequence);
    }

    private function request(object $actor, string $path, array $data = [], ?string $key = null): Request
    {
        $request = Request::create($path, 'POST', $data, server: $key === null ? [] : ['HTTP_IDEMPOTENCY_KEY' => $key]);
        $request->attributes->set('actor', $actor);

        return $request;
    }

    private function at(CarbonImmutable $time): void
    {
        Carbon::setTestNow($time->utc());
    }

    private function between(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    private function pick(array $values): mixed
    {
        return $values[$this->random->pickArrayKeys($values, 1)[0]];
    }

    private function barcode(string $digits): string
    {
        $sum = 0;
        foreach (str_split($digits) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 ? 3 : 1);
        }

        return $digits.((10 - $sum % 10) % 10);
    }
}
