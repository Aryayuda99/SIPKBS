<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('coa', 'is_active')) {
            Schema::table('coa', function (Blueprint $table) {
                $table->boolean('is_active')
                    ->default(true)
                    ->after('posisi_normal');
            });
        }
    }

    public function down(): void
    {
        // Preserve administrator-controlled account status when rolling back.
    }
};
