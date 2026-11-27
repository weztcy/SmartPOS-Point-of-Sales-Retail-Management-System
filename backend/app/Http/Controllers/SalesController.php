<?php

namespace App\Http\Controllers;

use App\Services\Idempotency;
use App\Services\SalesService;
use App\Support\Access;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function index(Request $r)
    {
        Access::need($r, 'sales.read');
        $q = DB::table('sales')->join('users', 'users.id', '=', 'sales.user_id')->join('branches', 'branches.id', '=', 'sales.branch_id')->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')->whereIn('sales.branch_id', Access::filterIds($r))->select('sales.*', 'users.name as cashier', 'branches.name as branch', 'customers.name as customer');
        if ($r->filled('search')) {
            $q->where('sales.number', 'like', '%'.$r->input('search').'%');
        }if ($r->filled('status')) {
            $q->where('sales.status', $r->input('status'));
        }if ($r->filled('from')) {
            $q->where('sales.created_at', '>=', $this->date($r, 'from'));
        }if ($r->filled('to')) {
            $q->where('sales.created_at', '<=', $this->date($r, 'to', true));
        }if (! Access::can($r, 'cost.read')) {
            $q->select('sales.id', 'sales.number', 'sales.branch_id', 'sales.user_id', 'sales.status', 'sales.total', 'sales.created_at', 'users.name as cashier', 'branches.name as branch', 'customers.name as customer');
        }

        return $q->orderByDesc('sales.created_at')->orderByDesc('sales.id')->paginate(30);
    }

    private function date(Request $r, string $key, bool $end = false)
    {
        $r->validate([$key => 'date_format:Y-m-d']);
        $tz = $r->filled('branch_id') && $r->input('branch_id') !== 'all' ? Access::branch($r)->timezone : 'Asia/Jakarta';
        $c = Carbon::parse($r->input($key), $tz);

        return ($end ? $c->endOfDay() : $c->startOfDay())->utc();
    }

    public function show(Request $r, int $id)
    {
        Access::need($r, 'sales.read');
        $s = DB::table('sales')->find($id) ?? abort(404);
        Access::branch($r, $s->branch_id);
        $s->items = DB::table('sale_items')->where('sale_id', $id)->get();
        $s->payments = DB::table('payments')->where('sale_id', $id)->get();
        $s->returns = DB::table('sale_returns')->where('sale_id', $id)->get();
        $s->branch = DB::table('branches')->find($s->branch_id);
        $s->cashier = DB::table('users')->where('id', $s->user_id)->value('name');
        $s->customer = $s->customer_id ? DB::table('customers')->where('id', $s->customer_id)->value('name') : 'Pelanggan umum';
        $s->settings = DB::table('store_settings')->first();
        if (! Access::can($r, 'cost.read')) {
            unset($s->cost);
            foreach ($s->items as $line) {
                unset($line->cost);
            }
        }

return $s;
    }

    public function store(Request $r, Idempotency $idem, SalesService $sales)
    {
        Access::need($r, 'sales.write');
        $d = $r->validate(['branch_id' => 'required|integer', 'customer_id' => 'nullable|integer|exists:customers,id', 'discount' => 'sometimes|integer|min:0|max:1000000000', 'note' => 'nullable|string|max:1000', 'items' => 'required|array|min:1|max:100', 'items.*.product_id' => 'required|integer|distinct|exists:products,id', 'items.*.quantity' => 'required|integer|min:1|max:100000', 'items.*.discount' => 'sometimes|integer|min:0|max:1000000000', 'payments' => 'required|array|min:1|max:5', 'payments.*.method' => 'required|in:cash,qris,debit,transfer', 'payments.*.amount' => 'required|integer|min:0|max:1000000000000', 'payments.*.received' => 'sometimes|integer|min:0|max:1000000000000', 'payments.*.reference' => 'nullable|string|max:120']);

        return $idem->run($r, fn () => $sales->checkout($r, $d));
    }

    public function reverse(Request $r, int $id, Idempotency $idem, SalesService $sales)
    {
        Access::need($r, 'sales.reverse');
        $void = $r->is('api/sales/*/void');
        $rules = ['reason' => 'required|string|min:5|max:1000', 'method' => 'required|in:cash,qris,debit,transfer,store_credit'];
        if (! $void) {
            $rules += ['items' => 'required|array|min:1|max:100', 'items.*.sale_item_id' => 'required|integer|distinct', 'items.*.quantity' => 'required|integer|min:1|max:100000', 'items.*.condition' => 'required|in:resellable,damaged'];
        }$d = $r->validate($rules);

        return $idem->run($r, fn () => $sales->reverse($r, $id, $d, $void));
    }

    public function holds(Request $r)
    {
        Access::need($r, 'sales.write');

        return DB::table('held_carts')->where('user_id', $r->attributes->get('actor')->id)->whereIn('branch_id', Access::filterIds($r))->orderByDesc('id')->get()->map(function ($x) {
            $x->cart = json_decode($x->cart);

            return $x;
        });
    }

    public function hold(Request $r)
    {
        Access::need($r, 'sales.write');
        Access::branch($r, null, true);
        $d = $r->validate(['name' => 'required|string|max:100', 'cart' => 'required|array', 'cart.items' => 'required|array|min:1|max:100', 'cart.items.*.product_id' => 'required|integer|exists:products,id', 'cart.items.*.quantity' => 'required|integer|min:1|max:100000', 'cart.discount' => 'sometimes|integer|min:0', 'cart.customer_id' => 'nullable|integer', 'cart.note' => 'nullable|string|max:1000']);

        return ['id' => DB::table('held_carts')->insertGetId(['branch_id' => (int) $r->input('branch_id'), 'user_id' => $r->attributes->get('actor')->id, 'name' => $d['name'], 'cart' => json_encode($d['cart']), 'created_at' => now()])];
    }

    public function deleteHold(Request $r, int $id)
    {
        Access::need($r, 'sales.write');
        $h = DB::table('held_carts')->where('id', $id)->where('user_id',$r->attributes->get('actor')->id)->first() ?? abort(404);
        Access::branch($r,$h->branch_id);
        DB::table('held_carts')->where('id',$id)->delete();

        return ['message' => 'Keranjang dipulihkan.'];
    }
}
