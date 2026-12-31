<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'delivery_type')) {
                $table->string('delivery_type', 20)->default('kiosk')->after('kiosk_name');
            }
            if (!Schema::hasColumn('orders', 'delivery_location')) {
                $table->string('delivery_location', 120)->nullable()->after('delivery_type');
            }
            if (!Schema::hasColumn('orders', 'delivery_detail')) {
                $table->string('delivery_detail', 180)->nullable()->after('delivery_location');
            }
            if (!Schema::hasColumn('orders', 'delivery_lat')) {
                $table->decimal('delivery_lat', 10, 7)->nullable()->after('delivery_detail');
            }
            if (!Schema::hasColumn('orders', 'delivery_lng')) {
                $table->decimal('delivery_lng', 10, 7)->nullable()->after('delivery_lat');
            }
            if (!Schema::hasColumn('orders', 'recipient_name')) {
                $table->string('recipient_name', 80)->nullable()->after('delivery_lng');
            }
            if (!Schema::hasColumn('orders', 'delivery_fee')) {
                $table->integer('delivery_fee')->default(0)->after('recipient_name');
            }
            if (!Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 30)->default('qris')->after('total_price');
            }
            if (!Schema::hasColumn('orders', 'payment_mode')) {
                $table->string('payment_mode', 16)->default('bara')->after('payment_method');
            }
            if (!Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('PAID')->after('payment_mode');
            }
            if (!Schema::hasColumn('orders', 'payment_id')) {
                $table->string('payment_id', 64)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('orders', 'payment_unique')) {
                $table->integer('payment_unique')->default(0)->after('payment_id');
            }
            if (!Schema::hasColumn('orders', 'payment_total')) {
                $table->integer('payment_total')->default(0)->after('payment_unique');
            }
            if (!Schema::hasColumn('orders', 'payment_qr_string')) {
                $table->text('payment_qr_string')->nullable()->after('payment_total');
            }
            if (!Schema::hasColumn('orders', 'payment_expired_at')) {
                $table->string('payment_expired_at', 40)->nullable()->after('payment_qr_string');
            }
            if (!Schema::hasColumn('orders', 'payment_paid_at')) {
                $table->string('payment_paid_at', 40)->nullable()->after('payment_expired_at');
            }
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = [
                'delivery_type',
                'delivery_location',
                'delivery_detail',
                'delivery_lat',
                'delivery_lng',
                'recipient_name',
                'delivery_fee',
                'payment_method',
                'payment_mode',
                'payment_status',
                'payment_id',
                'payment_unique',
                'payment_total',
                'payment_qr_string',
                'payment_expired_at',
                'payment_paid_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
