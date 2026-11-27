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
        Schema::table('category_event', function (Blueprint $table): void {
            $table->index(['event_id', 'category_id']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->index(['is_published', 'ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('category_event', function (Blueprint $table): void {
            $table->dropIndex(['event_id', 'category_id']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex(['is_published', 'ends_at']);
        });
    }
};
