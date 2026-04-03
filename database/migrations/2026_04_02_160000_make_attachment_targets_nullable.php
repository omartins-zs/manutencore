<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table): void {
            $table->foreignId('maintenance_order_id')->nullable()->change();
            $table->foreignId('equipment_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table): void {
            $table->foreignId('maintenance_order_id')->nullable(false)->change();
            $table->foreignId('equipment_id')->nullable(false)->change();
        });
    }
};
