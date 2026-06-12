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
        Schema::connection('digitour_db')->create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->dateTime('event_datetime');
            $table->integer('reward_points')->default(0);
            $table->integer('capacity')->nullable();
            $table->unsignedBigInteger('business_id');
            $table->boolean('softdeleted')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('digitour_db')->dropIfExists('events');
    }
};
