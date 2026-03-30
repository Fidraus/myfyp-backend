<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add mileage column to existing vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('mileage', 10, 2)->default(0)->after('type');
        });

        // Create service_records table
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->string('service_type');          // e.g., Oil Change, Tyre Replacement
            $table->date('service_date');
            $table->decimal('mileage_at_service', 10, 2)->default(0);
            $table->decimal('cost', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('mileage');
        });
    }
};
