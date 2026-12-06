<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $washExists = DB::table('service_types')->where('name', 'Wash')->exists();

        if ($washExists) {
            return;
        }

        $legacyWashId = DB::table('service_types')
            ->whereIn('name', ['Wash, Dry, Fold', 'Wash & Fold'])
            ->orderBy('id')
            ->value('id');

        if ($legacyWashId !== null) {
            DB::table('service_types')
                ->where('id', $legacyWashId)
                ->update(['name' => 'Wash']);
        }
    }

    public function down(): void
    {
    }
};
