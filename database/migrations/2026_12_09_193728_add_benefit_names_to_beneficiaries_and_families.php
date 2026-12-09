<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Añade el nombre de cada prestación (CDP, SEPE, RMV y REMISA) junto a su
     * monto, tanto para el titular como para los familiares.
     */
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->string('cdp_benefit_name')->nullable()->after('cdp_amount');
            $table->string('sepe_benefit_name')->nullable()->after('sepe_amount');
            $table->string('rmv_benefit_name')->nullable()->after('rmv_amount');
            $table->string('remisa_benefit_name')->nullable()->after('remisa_amount');
        });

        Schema::table('families', function (Blueprint $table) {
            $table->string('cdp_benefit_name')->nullable()->after('cdp_amount');
            $table->string('sepe_benefit_name')->nullable()->after('sepe_amount');
            $table->string('rmv_benefit_name')->nullable()->after('rmv_amount');
            $table->string('remisa_benefit_name')->nullable()->after('remisa_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropColumn([
                'cdp_benefit_name',
                'sepe_benefit_name',
                'rmv_benefit_name',
                'remisa_benefit_name',
            ]);
        });

        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn([
                'cdp_benefit_name',
                'sepe_benefit_name',
                'rmv_benefit_name',
                'remisa_benefit_name',
            ]);
        });
    }
};
