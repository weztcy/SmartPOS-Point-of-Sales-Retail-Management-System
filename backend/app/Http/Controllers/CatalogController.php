<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    private const TABLES = ['products', 'categories', 'suppliers', 'customers', 'users', 'branches'];

    private function permit(Request $r, string $table, bool $write = false): void
    {
        abort_unless(in_array($table, self::TABLES), 404);
        $p = match ($table) {
            'products','categories' => $write ? 'catalog.write' : 'catalog.read','users' => 'users.write','branches' => $write ? 'branches.write' : 'catalog.read','suppliers' => $write ? 'people.write' : 'inventory.read','customers' => $write ? (Access::can($r, 'people.write') ? 'people.write' : 'customers.write') : 'sales.read'
        };
        Access::need($r, $p);
    }

    public function index(Request $r, string $table)
    {
        $this->permit($r, $table);
        $q = DB::table($table);
        if ($table === 'branches') {
            $q->whereIn('id', Access::ids($r));
        }if ($table === 'users') {
            $q->whereIn('id', DB::table('user_branches')->whereIn('branch_id', Access::ids($r))->select('user_id'));
        }
        if ($r->filled('search')) {
            $search = $r->string('search')->toString();
            $q->where(function ($q) use ($table, $search) {
                $q->where('name', 'like', '%'.$search.'%');
                if ($table === 'products') {
                    $q->orWhere('sku', 'like', '%'.$search.'%')->orWhereIn('id', DB::table('product_barcodes')->where('barcode', $search)->select('product_id'));
                }
            });
        }
        if ($r->filled('active')) {
            $q->where('active', filter_var($r->input('active'), FILTER_VALIDATE_BOOLEAN));
        }
        if ($table === 'products' && $r->filled('category_id')) {
            $q->where('category_id', (int) $r->input('category_id'));
        }
        $page = $q->orderBy('id')->paginate(min(200, max(1, (int) $r->input('per_page', 100))));
        $page->getCollection()->transform(function ($row) use ($r, $table) {
            if ($table === 'users') {
                return Access::user($row);
            }
            if ($table === 'products') {
                if (! Access::can($r, 'cost.read')) {
                    unset($row->cost);
                }
                $row->barcodes = DB::table('product_barcodes')->where('product_id', $row->id)->pluck('barcode');
                $row->category = DB::table('categories')->where('id', $row->category_id)->value('name');
                $ids = Access::filterIds($r);
                $row->stock = (int) DB::table('branch_stocks')->where('product_id', $row->id)->whereIn('branch_id', $ids)->sum('quantity');
            }

            return $row;
        });

        return $page;
    }

    public function save(Request $r, string $table, ?int $id = null)
    {
        $this->permit($r, $table, true);
        $before = $id ? DB::table($table)->find($id) : null;
        if ($before && $table === 'users') {
            $before->branch_ids = DB::table('user_branches')->where('user_id', $id)->pluck('branch_id')->all();
        }
        if ($before && $table === 'products') {
            $before->barcodes = DB::table('product_barcodes')->where('product_id', $id)->pluck('barcode')->all();
        }
        abort_if($id && ! $before, 404);
        $rules = match ($table) {
            'products' => ['name' => 'required|string|max:180', 'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($id)], 'category_id' => 'required|exists:categories,id', 'unit' => 'required|string|max:30', 'price' => 'required|integer|min:0|max:1000000000', 'cost' => 'required|integer|min:0|max:1000000000', 'min_stock' => 'required|integer|min:0|max:1000000', 'active' => 'required|boolean', 'emoji' => 'nullable|string|max:20', 'description' => 'nullable|string|max:3000', 'image_url' => 'nullable|url|max:1000', 'variant' => 'nullable|string|max:100', 'barcodes' => 'present|array|max:10', 'barcodes.*' => ['required', 'string', 'max:100', 'distinct', Rule::unique('product_barcodes', 'barcode')->where(fn ($q) => $q->where('product_id', '!=', $id ?? 0))]],
            'categories' => ['name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($id)], 'active' => 'required|boolean', 'icon' => 'sometimes|string|max:30'],
            'branches' => ['name' => 'required|string|max:120', 'code' => ['required', 'alpha_dash', 'max:15', Rule::unique('branches')->ignore($id)], 'address' => 'required|string|max:500', 'phone' => 'nullable|string|max:30', 'timezone' => 'required|timezone', 'tax_rate' => 'required|integer|min:0|max:10000', 'negative_stock' => 'required|boolean', 'active' => 'required|boolean'],
            'users' => ['name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:180', Rule::unique('users')->ignore($id)], 'password' => ($id ? 'nullable' : 'required').'|string|min:10|max:200', 'role' => ['required', Rule::in(Access::ROLES)], 'active' => 'required|boolean', 'branch_ids' => 'required|array|min:1', 'branch_ids.*' => 'integer|exists:branches,id|distinct'],
            default => ['name' => 'required|string|max:180', 'email' => 'nullable|email|max:180', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:500', 'active' => 'required|boolean']
        };
        $d = $r->validate($rules);
        $u = $r->attributes->get('actor');
        if ($table === 'branches' && $id) {
            Access::branch($r, $id);
        }
        if ($table === 'users') {
            if ($id) {
                abort_if(array_diff(DB::table('user_branches')->where('user_id', $id)->pluck('branch_id')->all(), Access::ids($r)), 403, 'Akun berada di luar cakupan cabang Anda.');
            }
            abort_if($id === $u->id, 403, 'Gunakan profil untuk mengganti kata sandi; akses akun sendiri tidak dapat diubah.');
            abort_unless($u->role === 'owner' || (! in_array($d['role'], ['owner', 'admin']) && (! $before || ! in_array($before->role, ['owner', 'admin']))), 403, 'Hanya owner dapat mengelola owner/admin.');
            abort_if(array_diff($d['branch_ids'], Access::ids($r)), 403, 'Penugasan melebihi cakupan cabang Anda.');
        }

        return DB::transaction(function () use ($table, $id, $before, $d, $u) {
            $barcodes = $d['barcodes'] ?? [];
            $branches = $d['branch_ids'] ?? [];
            unset($d['barcodes'],$d['branch_ids']);
            if ($table === 'users') {
                if (! empty($d['password'])) {
                    $d['password'] = Hash::make($d['password']);
                } else {
                    unset($d['password']);
                }$d['email'] = strtolower($d['email']);
            }
            $d['updated_at'] = now();
            if (! $id) {
                $d['created_at'] = now();
                $id = DB::table($table)->insertGetId($d);
            } else {
                DB::table($table)->where('id', $id)->update($d);
            }
            if ($table === 'products') {
                DB::table('product_barcodes')->where('product_id', $id)->delete();
                foreach ($barcodes as $barcode) {
                    DB::table('product_barcodes')->insert(['product_id' => $id, 'barcode' => $barcode]);
                }
                foreach (DB::table('branches')->pluck('id') as $b) {
                    DB::table('branch_stocks')->insertOrIgnore(['branch_id' => $b, 'product_id' => $id, 'quantity' => 0, 'average_cost' => $d['cost']]);
                }
            }
            if ($table === 'branches' && ! $before) {
                DB::table('user_branches')->insert(['user_id' => $u->id, 'branch_id' => $id]);
                foreach (DB::table('products')->get() as $p) {
                    DB::table('branch_stocks')->insert(['branch_id' => $id, 'product_id' => $p->id, 'quantity' => 0, 'average_cost' => $p->cost]);
                }
            }
            if ($table === 'users') {
                DB::table('user_branches')->where('user_id', $id)->delete();
                foreach ($branches as $b) {
                    DB::table('user_branches')->insert(['user_id' => $id, 'branch_id' => $b]);
                }DB::table('api_tokens')->where('user_id', $id)->delete();
            }
            $after = (array) DB::table($table)->find($id);
            if ($table === 'users') {
                $after['branch_ids'] = $branches;
            }
            if ($table === 'products') {
                $after['barcodes'] = $barcodes;
            }
            $before = $before ? (array) $before : null;
            unset($after['password'],$after['remember_token']);
            if ($before) {
                unset($before['password'],$before['remember_token']);
            }
            Audit::record($u->id, $table === 'branches' ? $id : null, $before ? 'updated' : 'created', $table, $id, $before, $after);

            return ['id' => $id, 'message' => 'Data berhasil disimpan.'];
        });
    }

    public function settings(Request $r)
    {
        return DB::table('store_settings')->first();
    }

    public function updateSettings(Request $r)
    {
        Access::need($r, 'settings.write');
        $d = $r->validate(['name' => 'required|string|max:120', 'receipt_footer' => 'required|string|max:500', 'return_days' => 'required|integer|min:0|max:365', 'cashier_discount_limit' => 'required|integer|min:0|max:100']);

        return DB::transaction(function () use ($r, $d) {
            $b = DB::table('store_settings')->first();
            DB::table('store_settings')->where('id', $b->id)->update($d);
            Audit::record($r->attributes->get('actor')->id, null, 'updated', 'settings', $b->id, $b, $d);

            return $d;
        });
    }

    public function customerHistory(Request $r, int $id)
    {
        Access::need($r, 'sales.read');

        return DB::table('sales')->where('customer_id', $id)->whereIn('branch_id', Access::ids($r))->orderByDesc('id')->paginate(30);
    }
}
