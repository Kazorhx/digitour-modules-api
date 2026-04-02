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
            $table->date('date');
            $table->boolean('attended')->default(false);
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('tourist_id');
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
