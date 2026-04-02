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
        Schema::connection('digitour_db')->create('item_redemption_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('points');
            $table->unsignedBigInteger('organization_id');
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
        Schema::connection('digitour_db')->dropIfExists('item_redemption_histories');
    }
};
