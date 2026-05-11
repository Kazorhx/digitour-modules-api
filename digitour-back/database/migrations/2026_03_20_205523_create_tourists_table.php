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
        Schema::connection('digitour_db')->create('tourists', function (Blueprint $table) {
            $table->id();
            $table->string('nickname')->unique();
            $table->string('phone')->unique()->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('password');
            $table->string('code')->unique()->nullable();
            $table->unsignedBigInteger('commune_id')->nullable();
            $table->integer('birth_year')->nullable();
            $table->string('gender')->nullable();
            $table->integer('points')->default(0);
            $table->boolean('softdeleted')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('digitour_db')->dropIfExists('tourists');
    }
};
