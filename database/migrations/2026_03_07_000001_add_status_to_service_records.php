<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_records', function (Blueprint $table) {
            $table->enum('status', ['completed', 'pending', 'overridden'])
                  ->default('completed')
                  ->after('notes');
            $table->date('next_due_date')->nullable()->after('status');
            $table->decimal('next_due_mileage', 10, 2)->nullable()->after('next_due_date');
        });
    }

    public function down(): void
    {
        Schema::table('service_records', function (Blueprint $table) {
            $table->dropColumn(['status', 'next_due_date', 'next_due_mileage']);
        });
    }
};
