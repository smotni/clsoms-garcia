<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->text('delivery_address')->nullable();
        });

        DB::table('deliveries')->update([
            'delivery_address' => DB::raw(
                '(SELECT customers.address FROM laundry_orders JOIN customers ON customers.id = laundry_orders.customer_id WHERE laundry_orders.id = deliveries.laundry_order_id)',
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn('delivery_address');
        });
    }
};
