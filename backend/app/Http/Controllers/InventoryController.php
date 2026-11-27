<?php

namespace App\Http\Controllers;

use App\Services\Idempotency;
use App\Services\InventoryService;
use App\Services\ReconciliationService;
use App\Support\Access;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function reconcile(Request $r, ReconciliationService $service)
    {
        Access::need($r, 'inventory.read');

        return $service->check(Access::filterIds($r));
    }

    public function receiptDetail(Request $r, int $id)
    {
        Access::need($r, 'inventory.read');
        Access::need($r, 'cost.read');
        $p = DB::table('purchase_receipts')->find($id) ?? abort(404);
        Access::branch($r, $p->branch_id);
        $p->items = DB::table('purchase_receipt_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.purchase_receipt_id', $id)->select('i.*', 'p.name')->get();
        $p->supplier = DB::table('suppliers')->where('id', $p->supplier_id)->value('name');
        $p->branch = DB::table('branches')->where('id', $p->branch_id)->value('name');

        return $p;
    }

    public function stocks(Request $r)
    {
        Access::need($r, 'inventory.read');
        $q = DB::table('branch_stocks as s')->join('products as p', 'p.id', '=', 's.product_id')->join('branches as b', 'b.id', '=', 's.branch_id')->whereIn('s.branch_id', Access::filterIds($r));
        if ($r->filled('search')) {
            $q->where('p.name', 'like', '%'.$r->input('search').'%');
        }if ($r->boolean('low')) {
            $q->whereColumn('s.quantity', '<=', 'p.min_stock');
        }$fields = ['s.id', 's.branch_id', 's.product_id', 's.quantity', 'p.name', 'p.sku', 'p.emoji', 'p.min_stock', 'b.name as branch'];
        if (Access::can($r, 'cost.read')) {
            $fields[] = 's.average_cost';
        }

        return $q->select($fields)->orderBy('s.quantity')->orderBy('s.id')->paginate(100);
    }

    public function movements(Request $r)
    {
        Access::need($r, 'inventory.read');
        $q = DB::table('stock_movements as m')->join('products as p', 'p.id', '=', 'm.product_id')->join('users as u', 'u.id', '=', 'm.user_id')->join('branches as b', 'b.id', '=', 'm.branch_id')->whereIn('m.branch_id', Access::filterIds($r))->select('m.*', 'p.name as product', 'p.sku', 'u.name as actor', 'b.name as branch');
        foreach (['product_id', 'type'] as $k) {
            if ($r->filled($k)) {
                $q->where('m.'.$k, $r->input($k));
            }
        }foreach (['from', 'to'] as $k) {
            if ($r->filled($k)) {
                $r->validate([$k => 'date_format:Y-m-d']);
                $date = Carbon::parse($r->input($k), 'Asia/Jakarta');
                $q->where('m.created_at', $k === 'from' ? '>=' : '<=', ($k === 'from' ? $date->startOfDay() : $date->endOfDay())->utc());
            }
        }

        return $q->orderByDesc('m.id')->paginate(50);
    }

    public function adjust(Request $r, InventoryService $inv, Idempotency $idem)
    {
        Access::need($r, 'inventory.write');
        $b = Access::branch($r, null, true);
        $d = $r->validate(['product_id' => 'required|integer|exists:products,id', 'quantity' => 'required|integer|min:0|max:1000000', 'expected_quantity' => 'required|integer', 'reason' => 'required|string|min:5|max:1000', 'type' => 'required|in:adjustment,stocktake']);

        return $idem->run($r, function () use ($r, $b, $d, $inv) {
            $s = $inv->lock($b->id, $d['product_id']);
            abort_unless($s->quantity === $d['expected_quantity'], 409, 'Stok berubah sejak dibuka. Muat ulang sebelum menyesuaikan.');
            $ref = 'ADJ-'.strtoupper(Str::random(10));
            $delta = $d['quantity'] - $s->quantity;
            abort_if($delta === 0, 422, 'Tidak ada selisih stok.');
            $result = $inv->move($b->id, $d['product_id'], $delta, $r->attributes->get('actor')->id, $d['type'], $ref, $d['reason']);
            Audit::record($r->attributes->get('actor')->id, $b->id, 'stock.'.$d['type'], 'products', $d['product_id'], ['quantity' => $s->quantity], ['quantity' => $d['quantity']], $d['reason']);

            return ['reference' => $ref, ...(array) $result];
        });
    }

    public function receipts(Request $r)
    {
        Access::need($r, 'inventory.read');
        Access::need($r, 'cost.read');

        return DB::table('purchase_receipts as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')->join('branches as b', 'b.id', '=', 'p.branch_id')->whereIn('p.branch_id', Access::filterIds($r))->select('p.*', 's.name as supplier', 'b.name as branch')->orderByDesc('p.id')->paginate(50);
    }

    public function receipt(Request $r, InventoryService $inv, Idempotency $idem)
    {
        Access::need($r, 'inventory.write');
        $b = Access::branch($r, null, true);
        $d = $r->validate(['supplier_id' => 'required|exists:suppliers,id', 'status' => 'required|in:draft,posted', 'note' => 'nullable|string|max:1000', 'items' => 'required|array|min:1|max:100', 'items.*.product_id' => 'required|integer|exists:products,id|distinct', 'items.*.quantity' => 'required|integer|min:1|max:1000000', 'items.*.cost' => 'required|integer|min:0|max:1000000000']);
        abort_unless(DB::table('suppliers')->where('id', $d['supplier_id'])->where('active', true)->exists(), 422, 'Pemasok tidak aktif.');

        return $idem->run($r, function () use ($r, $inv, $b, $d) {
            $uid = $r->attributes->get('actor')->id;
            $number = 'PO-'.$b->code.'-'.strtoupper(Str::random(10));
            $items = $d['items'];
            usort($items, fn ($a, $b) => $a['product_id'] <=> $b['product_id']);
            $total = array_sum(array_map(fn ($i) => $i['quantity'] * $i['cost'], $items));
            $id = DB::table('purchase_receipts')->insertGetId(['number' => $number, 'supplier_id' => $d['supplier_id'], 'branch_id' => $b->id, 'user_id' => $uid, 'status' => $d['status'], 'note' => $d['note'] ?? null, 'total' => $total, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($items as $i) {
                DB::table('purchase_receipt_items')->insert(['purchase_receipt_id' => $id, 'product_id' => $i['product_id'], 'quantity' => $i['quantity'], 'cost' => $i['cost']]);
                if ($d['status'] === 'posted') {
                    $inv->move($b->id, $i['product_id'], $i['quantity'], $uid, 'purchase', $number, null, $i['cost'], true);
                }
            }Audit::record($uid, $b->id, 'purchase.'.$d['status'], 'purchase_receipts', $id, null, ['number' => $number, 'total' => $total]);

            return ['id' => $id, 'number' => $number];
        });
    }

    public function postReceipt(Request $r, int $id, InventoryService $inv, Idempotency $idem)
    {
        Access::need($r, 'inventory.write');

        return $idem->run($r, function () use ($r, $id, $inv) {
            $p = DB::table('purchase_receipts')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            Access::branch($r, $p->branch_id);
            abort_unless($p->status === 'draft', 422, 'Penerimaan sudah diposting.');
            foreach (DB::table('purchase_receipt_items')->where('purchase_receipt_id', $id)->orderBy('product_id')->get() as $i) {
                $inv->move($p->branch_id, $i->product_id, $i->quantity, $r->attributes->get('actor')->id, 'purchase', $p->number, null, $i->cost, true);
            }DB::table('purchase_receipts')->where('id', $id)->update(['status' => 'posted', 'updated_at' => now()]);
            Audit::record($r->attributes->get('actor')->id, $p->branch_id, 'purchase.posted', 'purchase_receipts', $id, ['status' => 'draft'], ['status' => 'posted']);

            return ['id' => $id];
        });
    }

    public function transfers(Request $r)
    {
        Access::need($r, 'inventory.read');
        $ids = Access::filterIds($r);

        return DB::table('stock_transfers as t')->join('products as p', 'p.id', '=', 't.product_id')->join('branches as f', 'f.id', '=', 't.from_branch_id')->join('branches as b', 'b.id', '=', 't.to_branch_id')->where(fn ($q) => $q->whereIn('t.from_branch_id', $ids)->orWhereIn('t.to_branch_id', $ids))->select('t.*', 'p.name as product', 'f.name as from_branch', 'b.name as to_branch')->orderByDesc('t.id')->paginate(50);
    }

    public function transfer(Request $r, InventoryService $inv, Idempotency $idem)
    {
        Access::need($r, 'inventory.write');
        $d = $r->validate(['branch_id' => 'required|integer', 'to_branch_id' => 'required|integer|different:branch_id', 'product_id' => 'required|integer|exists:products,id', 'quantity' => 'required|integer|min:1|max:1000000']);
        Access::branch($r, $d['branch_id'], true);
        Access::branch($r, $d['to_branch_id'], true);

        return $idem->run($r, function () use ($r, $inv, $d) {
            $u = $r->attributes->get('actor')->id;
            $s = $inv->lock($d['branch_id'], $d['product_id']);
            $num = 'TR-'.strtoupper(Str::random(10));
            $inv->move($d['branch_id'], $d['product_id'], -$d['quantity'], $u, 'transfer_out', $num);
            $id = DB::table('stock_transfers')->insertGetId(['number' => $num, 'from_branch_id' => $d['branch_id'], 'to_branch_id' => $d['to_branch_id'], 'product_id' => $d['product_id'], 'quantity' => $d['quantity'], 'cost' => $s->average_cost, 'user_id' => $u, 'status' => 'shipped', 'created_at' => now(), 'updated_at' => now()]);
            Audit::record($u, $d['branch_id'], 'transfer.shipped', 'stock_transfers', $id, null, $d);

            return ['id' => $id];
        });
    }

    public function receiveTransfer(Request $r, int $id, InventoryService $inv, Idempotency $idem)
    {
        Access::need($r, 'inventory.write');

        return $idem->run($r, function () use ($r, $id, $inv) {
            $t = DB::table('stock_transfers')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            Access::branch($r, $t->to_branch_id);
            abort_unless($t->status === 'shipped', 422, 'Transfer sudah diterima.');
            $u = $r->attributes->get('actor')->id;
            $inv->move($t->to_branch_id, $t->product_id, $t->quantity, $u, 'transfer_in', $t->number, null, $t->cost, true);
            DB::table('stock_transfers')->where('id', $id)->update(['status' => 'received', 'updated_at' => now()]);
            Audit::record($u, $t->to_branch_id, 'transfer.received', 'stock_transfers', $id, ['status' => 'shipped'], ['status' => 'received']);

            return ['id' => $id];
        });
    }
}
