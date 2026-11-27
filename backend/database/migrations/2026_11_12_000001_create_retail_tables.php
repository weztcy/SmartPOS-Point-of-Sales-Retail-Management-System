<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->text('address');
            $t->string('phone')->default('');
            $t->string('timezone')->default('Asia/Jakarta');
            $t->unsignedInteger('tax_rate')->default(1100);
            $t->boolean('active')->default(true);
            $t->boolean('negative_stock')->default(false);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('cashier');
            $t->boolean('active')->default(true);
        });
        Schema::create('user_branches', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->primary(['user_id', 'branch_id']);
        });
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('created_at');
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('icon')->default('package');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('sku')->unique();
            $t->string('name');
            $t->string('unit')->default('pcs');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('cost');
            $t->unsignedInteger('min_stock')->default(10);
            $t->boolean('active')->default(true);
            $t->string('emoji')->default('📦');
            $t->text('description')->nullable();
            $t->string('image_url')->nullable();
            $t->string('variant')->nullable();
            $t->timestamps();
            $t->index(['category_id', 'active']);
        });
        Schema::create('product_barcodes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('barcode')->unique();
        });
        Schema::create('branch_stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->bigInteger('quantity')->default(0);
            $t->unsignedBigInteger('average_cost')->default(0);
            $t->unique(['branch_id', 'product_id']);
        });
        foreach (['suppliers', 'customers'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('email')->nullable();
                $t->string('phone')->nullable();
                $t->text('address')->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });
        }
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('customer_id')->nullable()->constrained();
            $t->string('status')->default('paid');
            foreach (['subtotal', 'discount', 'net', 'tax', 'total', 'cost', 'received', 'change_amount'] as $f) {
                $t->unsignedBigInteger($f);
            }$t->unsignedInteger('tax_rate');
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['branch_id', 'created_at']);
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->string('name');
            $t->string('sku');
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('returned_quantity')->default(0);
            foreach (['price', 'cost', 'discount', 'net', 'tax', 'total'] as $f) {
                $t->unsignedBigInteger($f);
            }
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained();
            $t->string('method');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('received');
            $t->string('reference')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('sale_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('number')->unique();
            $t->string('type')->default('return');
            $t->text('reason');
            $t->string('method');
            $t->unsignedBigInteger('amount');
            $t->timestamp('created_at');
        });
        Schema::create('return_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_return_id')->constrained('sale_returns');
            $t->foreignId('sale_item_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->boolean('restock');
            $t->string('condition');
            foreach (['net', 'tax', 'cost', 'amount'] as $f) {
                $t->unsignedBigInteger($f);
            }
        });
        Schema::create('purchase_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('total');
            $t->text('note')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_receipt_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_receipt_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('cost');
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('type');
            $t->bigInteger('quantity');
            $t->bigInteger('before_qty');
            $t->bigInteger('after_qty');
            $t->string('reference');
            $t->text('reason')->nullable();
            $t->timestamp('created_at');
            $t->index(['branch_id', 'product_id', 'created_at']);
        });
        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('from_branch_id')->constrained('branches');
            $t->foreignId('to_branch_id')->constrained('branches');
            $t->foreignId('product_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('cost');
            $t->string('status')->default('shipped');
            $t->timestamps();
        });
        Schema::create('held_carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('name');
            $t->json('cart');
            $t->timestamp('created_at');
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->string('action');
            $t->string('entity');
            $t->string('entity_id');
            $t->json('before_data')->nullable();
            $t->json('after_data')->nullable();
            $t->text('reason')->nullable();
            $t->timestamp('created_at');
            $t->index(['branch_id', 'created_at']);
        });
        Schema::create('idempotency_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('request_key', 120);
            $t->string('request_hash', 64);
            $t->json('response')->nullable();
            $t->timestamp('created_at');
            $t->unique(['user_id', 'request_key']);
        });
        Schema::create('store_settings', function (Blueprint $t) {
            $t->id();
            $t->string('name')->default('Nusantara Mart');
            $t->string('receipt_footer')->default('Terima kasih sudah berbelanja. Sampai jumpa kembali!');
            $t->unsignedInteger('return_days')->default(30);
            $t->unsignedInteger('cashier_discount_limit')->default(10);
            $t->string('currency')->default('IDR');
        });
    }

    public function down(): void
    {
        foreach (['store_settings', 'idempotency_records', 'audit_logs', 'held_carts', 'stock_transfers', 'stock_movements', 'purchase_receipt_items', 'purchase_receipts', 'return_items', 'sale_returns', 'payments', 'sale_items', 'sales', 'customers', 'suppliers', 'branch_stocks', 'product_barcodes', 'products', 'categories', 'api_tokens', 'user_branches', 'branches'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'active']));
    }
};
