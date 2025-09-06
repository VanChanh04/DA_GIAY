<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_name', 100); // tên mã giảm giá
            $table->string('code', 15); // mã giảm giá
            $table->enum('discount_type', ['1', '2', '3']); // giảm phần trăm / giảm cố định / freeship
            $table->decimal('discount_value', 8, 0); // giảm phần trăm
            $table->decimal('max_discount_amount', 8, 0); // giảm tối đa
            $table->decimal('min_order_amount', 8, 0); // đơn hàng tối thiểu
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->decimal('quantity', 8, 0);
            $table->enum('status', ['1', '2']);
            $table->text('description', 100);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
