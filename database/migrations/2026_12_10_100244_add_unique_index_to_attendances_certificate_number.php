<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // El número de certificado se imprime en documentos oficiales. Si ya
        // hubiera duplicados, se detiene aquí en vez de reescribir números
        // emitidos: el responsable debe decidir cómo renumerarlos.
        $duplicates = DB::table('attendances')
            ->select('certificate_number')
            ->whereNotNull('certificate_number')
            ->groupBy('certificate_number')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('certificate_number');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Hay números de certificado duplicados; resuélvelos antes de añadir el índice único: '
                .$duplicates->implode(', ')
            );
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique('certificate_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['certificate_number']);
        });
    }
};
