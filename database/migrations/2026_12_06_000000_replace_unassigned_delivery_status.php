<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('delivery_status')->default('scheduled')->change();
        });

        DB::table('deliveries')
            ->where('delivery_status', 'unassigned')
            ->update(['delivery_status' => 'scheduled']);
    }

    public function down(): void
    {
        DB::table('deliveries')
            ->where('delivery_status', 'scheduled')
            ->update(['delivery_status' => 'unassigned']);

        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('delivery_status')->default('unassigned')->change();
        });
    }
};
