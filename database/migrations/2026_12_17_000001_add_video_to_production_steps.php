<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_steps', function (Blueprint $table) {
            $table->string('video')->nullable();
            $table->string('video_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('production_steps', function (Blueprint $table) {
            $table->dropColumn(['video', 'video_url']);
        });
    }
};
