<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('shipment', function (Blueprint $table) {
        if (!Schema::hasColumn('shipment', 'kurir_detail_id')) {
            $table->foreignId('kurir_detail_id')
                ->nullable()
                ->after('orders_id_orders')
                ->constrained('kurir_detail', 'id_kurir_detail')
                ->nullOnDelete();
        }
    });
}

public function down(): void
{
    Schema::table('shipment', function (Blueprint $table) {
        if (Schema::hasColumn('shipment', 'kurir_detail_id')) {
            $table->dropForeign(['kurir_detail_id']);
            $table->dropColumn('kurir_detail_id');
        }
    });
}
};
