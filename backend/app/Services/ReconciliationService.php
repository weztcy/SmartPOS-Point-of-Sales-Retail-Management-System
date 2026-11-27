<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReconciliationService
{
    public function check(array $branchIds): array
    {
        return DB::transaction(function () use ($branchIds) {
            $issues = [];
            $stocks = DB::table('branch_stocks')->whereIn('branch_id', $branchIds)->get();
            $movements = DB::table('stock_movements')->whereIn('branch_id', $branchIds)->orderBy('id')->get();
            $balances = [];
            foreach ($movements as $m) {
                $key = $m->branch_id.':'.$m->product_id;
                $before = $balances[$key] ?? 0;
                if ($m->before_qty != $before || $m->after_qty != $before + $m->quantity) {
                    $issues[] = ['type' => 'ledger_chain', 'reference' => $m->reference, 'branch_id' => $m->branch_id, 'product_id' => $m->product_id, 'expected' => $before + $m->quantity, 'actual' => $m->after_qty];
                }
                $balances[$key] = $before + $m->quantity;
            }
            foreach ($stocks as $s) {
                $expected = $balances[$s->branch_id.':'.$s->product_id] ?? 0;
                if ($s->quantity != $expected) {
                    $issues[] = ['type' => 'stock_balance', 'branch_id' => $s->branch_id, 'product_id' => $s->product_id, 'expected' => $expected, 'actual' => $s->quantity];
                }
            }
            $sales = DB::table('sales')->whereIn('branch_id', $branchIds)->get();
            $items = DB::table('sale_items')->whereIn('sale_id', $sales->pluck('id'))->get()->groupBy('sale_id');
            $payments = DB::table('payments')->whereIn('sale_id', $sales->pluck('id'))->get()->groupBy('sale_id');
            $saleMoves = $movements->where('type', 'sale')->groupBy('reference');
            foreach ($sales as $sale) {
                $lines = $items->get($sale->id, collect());
                if ($sale->total != $lines->sum('total') || $sale->net != $lines->sum('net') || $sale->tax != $lines->sum('tax') || $sale->total != $payments->get($sale->id, collect())->sum('amount')) {
                    $issues[] = ['type' => 'sale_payment_totals', 'reference' => $sale->number, 'branch_id' => $sale->branch_id];
                }
                foreach ($lines as $line) {
                    $actual = $saleMoves->get($sale->number, collect())->where('product_id', $line->product_id)->sum('quantity');
                    if ($actual != -$line->quantity) {
                        $issues[] = ['type' => 'sale_stock', 'reference' => $sale->number, 'product_id' => $line->product_id, 'expected' => -$line->quantity, 'actual' => $actual];
                    }
                }
            }
            $receipts = DB::table('purchase_receipts')->whereIn('branch_id', $branchIds)->get();
            $receiptItems = DB::table('purchase_receipt_items')->whereIn('purchase_receipt_id', $receipts->pluck('id'))->get()->groupBy('purchase_receipt_id');
            $purchaseMoves = $movements->where('type', 'purchase')->groupBy('reference');
            foreach ($receipts as $receipt) {
                foreach ($receiptItems->get($receipt->id, collect()) as $item) {
                    $expected = $receipt->status === 'posted' ? $item->quantity : 0;
                    $actual = $purchaseMoves->get($receipt->number, collect())->where('product_id', $item->product_id)->sum('quantity');
                    if ($actual != $expected) {
                        $issues[] = ['type' => 'receipt_stock', 'reference' => $receipt->number, 'product_id' => $item->product_id, 'expected' => $expected, 'actual' => $actual];
                    }
                }
            }
            $returns = DB::table('sale_returns')->whereIn('sale_id', $sales->pluck('id'))->get();
            $returnItems = DB::table('return_items as r')->join('sale_items as i', 'i.id', '=', 'r.sale_item_id')->whereIn('r.sale_return_id', $returns->pluck('id'))->select('r.*', 'i.product_id')->get()->groupBy('sale_return_id');
            $returnMoves = $movements->whereIn('type', ['return', 'void'])->groupBy('reference');
            foreach ($returns as $return) {
                foreach ($returnItems->get($return->id, collect()) as $item) {
                    $expected = $item->restock ? $item->quantity : 0;
                    $actual = $returnMoves->get($return->number, collect())->where('product_id', $item->product_id)->sum('quantity');
                    if ($actual != $expected) {
                        $issues[] = ['type' => 'return_stock', 'reference' => $return->number, 'product_id' => $item->product_id, 'expected' => $expected, 'actual' => $actual];
                    }
                }
            }

            return ['ok' => count($issues) === 0, 'checked_at' => now()->toIso8601String(), 'balances_checked' => $stocks->count(), 'movements_checked' => $movements->count(), 'sales_checked' => $sales->count(), 'receipts_checked' => $receipts->count(), 'returns_checked' => $returns->count(), 'issue_count' => count($issues), 'issues' => array_slice($issues, 0, 100)];
        });
    }
}
