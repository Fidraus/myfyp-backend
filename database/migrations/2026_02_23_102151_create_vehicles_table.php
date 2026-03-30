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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            // This links the vehicle to a specific student
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
            
            $table->string('plate_number');
            $table->string('brand'); // e.g., Perodua, Honda
            $table->string('model'); // e.g., Myvi, RS150R
            $table->string('type');  // e.g., Car, Motorcycle
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
