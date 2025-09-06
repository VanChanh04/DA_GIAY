<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tối ưu database cho dashboard analytics
 * File: database/migrations/2025_08_25_create_dashboard_optimization.php
 * 
 * Chạy: php artisan make:migration create_dashboard_optimization
 * Sau đó thay nội dung bằng code này
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Thêm indexes để tối ưu queries dashboard
        Schema::table('orders', function (Blueprint $table) {
            // Index cho queries theo ngày và trạng thái thanh toán
            $table->index(['created_at', 'payment_status'], 'idx_orders_created_payment');
            
            // Index cho queries theo trạng thái đơn hàng
            $table->index(['status', 'created_at'], 'idx_orders_status_created');
            
            // Index cho queries theo user_id và thời gian
            $table->index(['user_id', 'created_at'], 'idx_orders_user_created');
        });

        Schema::table('users', function (Blueprint $table) {
            // Index cho queries khách hàng theo role và thời gian
            $table->index(['roles', 'created_at'], 'idx_users_roles_created');
            
            // Index cho trạng thái khóa
            $table->index(['is_locked', 'roles'], 'idx_users_locked_roles');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Index cho queries sản phẩm bán chạy
            $table->index(['product_id', 'created_at'], 'idx_order_items_product_created');
            
            // Index join với orders
            $table->index(['order_id', 'product_id'], 'idx_order_items_order_product');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            // Index cho queries tồn kho
            $table->index(['product_id', 'stock_quantity'], 'idx_variants_product_stock');
            
            // Index cho sản phẩm sắp hết hàng
            $table->index(['stock_quantity'], 'idx_variants_stock');
        });

        Schema::table('comments', function (Blueprint $table) {
            // Index cho comments theo sản phẩm và thời gian
            $table->index(['product_id', 'created_at'], 'idx_comments_product_created');
            
            // Index cho status và thời gian
            $table->index(['status', 'created_at'], 'idx_comments_status_created');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            // Index cho vouchers active
            $table->index(['status', 'start_date', 'end_date'], 'idx_vouchers_active');
            
            // Index cho usage tracking
            $table->index(['created_at', 'status'], 'idx_vouchers_created_status');
        });

        // Tạo bảng dashboard_cache để cache kết quả nặng
        Schema::create('dashboard_cache', function (Blueprint $table) {
            $table->id();
            $table->string('cache_key', 100)->unique();
            $table->json('cache_data');
            $table->timestamp('expires_at');
            $table->timestamps();
            
            $table->index(['cache_key', 'expires_at'], 'idx_cache_key_expires');
        });

        // Tạo bảng dashboard_settings cho cài đặt user
        Schema::create('dashboard_settings', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->unsigned();
            $table->boolean('auto_refresh')->default(true);
            $table->integer('refresh_interval')->default(300); // seconds
            $table->boolean('notifications')->default(true);
            $table->enum('theme', ['light', 'dark'])->default('light');
            $table->enum('default_period', ['today', 'week', 'month'])->default('today');
            $table->json('widget_preferences')->nullable(); // Vị trí widgets, ẩn/hiện
            $table->timestamps();
            
            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique('admin_id');
        });

        // Tạo bảng activities log cho tracking
        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->unsigned();
            $table->string('action', 100); // 'view_dashboard', 'export_report', etc.
            $table->string('resource_type', 50)->nullable(); // 'orders', 'products', etc.
            $table->bigInteger('resource_id')->unsigned()->nullable();
            $table->json('metadata')->nullable(); // Additional data
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            
            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['admin_id', 'created_at'], 'idx_activities_admin_created');
            $table->index(['action', 'created_at'], 'idx_activities_action_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop custom tables
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('dashboard_settings');
        Schema::dropIfExists('dashboard_cache');

        // Drop indexes
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_created_payment');
            $table->dropIndex('idx_orders_status_created');
            $table->dropIndex('idx_orders_user_created');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_roles_created');
            $table->dropIndex('idx_users_locked_roles');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_product_created');
            $table->dropIndex('idx_order_items_order_product');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex('idx_variants_product_stock');
            $table->dropIndex('idx_variants_stock');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex('idx_comments_product_created');
            $table->dropIndex('idx_comments_status_created');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex('idx_vouchers_active');
            $table->dropIndex('idx_vouchers_created_status');
        });
    }
};