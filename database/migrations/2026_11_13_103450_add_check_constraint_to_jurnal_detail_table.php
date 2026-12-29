<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                ALTER TABLE jurnal_detail
                ADD CONSTRAINT chk_jurnal_detail_debit_kredit
                CHECK (
                    nominal_debit >= 0
                    AND nominal_kredit >= 0
                    AND (
                        (nominal_debit > 0 AND nominal_kredit = 0)
                        OR
                        (nominal_debit = 0 AND nominal_kredit > 0)
                    )
                )
            ');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                ALTER TABLE jurnal_detail
                DROP CHECK chk_jurnal_detail_debit_kredit
            ');
        }
    }
};
