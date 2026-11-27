<?php

namespace App\Services;

use App\Support\Access;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalesService
{
    public function __construct(private InventoryService $inventory) {}

    public function checkout(Request $r, array $d): array
    {
        $branch = Access::branch($r, (int) $d['branch_id'], true);
        $u = $r->attributes->get('actor');
        $items = $d['items'];
        usort($items, fn ($a, $b) => $a['product_id'] <=> $b['product_id']);
        if (! empty($d['customer_id'])) {
            abort_unless(DB::table('customers')->where('id', $d['customer_id'])->where('active', true)->exists(), 422, 'Pelanggan tidak aktif.');
        }
        $lines = [];
        $subtotal = 0;
        $itemDiscount = 0;
        foreach ($items as $item) {
            $p = DB::table('products')->where('id', $item['product_id'])->where('active', true)->first() ?? abort(422, 'Produk tidak aktif.');
            $stock = $this->inventory->lock($branch->id, $p->id);
            $gross = $p->price * $item['quantity'];
            $discount = $item['discount'] ?? 0;
            abort_if($discount > $gross, 422, 'Diskon item melebihi nilai item.');
            abort_if(! $branch->negative_stock && $stock->quantity < $item['quantity'], 422, 'Stok '.$p->name.' tidak cukup.');
            $subtotal += $gross;
            $itemDiscount += $discount;
            $lines[] = ['product_id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'quantity' => $item['quantity'], 'price' => $p->price, 'cost' => $stock->average_cost, 'discount' => $discount, 'net' => $gross - $discount];
        }
        $orderDiscount = $d['discount'] ?? 0;
        $base = $subtotal - $itemDiscount;
        abort_if($orderDiscount > $base, 422, 'Diskon melebihi subtotal.');
        $settings = DB::table('store_settings')->first();
        abort_if($u->role === 'cashier' && ($itemDiscount + $orderDiscount) > floor($subtotal * $settings->cashier_discount_limit / 100), 403, 'Diskon melebihi batas kasir; minta manajer memproses transaksi.');
        $allocated = 0;
        $tax = 0;
        $cost = 0;
        $net = $base - $orderDiscount;
        foreach ($lines as $i => &$line) {
            $share = $i === count($lines) - 1 ? $orderDiscount - $allocated : ($base ? (int) floor($orderDiscount * $line['net'] / $base) : 0);
            $allocated += $share;
            $line['discount'] += $share;
            $line['net'] -= $share;
            $line['tax'] = (int) round($line['net'] * $branch->tax_rate / 10000);
            $line['total'] = $line['net'] + $line['tax'];
            $tax += $line['tax'];
            $cost += $line['cost'] * $line['quantity'];
        }unset($line);
        $total = $net + $tax;
        $paymentTotal = array_sum(array_column($d['payments'], 'amount'));
        abort_unless($paymentTotal === $total, 422, 'Alokasi pembayaran harus sama dengan total tagihan.');
        $received = 0;
        $change = 0;
        foreach ($d['payments'] as &$payment) {
            $payment['received'] = $payment['received'] ?? $payment['amount'];
            abort_if($payment['received'] < $payment['amount'], 422, 'Pembayaran tidak mencukupi.');
            if ($payment['method'] !== 'cash') {
                abort_unless($payment['received'] === $payment['amount'], 422, 'Pembayaran non-tunai harus tepat.');
                abort_if(empty($payment['reference']), 422, 'Referensi pembayaran non-tunai wajib diisi.');
            }$received += $payment['received'];
            $change += $payment['received'] - $payment['amount'];
        }unset($payment);
        $number = 'SP-'.$branch->code.'-'.now()->format('ymd').'-'.strtoupper(Str::random(8));
        $id = DB::table('sales')->insertGetId(['number' => $number, 'branch_id' => $branch->id, 'user_id' => $u->id, 'customer_id' => $d['customer_id'] ?? null, 'status' => 'paid', 'subtotal' => $subtotal, 'discount' => $itemDiscount + $orderDiscount, 'net' => $net, 'tax' => $tax, 'total' => $total, 'cost' => $cost, 'tax_rate' => $branch->tax_rate, 'received' => $received, 'change_amount' => $change, 'note' => $d['note'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        foreach ($lines as $line) {
            DB::table('sale_items')->insert(['sale_id' => $id, ...$line]);
            $this->inventory->move($branch->id, $line['product_id'], -$line['quantity'], $u->id, 'sale', $number, null, null, (bool) $branch->negative_stock);
        }
        foreach ($d['payments'] as $payment) {
            DB::table('payments')->insert(['sale_id' => $id, 'method' => $payment['method'], 'amount' => $payment['amount'], 'received' => $payment['received'], 'reference' => $payment['reference'] ?? null, 'created_at' => now()]);
        }
        Audit::record($u->id, $branch->id, 'sale.paid', 'sales', $id, null, ['number' => $number, 'total' => $total]);

        return ['id' => $id, 'number' => $number, 'total' => $total, 'change_amount' => $change];
    }

    public function reverse(Request $r, int $id, array $d, bool $void = false): array
    {
        $sale = DB::table('sales')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
        Access::branch($r, $sale->branch_id);
        abort_if($sale->status === 'void', 422, 'Transaksi sudah dibatalkan.');
        $u = $r->attributes->get('actor');
        $lines = DB::table('sale_items')->where('sale_id', $id)->orderBy('product_id')->lockForUpdate()->get();
        if ($void) {
            abort_if($lines->sum('returned_quantity') > 0, 422, 'Transaksi memiliki retur. Retur sisa item untuk penyelesaian penuh.');
        } else {
            abort_if(now()->diffInDays(Carbon::parse($sale->created_at), true) > DB::table('store_settings')->value('return_days'), 422, 'Transaksi melewati batas waktu retur.');
        }
        $requested = $void ? $lines->map(fn ($x) => ['sale_item_id' => $x->id, 'quantity' => $x->quantity, 'condition' => 'resellable'])->all() : $d['items'];
        $amount = 0;
        $returns = [];
        foreach ($requested as $item) {
            $line = $lines->firstWhere('id', $item['sale_item_id']);
            abort_unless($line, 422, 'Item bukan bagian transaksi ini.');
            $q = $item['quantity'];
            abort_if($q > $line->quantity - $line->returned_quantity, 422, 'Kuantitas retur melebihi sisa yang dibeli.');
            $fraction = fn ($value) => (int) round($value * ($line->returned_quantity + $q) / $line->quantity) - (int) round($value * $line->returned_quantity / $line->quantity);
            $net = $fraction($line->net);
            $tax = $fraction($line->tax);
            $returns[] = ['sale_item_id' => $line->id, 'quantity' => $q, 'restock' => $item['condition'] === 'resellable', 'condition' => $item['condition'], 'net' => $net, 'tax' => $tax, 'cost' => $item['condition'] === 'resellable' ? $line->cost * $q : 0, 'amount' => $net + $tax, 'product_id' => $line->product_id, 'unit_cost' => $line->cost];
            $amount += $net + $tax;
        }
        $number = ($void ? 'VD-' : 'RT-').strtoupper(Str::random(12));
        $rid = DB::table('sale_returns')->insertGetId(['sale_id' => $id, 'user_id' => $u->id, 'number' => $number, 'type' => $void ? 'void' : 'return', 'reason' => $d['reason'], 'method' => $d['method'], 'amount' => $amount, 'created_at' => now()]);
        foreach ($returns as $line) {
            $pid = $line['product_id'];
            $unitCost = $line['unit_cost'];
            unset($line['product_id'],$line['unit_cost']);
            DB::table('return_items')->insert(['sale_return_id' => $rid, ...$line]);
            DB::table('sale_items')->where('id', $line['sale_item_id'])->increment('returned_quantity', $line['quantity']);
            if ($line['restock']) {
                $this->inventory->move($sale->branch_id, $pid, $line['quantity'], $u->id, $void ? 'void' : 'return', $number, $d['reason'], $unitCost, true);
            } else {
                Audit::record($u->id, $sale->branch_id, 'return.quarantine', 'products', $pid, null, ['quantity' => $line['quantity'], 'location' => 'Karantina / tidak layak jual'], $d['reason']);
            }
        }
        $remaining = DB::table('sale_items')->where('sale_id', $id)->selectRaw('SUM(quantity-returned_quantity) as n')->value('n');
        $status = $void ? 'void' : ($remaining ? 'partial_return' : 'returned');
        DB::table('sales')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        Audit::record($u->id,$sale->branch_id,$void ? 'sale.void' : 'sale.return','sales',$id,['status' => $sale->status],['status' => $status, 'refund' => $amount, 'return_id' => $rid, 'approved_by' => $u->id],$d['reason']);

        return ['id' => $rid, 'number' => $number, 'amount' => $amount];
    }
}
