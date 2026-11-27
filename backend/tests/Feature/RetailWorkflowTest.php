<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RetailWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1, 2] as $b) {
            DB::table('branches')->insert(['id' => $b, 'code' => 'B'.$b, 'name' => 'Cabang '.$b, 'address' => 'Alamat', 'timezone' => 'Asia/Jakarta', 'tax_rate' => 1100, 'active' => true, 'negative_stock' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ([['Owner', 'owner'], ['Kasir', 'cashier'], ['Staf', 'inventory'], ['Viewer', 'auditor'], ['Admin', 'admin']] as $idx => [$name,$role]) {
            $id = $idx + 1;
            DB::table('users')->insert(['id' => $id, 'name' => $name, 'email' => $role.'@test.local', 'password' => Hash::make('SmartPOS123!'), 'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($role === 'cashier' ? [1] : [1, 2] as $b) {
                DB::table('user_branches')->insert(['user_id' => $id, 'branch_id' => $b]);
            }DB::table('api_tokens')->insert(['user_id' => $id, 'token_hash' => hash('sha256', 'token-'.$id), 'expires_at' => now()->addHour(), 'created_at' => now()]);
        }
        DB::table('categories')->insert(['id' => 1, 'name' => 'Minuman', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([1, 2] as $p) {
            DB::table('products')->insert(['id' => $p, 'category_id' => 1, 'sku' => 'P'.$p, 'name' => 'Produk '.$p, 'unit' => 'pcs', 'price' => 10000, 'cost' => 6000, 'active' => true, 'min_stock' => 2, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('product_barcodes')->insert(['product_id' => $p, 'barcode' => '899000'.$p]);
            foreach ([1, 2] as $b) {
                DB::table('branch_stocks')->insert(['branch_id' => $b, 'product_id' => $p, 'quantity' => 10, 'average_cost' => 6000]);
            }
        }
        DB::table('suppliers')->insert(['id' => 1, 'name' => 'Pemasok', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('store_settings')->insert(['name' => 'Test Mart', 'receipt_footer' => 'Terima kasih', 'return_days' => 30, 'cashier_discount_limit' => 10, 'currency' => 'IDR']);
    }

    private function auth(int $id = 1, string $key = 'test-key-0001'): array
    {
        return ['Authorization' => 'Bearer token-'.$id, 'Idempotency-Key' => $key];
    }

    private function sale(int $quantity = 2, array $extra = []): array
    {
        return array_replace(['branch_id' => 1, 'discount' => 0, 'items' => [['product_id' => 1, 'quantity' => $quantity]], 'payments' => [['method' => 'cash', 'amount' => 11100 * $quantity, 'received' => 50000]]], $extra);
    }

    private function checkout(int $qty = 2): int
    {
        return $this->postJson('/api/sales', $this->sale($qty), $this->auth())->assertOk()->json('id');
    }

    private function qty(int $product = 1, int $branch = 1): int
    {
        return (int) DB::table('branch_stocks')->where('product_id', $product)->where('branch_id', $branch)->value('quantity');
    }

    public function test_password_reset_requires_verified_token_and_revokes_sessions(): void
    {
        $u = User::find(2);
        $token = Password::createToken($u);
        $d = ['email' => $u->email, 'token' => 'invalid', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'];
        $this->postJson('/api/auth/reset-password', $d)->assertUnprocessable();
        $d['token'] = $token;
        $this->postJson('/api/auth/reset-password', $d)->assertOk();
        $this->getJson('/api/auth/me', $this->auth(2))->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $u->email, 'password' => 'NewPassword123!'])->assertOk();
        $this->postJson('/api/auth/reset-password', $d)->assertUnprocessable();
    }

    public function test_unknown_recovery_email_does_not_expose_account_existence(): void
    {
        $this->postJson('/api/auth/forgot-password', ['email' => 'unknown@test.local'])->assertOk()->assertJsonPath('message', 'Jika akun aktif ditemukan, tautan reset akan dikirim ke email tersebut.');
    }

    public function test_cash_sale_updates_stock_and_generates_receipt(): void
    {
        $id = $this->checkout();
        $this->assertSame(8, $this->qty());
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('stock_movements', ['type' => 'sale', 'quantity' => -2]);
        $this->getJson('/api/sales/'.$id, $this->auth())->assertOk()->assertJsonPath('total', 22200)->assertJsonPath('change_amount', 27800)->assertJsonPath('branch.name', 'Cabang 1')->assertJsonCount(1, 'payments');
    }

    public function test_login_failure_success_logout_and_inactive_account(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'cashier@test.local', 'password' => 'wrong'])->assertUnprocessable();
        $r = $this->postJson('/api/auth/login', ['email' => 'cashier@test.local', 'password' => 'SmartPOS123!'])->assertOk();
        $h = ['Authorization' => 'Bearer '.$r->json('token')];
        $this->getJson('/api/auth/me', $h)->assertOk();
        $this->postJson('/api/auth/logout', [], $h)->assertOk();
        $this->getJson('/api/auth/me', $h)->assertUnauthorized();
        DB::table('users')->where('id', 2)->update(['active' => false]);
        $this->postJson('/api/auth/login', ['email' => 'cashier@test.local', 'password' => 'SmartPOS123!'])->assertUnprocessable();
    }

    public function test_barcode_search_and_cost_visibility(): void
    {
        $this->getJson('/api/products?branch_id=1&search=8990001', $this->auth(2))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', 'P1')->assertJsonMissingPath('data.0.cost');
    }

    public function test_insufficient_stock_rolls_back_all_records(): void
    {
        $this->postJson('/api/sales', $this->sale(11, ['payments' => [['method' => 'cash', 'amount' => 122100, 'received' => 150000]]]), $this->auth())->assertUnprocessable();
        $this->assertSame(10, $this->qty());
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('idempotency_records', 0);
    }

    public function test_duplicate_checkout_changes_stock_exactly_once_and_key_conflicts(): void
    {
        $a = $this->postJson('/api/sales', $this->sale(), $this->auth())->assertOk()->json();
        $b = $this->postJson('/api/sales', $this->sale(), $this->auth())->assertOk()->json();
        $this->assertEquals($a, $b);
        $this->assertSame(8, $this->qty());
        $this->assertDatabaseCount('stock_movements', 1);
        $this->postJson('/api/sales', $this->sale(1), $this->auth())->assertConflict();
    }

    public function test_item_and_order_discount_tax_and_split_payment(): void
    {
        $d = $this->sale(2, ['discount' => 1000, 'items' => [['product_id' => 1, 'quantity' => 2, 'discount' => 2000]], 'payments' => [['method' => 'cash', 'amount' => 8870, 'received' => 10000], ['method' => 'qris', 'amount' => 10000, 'reference' => 'QR-123']]]);
        $r = $this->postJson('/api/sales', $d, $this->auth())->assertOk();
        $this->getJson('/api/sales/'.$r->json('id'), $this->auth())->assertJsonPath('net', 17000)->assertJsonPath('tax', 1870)->assertJsonPath('total', 18870)->assertJsonPath('discount', 3000)->assertJsonCount(2, 'payments');
    }

    public function test_invalid_payment_and_cashier_discount_are_rejected(): void
    {
        $this->postJson('/api/sales', $this->sale(2, ['payments' => [['method' => 'cash', 'amount' => 22200, 'received' => 1]]]), $this->auth())->assertUnprocessable();
        $this->postJson('/api/sales', $this->sale(2, ['discount' => 3000, 'payments' => [['method' => 'cash', 'amount' => 18870, 'received' => 20000]]]), $this->auth(2))->assertForbidden();
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_partial_return_cumulative_limit_and_damaged_stock(): void
    {
        $id = $this->checkout();
        $line = DB::table('sale_items')->first();
        $d = ['reason' => 'Kemasan rusak', 'method' => 'cash', 'items' => [['sale_item_id' => $line->id, 'quantity' => 1, 'condition' => 'damaged']]];
        $this->postJson("/api/sales/$id/returns", $d, $this->auth(1, 'return-0001'))->assertOk()->assertJsonPath('amount', 11100);
        $this->assertSame(8, $this->qty());
        $d['items'][0]['quantity'] = 2;
        $this->postJson("/api/sales/$id/returns", $d, $this->auth(1, 'return-0002'))->assertUnprocessable();
        $d['items'][0] = ['sale_item_id' => $line->id, 'quantity' => 1, 'condition' => 'resellable'];
        $this->postJson("/api/sales/$id/returns", $d, $this->auth(1, 'return-0003'))->assertOk();
        $this->assertSame(9, $this->qty());
        $this->assertDatabaseHas('sales', ['id' => $id, 'status' => 'returned']);
    }

    public function test_void_permissions_refund_and_no_source_deletion(): void
    {
        $id = $this->checkout();
        $d = ['reason' => 'Salah transaksi', 'method' => 'cash'];
        $this->postJson("/api/sales/$id/void", $d, $this->auth(2))->assertForbidden();
        $this->postJson("/api/sales/$id/void", $d, $this->auth(1, 'void-00001'))->assertOk()->assertJsonPath('amount', 22200);
        $this->assertSame(10, $this->qty());
        $this->assertDatabaseHas('sales', ['id' => $id, 'status' => 'void']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.void']);
        $this->postJson("/api/sales/$id/void", $d, $this->auth(1, 'void-00002'))->assertUnprocessable();
    }

    public function test_draft_receipt_posting_and_idempotency(): void
    {
        $d = ['branch_id' => 1, 'supplier_id' => 1, 'status' => 'draft', 'items' => [['product_id' => 1, 'quantity' => 10, 'cost' => 8000]]];
        $a = $this->postJson('/api/purchase-receipts', $d, $this->auth(3))->assertOk()->json('id');
        $this->postJson('/api/purchase-receipts', $d, $this->auth(3))->assertOk();
        $this->assertDatabaseCount('purchase_receipts', 1);
        $this->assertSame(10, $this->qty());
        $this->postJson("/api/purchase-receipts/$a/post", [], $this->auth(3, 'post-00001'))->assertOk();
        $this->postJson("/api/purchase-receipts/$a/post", [], $this->auth(3, 'post-00001'))->assertOk();
        $this->assertSame(20, $this->qty());
        $this->assertDatabaseHas('branch_stocks', ['product_id' => 1, 'branch_id' => 1, 'average_cost' => 7000]);
        $this->getJson('/api/purchase-receipts/'.$a, $this->auth(3))->assertOk()->assertJsonCount(1, 'items');
    }

    public function test_branch_isolation_for_queries_and_direct_ids(): void
    {
        $id = $this->postJson('/api/sales', $this->sale(1, ['branch_id' => 2]), $this->auth())->assertOk()->json('id');
        $this->getJson('/api/sales/'.$id, $this->auth(2))->assertForbidden();
        $this->getJson('/api/products?branch_id=2', $this->auth(2))->assertForbidden();
        $this->getJson('/api/sales?branch_id=all', $this->auth(2))->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/sales', $this->sale(1, ['branch_id' => 2]), $this->auth(2))->assertForbidden();
    }

    public function test_reports_reconcile_sales_returns_and_exclude_tax(): void
    {
        $id = $this->checkout();
        $line = DB::table('sale_items')->first();
        $this->postJson("/api/sales/$id/returns", ['reason' => 'Barang layak jual', 'method' => 'cash', 'items' => [['sale_item_id' => $line->id, 'quantity' => 1, 'condition' => 'resellable']]], $this->auth(1, 'return-0001'))->assertOk();
        $report = $this->getJson('/api/reports/sales?branch_id=1', $this->auth())->assertOk();
        $report->assertJsonPath('totals.net', 10000)->assertJsonPath('totals.tax', 1100)->assertJsonPath('totals.profit', 4000)->assertJsonPath('totals.total', 11100);
        $this->getJson('/api/reports/sales/export?branch_id=1', $this->auth())->assertOk()->assertDownload();
    }

    public function test_stocktake_optimistic_lock_and_audit(): void
    {
        $d = ['branch_id' => 1, 'product_id' => 1, 'quantity' => 7, 'expected_quantity' => 10, 'reason' => 'Selisih pemeriksaan', 'type' => 'stocktake'];
        $this->postJson('/api/inventory/adjustments', $d, $this->auth(3))->assertOk();
        $this->assertSame(7, $this->qty());
        $this->postJson('/api/inventory/adjustments', $d, $this->auth(3, 'adjust-0002'))->assertConflict();
        $this->assertDatabaseHas('audit_logs', ['action' => 'stock.stocktake']);
        $this->deleteJson('/api/audit-logs/1', [], $this->auth())->assertStatus(404);
    }

    public function test_transfer_requires_separate_receipt_once(): void
    {
        $d = ['branch_id' => 1, 'to_branch_id' => 2, 'product_id' => 1, 'quantity' => 3];
        $id = $this->postJson('/api/inventory/transfers', $d, $this->auth(3))->assertOk()->json('id');
        $this->assertSame(7, $this->qty());
        $this->assertSame(10, $this->qty(1, 2));
        $this->postJson("/api/inventory/transfers/$id/receive", [], $this->auth(3, 'receive-0001'))->assertOk();
        $this->assertSame(13, $this->qty(1, 2));
        $this->postJson("/api/inventory/transfers/$id/receive", [], $this->auth(3, 'receive-0002'))->assertUnprocessable();
    }

    public function test_self_escalation_admin_owner_escalation_and_auditor_write_denied(): void
    {
        $user = ['name' => 'Kasir', 'email' => 'cashier@test.local', 'role' => 'owner', 'active' => true, 'branch_ids' => [1]];
        $this->putJson('/api/users/2', $user, $this->auth(2))->assertForbidden();
        $this->putJson('/api/users/1', ['name' => 'Owner', 'email' => 'owner@test.local', 'role' => 'owner', 'active' => true, 'branch_ids' => [1, 2]], $this->auth())->assertForbidden();
        $this->postJson('/api/users', ['name' => 'Fake owner', 'email' => 'fake@test.local', 'role' => 'owner', 'active' => true, 'branch_ids' => [1], 'password' => 'SmartPOS123!'], $this->auth(5))->assertForbidden();
        $this->postJson('/api/sales', $this->sale(), $this->auth(4))->assertForbidden();
    }

    public function test_master_data_validation_price_snapshot_and_audit(): void
    {
        $id = $this->checkout();
        $product = ['name' => 'Harga baru', 'sku' => 'P1', 'category_id' => 1, 'unit' => 'pcs', 'price' => 25000, 'cost' => 9000, 'min_stock' => 2, 'barcodes' => ['8990001'], 'active' => true];
        $this->putJson('/api/products/1', $product, $this->auth())->assertOk();
        $this->getJson('/api/sales/'.$id, $this->auth())->assertJsonPath('items.0.price', 10000)->assertJsonPath('items.0.name', 'Produk 1');
        $this->postJson('/api/products', $product, $this->auth())->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['entity' => 'products', 'action' => 'updated']);
    }

    public function test_inactive_product_and_non_cash_reference_validation(): void
    {
        DB::table('products')->where('id', 1)->update(['active' => false]);
        $this->postJson('/api/sales', $this->sale(), $this->auth())->assertUnprocessable();
        DB::table('products')->where('id', 1)->update(['active' => true]);
        $this->postJson('/api/sales', $this->sale(1, ['payments' => [['method' => 'qris', 'amount' => 11100, 'received' => 11100]]]), $this->auth())->assertUnprocessable();
    }

    public function test_mass_assignment_cannot_redirect_payment_or_receipt(): void
    {
        $id = $this->checkout();
        $body = $this->sale(1, ['payments' => [['method' => 'cash', 'amount' => 11100, 'received' => 11100, 'sale_id' => $id]]]);
        $id2 = $this->postJson('/api/sales', $body, $this->auth(1, 'test-key-0002'))->assertOk()->json('id');
        $this->assertDatabaseHas('payments', ['sale_id' => $id2, 'amount' => 11100]);
        $d = ['branch_id' => 1, 'supplier_id' => 1, 'status' => 'posted', 'items' => [['product_id' => 1, 'quantity' => 1, 'cost' => 7000, 'purchase_receipt_id' => 9999]]];
        $rid = $this->postJson('/api/purchase-receipts', $d, $this->auth(3))->assertOk()->json('id');
        $this->assertDatabaseHas('purchase_receipt_items', ['purchase_receipt_id' => $rid]);
    }

    public function test_reconciliation_detects_ledger_and_payment_corruption(): void
    {
        foreach (DB::table('branch_stocks')->get() as $s) {
            DB::table('stock_movements')->insert(['branch_id' => $s->branch_id, 'product_id' => $s->product_id, 'user_id' => 1, 'type' => 'opening', 'quantity' => 10, 'before_qty' => 0, 'after_qty' => 10, 'reference' => 'OPENING', 'created_at' => now()]);
        }
        $id = $this->checkout();
        $this->getJson('/api/inventory/reconciliation?branch_id=1', $this->auth())->assertOk()->assertJsonPath('ok', true)->assertJsonPath('sales_checked', 1);
        DB::table('branch_stocks')->where('branch_id', 1)->where('product_id', 1)->update(['quantity' => 99]);
        DB::table('payments')->where('sale_id', $id)->update(['amount' => 1]);
        $this->getJson('/api/inventory/reconciliation?branch_id=1', $this->auth())->assertOk()->assertJsonPath('ok', false)->assertJsonPath('issue_count', 2);
        $this->getJson('/api/inventory/reconciliation?branch_id=2', $this->auth(2))->assertForbidden();
    }

    public function test_user_scope_changes_are_audited_and_revoke_existing_sessions(): void
    {
        $this->putJson('/api/users/2', ['name' => 'Kasir', 'email' => 'cashier@test.local', 'role' => 'inventory', 'active' => true, 'branch_ids' => [2]], $this->auth())->assertOk();
        $log = DB::table('audit_logs')->where('entity', 'users')->where('entity_id', '2')->first();
        $this->assertSame([1], json_decode($log->before_data, true)['branch_ids']);
        $this->assertSame([2], json_decode($log->after_data, true)['branch_ids']);
        $this->getJson('/api/auth/me', $this->auth(2))->assertUnauthorized();
    }

    public function test_inactive_branch_can_be_reactivated_but_not_sold_from(): void
    {
        DB::table('branches')->where('id', 1)->update(['active' => false]);
        $this->postJson('/api/sales', $this->sale(), $this->auth())->assertUnprocessable();
        $this->putJson('/api/branches/1', ['name' => 'Cabang 1', 'code' => 'B1', 'address' => 'Alamat', 'timezone' => 'Asia/Jakarta', 'tax_rate' => 1100, 'negative_stock' => false, 'active' => true], $this->auth())->assertOk();
        $this->checkout();
        $this->assertSame(8, $this->qty());
    }

    public function test_hold_resume_is_user_scoped_and_does_not_reserve_stock(): void
    {
        $this->postJson('/api/held-carts', ['branch_id' => 1, 'name' => 'Pesanan 1', 'cart' => ['items' => [['product_id' => 1, 'quantity' => 3]], 'discount' => 0]], $this->auth(2))->assertOk();
        $this->assertSame(10, $this->qty());
        $this->getJson('/api/held-carts?branch_id=1', $this->auth(2))->assertJsonCount(1);
        $this->getJson('/api/held-carts?branch_id=1',$this->auth())->assertJsonCount(0);
    }
}
