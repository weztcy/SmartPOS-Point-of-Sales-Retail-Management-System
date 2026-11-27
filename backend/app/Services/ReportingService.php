<?php

namespace App\Services;

use App\Support\Access;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    public function generate(Request $r): array
    {
        $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'category_id' => 'nullable|integer', 'product_id' => 'nullable|integer', 'user_id' => 'nullable|integer']);
        $ids = Access::filterIds($r);
        $tz = $r->filled('branch_id') && $r->input('branch_id') !== 'all' ? Access::branch($r)->timezone : 'Asia/Jakarta';
        $from = Carbon::parse($r->input('from', now($tz)->startOfMonth()->toDateString()), $tz)->startOfDay();
        $to = Carbon::parse($r->input('to', now($tz)->toDateString()), $tz)->endOfDay();
        abort_if($from->diffInDays($to) > 366, 422, 'Pilih periode maksimal 366 hari.');
        $q = DB::table('sale_items as i')->join('sales as s', 's.id', '=', 'i.sale_id')->join('products as p', 'p.id', '=', 'i.product_id')->join('users as u', 'u.id', '=', 's.user_id')->join('branches as b', 'b.id', '=', 's.branch_id')->whereIn('s.branch_id', $ids)->whereBetween('s.created_at', [$from->copy()->utc(), $to->copy()->utc()]);
        foreach (['category_id' => 'p.category_id', 'product_id' => 'i.product_id', 'user_id' => 's.user_id'] as $key => $column) {
            if ($r->filled($key)) {
                $q->where($column, (int) $r->input($key));
            }
        }
        $lines = $q->select('i.*', 's.number', 's.status', 's.created_at', 's.user_id', 's.branch_id', 'u.name as cashier', 'b.name as branch', 'p.emoji')->get();
        $returns = DB::table('return_items')->whereIn('sale_item_id', $lines->pluck('id'))->get()->groupBy('sale_item_id');
        $totals = ['gross' => 0, 'discount' => 0, 'refund' => 0, 'net' => 0, 'tax' => 0, 'total' => 0, 'cost' => 0, 'profit' => 0, 'quantity' => 0, 'transactions' => 0, 'voids' => 0];
        $products = [];
        $branches = [];
        $cashiers = [];
        $daily = [];
        $seen = [];
        $voids = [];
        foreach ($lines as $line) {
            $rs = $returns->get($line->id, collect());
            $net = $line->net - $rs->sum('net');
            $tax = $line->tax - $rs->sum('tax');
            $cost = $line->cost * $line->quantity - $rs->sum('cost');
            $qty = $line->quantity - $line->returned_quantity;
            $totals['gross'] += $line->price * $line->quantity;
            $totals['discount'] += $line->discount;
            $totals['refund'] += $rs->sum('amount');
            $totals['net'] += $net;
            $totals['tax'] += $tax;
            $totals['cost'] += $cost;
            $totals['quantity'] += $qty;
            $seen[$line->sale_id] = true;
            if ($line->status === 'void') {
                $voids[$line->sale_id] = true;
            }
            $day = Carbon::parse($line->created_at, 'UTC')->setTimezone($tz)->toDateString();
            foreach ([['products', $line->product_id, $line->name], ['branches', $line->branch_id, $line->branch], ['cashiers', $line->user_id, $line->cashier], ['daily', $day, $day]] as [$group,$key,$label]) {
                $target = &${$group};
                if (! isset($target[$key])) {
                    $target[$key] = ['id' => $key, 'name' => $label, 'net' => 0, 'tax' => 0, 'quantity' => 0, 'cost' => 0, 'sales' => [], 'emoji' => $line->emoji];
                }$target[$key]['net'] += $net;
                $target[$key]['tax'] += $tax;
                $target[$key]['quantity'] += $qty;
                $target[$key]['cost'] += $cost;
                if ($line->status !== 'void') {
                    $target[$key]['sales'][$line->sale_id] = true;
                }unset($target);
            }
        }
        $totals['transactions'] = count($seen) - count($voids);
        $totals['voids'] = count($voids);
        $totals['total'] = $totals['net'] + $totals['tax'];
        $totals['profit'] = $totals['net'] - $totals['cost'];
        $totals['average'] = $totals['transactions'] ? (int) round($totals['net'] / $totals['transactions']) : 0;
        foreach (['products', 'branches', 'cashiers', 'daily'] as $group) {
            foreach (${$group} as &$row) {
                $row['transactions'] = count($row['sales']);
                $row['profit'] = $row['net'] - $row['cost'];
                unset($row['sales']);
            }unset($row);
        }
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $daily[$key] = $daily[$key] ?? ['id' => $key, 'name' => $day->format('d M'), 'net' => 0, 'tax' => 0, 'quantity' => 0, 'cost' => 0, 'profit' => 0, 'transactions' => 0];
        }ksort($daily);
        usort($products, fn ($a, $b) => $b['quantity'] <=> $a['quantity']);
        usort($branches, fn ($a, $b) => $b['net'] <=> $a['net']);
        usort($cashiers, fn ($a, $b) => $b['net'] <=> $a['net']);
        $low = DB::table('branch_stocks as s')->join('products as p', 'p.id', '=', 's.product_id')->join('branches as b', 'b.id', '=', 's.branch_id')->whereIn('s.branch_id', $ids)->where('p.active', true)->whereColumn('s.quantity', '<=', 'p.min_stock')->select('s.*', 'p.name', 'p.emoji', 'p.min_stock', 'b.name as branch')->orderBy('s.quantity')->get();
        $stockValue = (int) DB::table('branch_stocks')->whereIn('branch_id', $ids)->selectRaw('SUM(quantity*average_cost) as v')->value('v');
        $recent = DB::table('sales as s')->join('users as u', 'u.id', '=', 's.user_id')->leftJoin('customers as c', 'c.id', '=', 's.customer_id')->whereIn('s.id', array_keys($seen))->select('s.id', 's.number', 's.total', 's.status', 's.created_at', 'u.name as cashier', 'c.name as customer')->orderByDesc('s.created_at')->limit(6)->get();

        return ['totals' => $totals, 'daily' => array_values($daily), 'products' => array_values($products), 'branches' => array_values($branches), 'cashiers' => array_values($cashiers), 'low_stock' => $low, 'stock_value' => $stockValue, 'recent' => $recent, 'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'timezone' => $tz], 'definition' => 'Penjualan menurut tanggal transaksi asal; seluruh retur/void terkait mengoreksi periode asal. Neto dan laba tidak termasuk pajak. HPP rata-rata bergerak per cabang (asumsi demo).'];
    }
}
