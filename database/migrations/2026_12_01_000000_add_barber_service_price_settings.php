<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barbershops', function (Blueprint $table): void {
            $table->boolean('barbers_can_edit_service_prices')->default(false);
        });

        Schema::table('barber_service', function (Blueprint $table): void {
            $table->decimal('price_override', 8, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('barber_service', function (Blueprint $table): void {
            $table->dropColumn('price_override');
        });

        Schema::table('barbershops', function (Blueprint $table): void {
            $table->dropColumn('barbers_can_edit_service_prices');
        });
    }
};
