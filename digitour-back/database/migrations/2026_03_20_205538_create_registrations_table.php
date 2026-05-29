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
        Schema::connection('digitour_db')->create('registrations', function (Blueprint $table) {
            $table->id();
            $table->dateTime('date');
            $table->boolean('attended')->default(false);
            $table->unsignedBigInteger('business_id'); // Relación lógica con businesses.id
            $table->unsignedBigInteger('event_id');    // Relación lógica con events.id
            $table->unsignedBigInteger('tourist_id');  // Relación lógica con tourists.id
            $table->boolean('softdeleted')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('digitour_db')->dropIfExists('registrations');
    }
};