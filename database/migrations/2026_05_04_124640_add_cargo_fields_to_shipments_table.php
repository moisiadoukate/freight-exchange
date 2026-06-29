<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->integer('pallets')->nullable()->after('volume_m3');
            $table->decimal('length_m', 8, 2)->nullable()->after('pallets');
            $table->decimal('width_m', 8, 2)->nullable()->after('length_m');
            $table->decimal('height_m', 8, 2)->nullable()->after('width_m');
            $table->boolean('special_truck')->default(false)->after('height_m');
            $table->enum('truck_type', ['κουρτίνα', 'ψυγείο', 'πάτωμα', 'κουτί'])->nullable()->after('special_truck');
        });
    }

    public function down()
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['pallets', 'length_m', 'width_m', 'height_m', 'special_truck', 'truck_type']);
        });
    }
};