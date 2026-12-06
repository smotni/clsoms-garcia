<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('laundry_orders')
            ->whereNotNull('pickup_date')
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('deliveries')
                        ->where('laundry_order_id', $order->id)
                        ->update([
                            'delivery_date' => Carbon::parse($order->pickup_date)
                                ->addDays($order->express_service ? 1 : 2)
                                ->toDateString(),
                        ]);
                }
            });
    }

    public function down(): void
    {
    }
};
