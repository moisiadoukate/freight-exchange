<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('origin_city');
            $table->string('destination_city');
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('volume_m3', 8, 2)->nullable();
            $table->date('pickup_date');
            $table->enum('status', ['open', 'assigned', 'in_transit', 'delivered'])->default('open');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('shipments');
    }
};