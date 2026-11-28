
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_detail', function (Blueprint $table) {
            $table->id('id_jurnal_detail');

            $table->foreignId('id_jurnal')
                ->constrained('jurnal_umum', 'id_jurnal')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('id_coa')
                ->constrained('coa', 'id_coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->decimal('nominal_debit', 15, 2)->default(0);
            $table->decimal('nominal_kredit', 15, 2)->default(0);

            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_detail');
    }
};
