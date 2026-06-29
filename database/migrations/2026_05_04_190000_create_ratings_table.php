<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->onDelete('cascade');
            $table->foreignId('carrier_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('stars')->unsigned();
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['shipment_id', 'sender_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('ratings');
    }
};
