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
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('email', 150)->nullable()->unique();
            $table->string('phone', 20)->unique();
            $table->unsignedTinyInteger('level')->default(1)->index();
            $table->string('vehicle_type', 30)->nullable();
            $table->string('vehicle_plate', 15)->nullable()->unique();
            $table->string('city', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
