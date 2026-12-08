<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toàn bộ bảng nghiệp vụ WDRMS (SRS mục 7).
 * Tiền tệ lưu bằng số nguyên VND (bigInteger) – không dùng số thực (SRS 7.3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20)->unique();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->date('birthday')->nullable();
            $t->string('gender', 10)->nullable();
            $t->text('note')->nullable();
            $t->string('status', 20)->default('active');
            $t->string('restricted_reason')->nullable();
            $t->foreignId('restricted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('restricted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('description')->nullable();
            $t->string('icon')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('sku', 50)->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->text('description')->nullable();
            $t->string('brand')->nullable();
            $t->string('size', 30)->nullable();
            $t->string('color', 50)->nullable();
            $t->string('material', 100)->nullable();
            $t->unsignedBigInteger('rental_price');       // giá thuê / ngày
            $t->unsignedBigInteger('deposit_amount')->default(0);
            $t->unsignedBigInteger('asset_value')->default(0);
            $t->unsignedBigInteger('late_fee_per_day')->default(0);
            $t->string('image')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->string('code', 40)->unique();
            $t->string('status', 20)->default('available');
            $t->string('condition_note')->nullable();
            $t->date('acquired_at')->nullable();
            $t->timestamps();
        });

        Schema::create('inventory_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->date('received_at');
            $t->string('supplier')->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_value')->default(0);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('item_status_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->string('reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->string('type', 10); // percent | fixed
            $t->unsignedBigInteger('value');
            $t->unsignedBigInteger('max_discount')->nullable();
            $t->unsignedBigInteger('min_order')->default(0);
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->date('starts_at')->nullable();
            $t->date('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('price_rules', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->integer('adjust_percent'); // +20 = tăng 20%, -10 = giảm 10%
            $t->unsignedInteger('min_days')->default(1);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->date('pickup_date');
            $t->date('return_date');
            $t->unsignedInteger('rental_days');
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('deposit')->default(0);
            $t->foreignId('promotion_id')->nullable()->constrained()->nullOnDelete();
            $t->string('contact_name')->nullable();
            $t->string('contact_phone', 20)->nullable();
            $t->text('note')->nullable();
            $t->string('status', 20)->default('pending');
            $t->string('source', 20)->default('online');
            $t->string('cancel_reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('confirmed_at')->nullable();
            $t->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['pickup_date', 'return_date']);
        });

        Schema::create('booking_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('inventory_item_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('unit_price');
            $t->unsignedInteger('days');
            $t->unsignedBigInteger('deposit')->default(0);
            $t->unsignedBigInteger('line_total');
            $t->timestamps();
        });

        Schema::create('contracts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->unsignedBigInteger('rental_total');
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('deposit');
            $t->unsignedBigInteger('late_fee')->default(0);
            $t->unsignedBigInteger('damage_fee')->default(0);
            $t->unsignedBigInteger('deposit_deduction')->default(0);
            $t->json('lessor_info')->nullable();
            $t->json('customer_info')->nullable();
            $t->text('terms')->nullable();
            $t->text('late_policy')->nullable();
            $t->text('damage_policy')->nullable();
            $t->string('status', 30)->default('draft');
            $t->timestamp('customer_accepted_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('contract_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->string('product_name');
            $t->unsignedBigInteger('unit_price');
            $t->unsignedInteger('days');
            $t->unsignedBigInteger('deposit')->default(0);
            $t->unsignedBigInteger('late_fee_per_day')->default(0);
            $t->unsignedBigInteger('line_total');
            $t->timestamps();
        });

        Schema::create('handovers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('contract_id')->constrained()->restrictOnDelete();
            $t->dateTime('handed_at');
            $t->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('receiver_name');
            $t->string('receiver_phone', 20)->nullable();
            $t->text('condition_note')->nullable();
            $t->string('accessories')->nullable();
            $t->json('images')->nullable();
            $t->boolean('customer_confirmed')->default(false);
            $t->timestamps();
        });

        Schema::create('return_records', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('contract_id')->constrained()->restrictOnDelete();
            $t->dateTime('returned_at');
            $t->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('returned_by');
            $t->unsignedInteger('late_days')->default(0);
            $t->unsignedBigInteger('late_fee')->default(0);
            $t->unsignedBigInteger('damage_fee')->default(0);
            $t->string('fee_status', 20)->default('none');
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->json('images')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('return_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('return_record_id')->constrained()->cascadeOnDelete();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->string('condition', 30);
            $t->string('damage_type')->nullable();
            $t->string('note')->nullable();
            $t->unsignedBigInteger('proposed_fee')->default(0);
            $t->unsignedBigInteger('approved_fee')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();            // mã giao dịch (BR-010)
            $t->foreignId('contract_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);                      // deposit | rental | fee
            $t->unsignedBigInteger('amount');
            $t->string('method', 20);
            $t->string('reference')->nullable();         // mã giao dịch ngân hàng
            $t->string('status', 20)->default('success');
            $t->dateTime('paid_at');
            $t->date('due_date')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['paid_at', 'status']);
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('contract_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);
            $t->unsignedBigInteger('amount');
            $t->string('method', 20)->default('cash');
            $t->string('reason');
            $t->string('status', 20)->default('pending');
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('reject_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('maintenance_tasks', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->foreignId('return_record_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20); // cleaning | repair | maintenance
            $t->text('description')->nullable();
            $t->unsignedBigInteger('estimated_cost')->default(0);
            $t->unsignedBigInteger('actual_cost')->default(0);
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->date('start_date')->nullable();
            $t->date('completed_date')->nullable();
            $t->unsignedTinyInteger('progress')->default(0);
            $t->string('status', 20)->default('pending');
            $t->string('result_note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('system_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30)->default('info');
            $t->string('title');
            $t->text('message')->nullable();
            $t->string('link')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('result', 20)->default('success');
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
            $t->index('action');
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'system_notifications', 'maintenance_tasks', 'refunds', 'payments', 'return_items',
            'return_records', 'handovers', 'contract_items', 'contracts', 'booking_items', 'bookings', 'price_rules',
            'promotions', 'item_status_logs', 'inventory_receipts', 'inventory_items', 'product_images', 'products',
            'categories', 'customers', 'settings',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
