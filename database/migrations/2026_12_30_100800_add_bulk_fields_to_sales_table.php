<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('bulk_group_id', 40)->nullable()->index();
            $table->unsignedTinyInteger('bulk_sequence')->nullable();
            $table->unsignedTinyInteger('bulk_total')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['bulk_group_id']);
            $table->dropColumn(['bulk_group_id', 'bulk_sequence', 'bulk_total']);
        });
    }
};
