<?php

use App\Services\Idempotency;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'smartpos_race_test') {
    fwrite(STDERR, "Only dedicated MySQL smartpos_race_test is permitted.\n");
    exit(2);
}
$mode = $argv[1];
if ($mode === 'prepare') {
    Artisan::call('migrate', ['--force' => true]);
    $suffix = Str::random(10);
    $ids = DB::transaction(function () use ($suffix) {
        $b = DB::table('branches')->insertGetId(['code' => 'R'.$suffix, 'name' => 'Race test', 'address' => 'Test', 'timezone' => 'Asia/Jakarta', 'tax_rate' => 1100, 'created_at' => now(), 'updated_at' => now()]);
        $u = DB::table('users')->insertGetId(['name' => 'Race actor', 'email' => $suffix.'@test.local', 'password' => password_hash(Str::random(32), PASSWORD_BCRYPT), 'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_branches')->insert(['user_id' => $u, 'branch_id' => $b]);
        $c = DB::table('categories')->insertGetId(['name' => 'Race '.$suffix, 'created_at' => now(), 'updated_at' => now()]);
        $products = [];
        foreach (['last', 'duplicate'] as $type) {
            $p = DB::table('products')->insertGetId(['category_id' => $c, 'sku' => $type.$suffix, 'name' => $type, 'price' => 10000, 'cost' => 6000, 'unit' => 'pcs', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('branch_stocks')->insert(['product_id' => $p, 'branch_id' => $b, 'quantity' => 0, 'average_cost' => 6000]);
            app(InventoryService::class)->move($b, $p, 1, $u, 'opening', 'TEST-'.$suffix, null, 6000);
            $products[$type] = $p;
        }if (! DB::table('store_settings')->exists()) {
            DB::table('store_settings')->insert(['name' => 'Race', 'receipt_footer' => 'Test', 'return_days' => 30, 'cashier_discount_limit' => 10]);
        }

return ['branch' => $b, 'user' => $u, 'products' => $products];
    });
    echo json_encode($ids);
    exit;
}
$ids = json_decode($argv[2], true, 512, JSON_THROW_ON_ERROR);
if ($mode === 'worker') {
    $product = $argv[3];
    $key = $argv[4];
    $start = (float) $argv[5];
    while (microtime(true) < $start) {
        usleep(1000);
    }
    $payload = ['branch_id' => $ids['branch'], 'discount' => 0, 'items' => [['product_id' => $ids['products'][$product], 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 11100, 'received' => 11100]]];
    $r = Request::create('/api/sales', 'POST', $payload);
    $r->headers->set('Idempotency-Key', $key);
    $r->attributes->set('actor', DB::table('users')->find($ids['user']));
    try {
        $result = app(Idempotency::class)->run($r, fn () => app(SalesService::class)->checkout($r, $payload));
        echo json_encode(['status' => 200, 'response' => $result]);
    } catch (HttpException $e) {
        echo json_encode(['status' => $e->getStatusCode(), 'message' => $e->getMessage()]);
    }exit;
}
if ($mode === 'verify') {
    $result = [];
    foreach ($ids['products'] as $type => $p) {
        $stock = (int) DB::table('branch_stocks')->where('branch_id', $ids['branch'])->where('product_id', $p)->value('quantity');
        $sold = (int) DB::table('sale_items')->where('product_id', $p)->sum('quantity');
        $moves = DB::table('stock_movements')->where('product_id', $p)->where('type', 'sale')->count();
        $result[$type] = compact('stock', 'sold', 'moves');
        if ($stock !== 0 || $sold !== 1 || $moves !== 1) {
            echo json_encode($result);
            exit(1);
        }
    }echo json_encode($result);
}
