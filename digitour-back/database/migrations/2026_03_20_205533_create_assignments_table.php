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
        Schema::connection('digitour_db')->create('assignments', function (Blueprint $table) {
            $table->id();
            $table->integer('points');
            $table->unsignedInteger('source_amount')->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('tourist_id');
            $table->unsignedBigInteger('referrer_tourist_id')->nullable();
            $table->unsignedBigInteger('assignment_type_id');
            $table->boolean('softdeleted')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('digitour_db')->dropIfExists('assignments');
    }
};
